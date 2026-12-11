<?php
/**
 * Opslag van geüploade PDF's op deze webserver.
 *
 * De AI-backend (WIKI_BACKEND) draait op een andere machine. Deze code verwerkt
 * geen PDF en praat niet met een vector database. Overdracht naar de volgende
 * programmeur gaat via storage_key:
 *
 *   $stored = storeUploadedPdf($_FILES['pdf']);
 *   $pad = resolveStoredPdf($stored['storage_key']);
 *
 * $pad is het absolute pad op deze server. Lees dat bestand voor de vervolgstap.
 */

require_once __DIR__ . '/config.php';

class PdfStorageException extends RuntimeException
{
    public function __construct(string $message, private int $httpStatus = 400)
    {
        parent::__construct($message);
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }
}

function pdfStorageRoot(): string
{
    $dir = PDF_STORAGE_DIR;
    $absolute = preg_match('#^(?:[A-Za-z]:[\\\\/]|/)#', $dir) === 1;
    if (!$absolute) {
        $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . $dir;
    }
    return $dir;
}

function pdfPathIsInside(string $path, string $directory): bool
{
    $path = str_replace('\\', '/', $path);
    $directory = rtrim(str_replace('\\', '/', $directory), '/');
    if (DIRECTORY_SEPARATOR === '\\') {
        $path = strtolower($path);
        $directory = strtolower($directory);
    }
    return str_starts_with($path, $directory . '/');
}

function pdfOriginalName(string $name): string
{
    $name = basename(str_replace('\\', '/', $name));
    if (function_exists('mb_check_encoding') && !mb_check_encoding($name, 'UTF-8')) {
        return 'document.pdf';
    }
    $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
    $name = preg_replace('/[^\p{L}\p{N} ._()-]+/u', '_', $name) ?? '';
    $name = trim($name, '. ');
    if ($name === '') {
        return 'document.pdf';
    }
    if (!str_ends_with(strtolower($name), '.pdf')) {
        $name .= '.pdf';
    }
    if (strlen($name) > 180) {
        $name = substr($name, 0, 170) . '.pdf';
    }
    return $name;
}

/**
 * Bewaart één geüpload PDF-bestand.
 *
 * @param array|null $file één $_FILES-element, veldnaam "pdf"
 * @return array{storage_key:string,absolute_path:string,original_name:string,size:int}
 */
function storeUploadedPdf(?array $file): array
{
    if ($file === null) {
        throw new PdfStorageException('Geen bestand ontvangen. Kies een PDF en klik op Uploaden.');
    }

    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        switch ($error) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new PdfStorageException('Het PDF-bestand is te groot. Maximum is ' . pdfMaxLabel() . '.');
            case UPLOAD_ERR_PARTIAL:
                throw new PdfStorageException('De upload is afgebroken. Probeer het opnieuw.');
            case UPLOAD_ERR_NO_FILE:
                throw new PdfStorageException('Selecteer eerst een PDF-bestand.');
            default:
                throw new PdfStorageException('De server kon het bestand niet ontvangen.', 500);
        }
    }

    $size = (int)($file['size'] ?? 0);
    if ($size < 1 || $size > PDF_MAX_BYTES) {
        throw new PdfStorageException('Het PDF-bestand is te groot of leeg. Maximum is ' . pdfMaxLabel() . '.');
    }

    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new PdfStorageException('Het bestand is niet geldig aangeleverd.');
    }

    $original = pdfOriginalName((string)($file['name'] ?? ''));
    if (!str_ends_with(strtolower($original), '.pdf')) {
        throw new PdfStorageException('Alleen PDF-bestanden zijn toegestaan.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if ($mime !== 'application/pdf') {
        throw new PdfStorageException('Dit bestand is geen PDF. Kies een echt PDF-bestand.');
    }

    $header = (string)file_get_contents($tmp, false, null, 0, 1024);
    if (!str_contains($header, '%PDF-')) {
        throw new PdfStorageException('Dit bestand is geen geldige PDF.');
    }

    $root = pdfStorageRoot();
    $storageKey = gmdate('Y') . '/' . gmdate('m') . '/' . bin2hex(random_bytes(16)) . '.pdf';
    $destination = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storageKey);
    $folder = dirname($destination);

    if (!is_dir($folder) && !mkdir($folder, 0750, true) && !is_dir($folder)) {
        throw new PdfStorageException('De server kon de opslagmap niet aanmaken. Controleer de schrijfrechten van de opslaglocatie.', 500);
    }
    if (!is_writable($folder)) {
        throw new PdfStorageException('De opslagmap is niet beschrijfbaar. Controleer de schrijfrechten.', 500);
    }

    if (!move_uploaded_file($tmp, $destination)) {
        throw new PdfStorageException('De PDF kon niet worden opgeslagen.', 500);
    }

    $rootReal = realpath($root);
    $saved = realpath($destination);
    if ($rootReal === false || $saved === false || !is_file($saved) || !pdfPathIsInside($saved, $rootReal)) {
        if (is_file($destination)) {
            unlink($destination);
        }
        throw new PdfStorageException('De PDF kon niet veilig worden opgeslagen.', 500);
    }

    return [
        'storage_key' => $storageKey,
        'absolute_path' => $saved,
        'original_name' => $original,
        'size' => $size,
    ];
}

/**
 * Zet een storage_key om in het absolute pad op deze server.
 * Gooit PdfStorageException als de sleutel ongeldig is of het bestand er niet is.
 */
function resolveStoredPdf(string $storageKey): string
{
    if (!preg_match('#^[0-9]{4}/[0-9]{2}/[a-f0-9]{32}\.pdf$#', $storageKey)) {
        throw new PdfStorageException('Onbekend PDF-bestand.');
    }

    $rootReal = realpath(pdfStorageRoot());
    $path = pdfStorageRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storageKey);
    $fileReal = realpath($path);
    if ($rootReal === false || $fileReal === false || !is_file($fileReal) || !pdfPathIsInside($fileReal, $rootReal)) {
        throw new PdfStorageException('Onbekend PDF-bestand.');
    }

    return $fileReal;
}

function pdfMaxLabel(): string
{
    $mb = PDF_MAX_BYTES / 1048576;
    $text = abs($mb - round($mb)) < 0.05 ? (string)(int)round($mb) : number_format($mb, 1, ',', '');
    return $text . ' MB';
}
