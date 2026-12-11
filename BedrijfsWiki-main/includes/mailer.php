<?php
/**
 * E-mail versturen. Transport via MAIL_TRANSPORT in includes/config.php:
 *  'log'  : niet versturen, opslaan in storage/mail/*.eml (standaard)
 *  'smtp' : SMTP met STARTTLS/SSL en AUTH LOGIN
 *  'mail' : PHP mail()
 * Elke e-mail komt in de tabel mail_log en is te zien onder Beheer → E-mails.
 */

require_once __DIR__ . '/db.php';

/**
 * $logSubject / $logBody: wat in mail_log komt in plaats van onderwerp en tekst, voor e-mails met een geheim
 * (verificatiecodes). Met 'log' als transport wordt dan ook geen .eml-bestand met het geheim bewaard.
 * @return bool true als de e-mail is verstuurd of (bij 'log') opgeslagen
 */
function sendMail(string $to, string $subject, string $body, ?string $logSubject = null, ?string $logBody = null): bool
{
    $to = trim(str_replace(["\r", "\n"], '', $to));
    $subject = trim(str_replace(["\r", "\n"], ' ', $subject));
    $transport = MAIL_TRANSPORT;
    $error = null;

    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $error = 'Geen geldig e-mailadres';
    } else {
        try {
            $message = mailBuild($to, $subject, $body);
            if ($transport === 'smtp') {
                smtpSend($to, $message);
            } elseif ($transport === 'mail') {
                [$headers, $text] = explode("\r\n\r\n", $message, 2);
                $headers = preg_replace('/^(To|Subject): .*\r\n/m', '', $headers . "\r\n");
                if (!mail($to, mailHeaderEncode($subject), $text, trim($headers))) {
                    throw new RuntimeException('mail() is mislukt');
                }
            } else {
                $transport = 'log';
                mailWriteFile($logBody === null ? $message : mailBuild($to, $logSubject ?? $subject, $logBody));
            }
        } catch (Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 250);
            error_log('[bedrijfswiki] e-mail naar ' . $to . ': ' . $e->getMessage());
        }
    }

    db()->prepare('INSERT INTO mail_log (recipient, subject, body, transport, status, error) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$to === '' ? '(onbekend)' : $to, mb_substr($logSubject ?? $subject, 0, 255), $logBody ?? $body, $transport,
            $error === null ? ($transport === 'log' ? 'opgeslagen' : 'verstuurd') : 'mislukt', $error]);
    return $error === null;
}

function mailBuild(string $to, string $subject, string $body): string
{
    $from = MAIL_FROM;
    $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
    $headers = [
        'Date: ' . date('r'),
        'From: ' . mailHeaderEncode(MAIL_FROM_NAME) . ' <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: ' . mailHeaderEncode($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'Auto-Submitted: auto-generated',
    ];
    return implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($body), 76, "\r\n"));
}

function mailHeaderEncode(string $text): string
{
    return preg_match('/[^\x20-\x7E]/', $text) ? '=?UTF-8?B?' . base64_encode($text) . '?=' : $text;
}

function mailWriteFile(string $message): void
{
    $dir = MAIL_LOG_DIR;
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Map storage/mail kan niet worden aangemaakt');
    }
    $file = $dir . DIRECTORY_SEPARATOR . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
    if (file_put_contents($file, $message) === false) {
        throw new RuntimeException('E-mail kan niet worden opgeslagen');
    }
}

function smtpSend(string $to, string $message): void
{
    if (SMTP_HOST === '') {
        throw new RuntimeException('SMTP_HOST is niet ingesteld');
    }
    $secure = strtolower(SMTP_SECURE);
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . SMTP_PORT;
    $fp = @stream_socket_client($remote, $errno, $errstr, 10);
    if (!$fp) {
        throw new RuntimeException('Geen verbinding met SMTP-server: ' . $errstr);
    }
    stream_set_timeout($fp, 15);

    try {
        smtpExpect($fp, 220);
        $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
        smtpCommand($fp, $ehlo, 250);
        if ($secure === 'tls') {
            smtpCommand($fp, 'STARTTLS', 220);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS is mislukt');
            }
            smtpCommand($fp, $ehlo, 250);
        }
        if (SMTP_USER !== '') {
            smtpCommand($fp, 'AUTH LOGIN', 334);
            smtpCommand($fp, base64_encode(SMTP_USER), 334);
            smtpCommand($fp, base64_encode(SMTP_PASS), 235);
        }
        smtpCommand($fp, 'MAIL FROM:<' . MAIL_FROM . '>', 250);
        smtpCommand($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtpCommand($fp, 'DATA', 354);
        // base64-body: geen regels die met een punt beginnen
        smtpCommand($fp, $message . "\r\n.", 250);
        fwrite($fp, "QUIT\r\n");
    } finally {
        fclose($fp);
    }
}

function smtpCommand($fp, string $command, int|array $expect): void
{
    fwrite($fp, $command . "\r\n");
    smtpExpect($fp, $expect);
}

function smtpExpect($fp, int|array $expect): void
{
    $response = '';
    while (($line = fgets($fp, 1024)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    $code = (int)substr($response, 0, 3);
    if (!in_array($code, (array)$expect, true)) {
        throw new RuntimeException('SMTP-fout: ' . trim($response ?: 'geen antwoord'));
    }
}
