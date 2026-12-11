<?php
/**
 * Data Loss Prevention: zoekt gevoelige gegevens in documenttekst.
 *
 * severity 'high'   : document voor iedereen zichtbaar → opslaan wordt geweigerd tot de auteur
 *                     de toegang beperkt of bewust bevestigt (dlp_ack). Wordt gelogd.
 * severity 'medium' : alleen een waarschuwing; de controleur ziet de bevinding.
 * Waarden worden nooit volledig teruggegeven, alleen gemaskeerd.
 */

/**
 * @return array<int, array{type:string,label:string,severity:string,count:int,samples:string[]}>
 */
function dlpScan(string $text): array
{
    $found = [];
    $add = function (string $type, string $label, string $severity, string $sample) use (&$found) {
        if (!isset($found[$type])) {
            $found[$type] = ['type' => $type, 'label' => $label, 'severity' => $severity, 'count' => 0, 'samples' => []];
        }
        $found[$type]['count']++;
        if (count($found[$type]['samples']) < 3) {
            $found[$type]['samples'][] = $sample;
        }
    };

    // IBAN met controlegetal (mod 97)
    if (preg_match_all('/\b[A-Z]{2}\d{2}(?: ?[A-Z0-9]{4}){2,7}(?: ?[A-Z0-9]{1,3})?\b/', $text, $m)) {
        foreach ($m[0] as $raw) {
            $iban = str_replace(' ', '', $raw);
            if (strlen($iban) >= 15 && strlen($iban) <= 34 && dlpIbanValid($iban)) {
                $add('iban', 'IBAN-rekeningnummer', 'high', dlpMask($iban));
            }
        }
    }

    // BSN (elfproef). Alleen met het woord BSN/burgerservicenummer in de buurt, of in de vorm 1234.56.789
    if (preg_match_all('/(?<![\d.])(\d{4}\.\d{2}\.\d{3}|\d{9})(?![\d.])/', $text, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[1] as [$raw, $offset]) {
            $digits = str_replace('.', '', $raw);
            if (!dlpElfproef($digits)) {
                continue;
            }
            $around = substr($text, max(0, $offset - 60), 60 + strlen($raw) + 20);
            if (preg_match('/\b(bsn|burgerservice\s*nummer|sofi[- ]?nummer)\b/i', $around)) {
                $add('bsn', 'Burgerservicenummer (BSN)', 'high', dlpMask($digits));
            } elseif (str_contains($raw, '.')) {
                $add('bsn', 'Mogelijk burgerservicenummer (BSN)', 'medium', dlpMask($digits));
            }
        }
    }

    // Creditcardnummer (Luhn), als 4 groepen van 4 of met een kaartwoord in de buurt
    if (preg_match_all('/(?<!\d)(?:\d[ -]?){12,18}\d(?!\d)/', $text, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as [$raw, $offset]) {
            $digits = preg_replace('/\D/', '', $raw);
            if (strlen($digits) < 13 || strlen($digits) > 19 || !dlpLuhn($digits) || !preg_match('/^[3-6]/', $digits)) {
                continue;
            }
            $around = substr($text, max(0, $offset - 60), 60 + strlen($raw));
            if (preg_match('/^\d{4}([ -])\d{4}\1\d{4}\1\d{4}$/', trim($raw))
                || preg_match('/\b(creditcard|credit card|visa|mastercard|amex|kaartnummer)\b/i', $around)) {
                $add('creditcard', 'Creditcardnummer', 'high', dlpMask($digits));
            }
        }
    }

    // Wachtwoorden en pincodes die letterlijk in de tekst staan
    if (preg_match_all('/\b(wachtwoord|password|passwd|pwd|pincode|pin)\b\s*[:=]\s*([^\s<>]{4,})/i', $text, $m, PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $value = rtrim($hit[2], '.,;)');
            if (preg_match('/^[*•x]+$/i', $value) || !preg_match('/[0-9!@#$%^&*_+=?]/', $value) || strlen($value) < 4) {
                continue;
            }
            $add('password', 'Wachtwoord of pincode', 'high', strtolower($hit[1]) . ': ' . str_repeat('•', 6));
        }
    }

    // Sleutels en tokens
    $secrets = [
        '/-----BEGIN [A-Z ]*PRIVATE KEY-----/' => 'Private key',
        '/\bsk-[A-Za-z0-9_\-]{20,}\b/' => 'API-sleutel',
        '/\bAKIA[0-9A-Z]{16}\b/' => 'AWS-toegangssleutel',
        '/\bgh[pousr]_[A-Za-z0-9]{30,}\b/' => 'GitHub-token',
        '/\bxox[abprs]-[A-Za-z0-9-]{10,}\b/' => 'Slack-token',
    ];
    foreach ($secrets as $pattern => $label) {
        if (preg_match_all($pattern, $text, $m)) {
            foreach ($m[0] as $raw) {
                $add('secret', 'Sleutel of token (' . $label . ')', 'high', dlpMask($raw));
            }
        }
    }

    // Markeringen en bijzondere persoonsgegevens: waarschuwen
    if (preg_match_all('/\b(strikt vertrouwelijk|vertrouwelijk|confidential|geheim|niet verspreiden)\b/i', $text, $m)) {
        foreach ($m[0] as $raw) {
            $add('marking', 'Tekst is gemarkeerd als vertrouwelijk', 'medium', mb_strtolower($raw));
        }
    }
    if (preg_match_all('/\b(salaris(sen|strook)?|brutoloon|loonstrook|diagnose|medisch dossier|ziektegeschiedenis)\b/i', $text, $m)) {
        foreach ($m[0] as $raw) {
            $add('personal', 'Mogelijk gevoelige persoonsgegevens (salaris/medisch)', 'medium', mb_strtolower($raw));
        }
    }

    return array_values($found);
}

function dlpHasHigh(array $findings): bool
{
    foreach ($findings as $f) {
        if ($f['severity'] === 'high') {
            return true;
        }
    }
    return false;
}

function dlpSummary(array $findings): string
{
    return implode("\n", array_map(fn ($f) => '- ' . $f['label'] . ' (' . $f['count'] . 'x)', $findings));
}

function dlpMask(string $value): string
{
    $len = strlen($value);
    if ($len <= 6) {
        return str_repeat('•', $len);
    }
    return substr($value, 0, 2) . str_repeat('•', $len - 4) . substr($value, -2);
}

function dlpIbanValid(string $iban): bool
{
    $moved = substr($iban, 4) . substr($iban, 0, 4);
    $numeric = '';
    foreach (str_split($moved) as $ch) {
        $numeric .= ctype_alpha($ch) ? (string)(ord($ch) - 55) : $ch;
    }
    $rest = 0;
    foreach (str_split($numeric, 7) as $chunk) {
        $rest = (int)($rest . $chunk) % 97;
    }
    return $rest === 1;
}

function dlpElfproef(string $digits): bool
{
    if (strlen($digits) !== 9 || $digits === '000000000') {
        return false;
    }
    $sum = 0;
    for ($i = 0; $i < 8; $i++) {
        $sum += (int)$digits[$i] * (9 - $i);
    }
    $sum -= (int)$digits[8];
    return $sum % 11 === 0;
}

function dlpLuhn(string $digits): bool
{
    $sum = 0;
    $double = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $d = (int)$digits[$i];
        if ($double) {
            $d *= 2;
            if ($d > 9) {
                $d -= 9;
            }
        }
        $sum += $d;
        $double = !$double;
    }
    return $sum % 10 === 0;
}
