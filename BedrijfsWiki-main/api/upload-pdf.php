<?php
/**
 * POST multipart/form-data, veld "pdf".
 * Antwoord: { ok, message, storage_key, original_name, size }
 * De vervolgstap (AI / vector database) hoort hier niet. Zie includes/pdf-storage.php.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pdf-storage.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function uploadJson(int $status, bool $ok, string $message, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    uploadJson(405, false, 'Alleen uploaden via de knop op de website is toegestaan.');
}

if (!isLoggedIn()) {
    uploadJson(401, false, 'Je bent niet ingelogd. Log opnieuw in en probeer het nog eens.');
}

if (!csrfValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    uploadJson(403, false, 'Je sessie is verlopen. Ververs de pagina en probeer het opnieuw.');
}

if (!govCurrentUser()['can_edit']) {
    uploadJson(403, false, 'Je rol mag geen documenten toevoegen.');
}

$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 0 && empty($_POST) && empty($_FILES)) {
    uploadJson(413, false, 'Het PDF-bestand is te groot. Maximum is ' . pdfMaxLabel() . '.');
}

try {
    $stored = storeUploadedPdf(isset($_FILES['pdf']) && is_array($_FILES['pdf']) ? $_FILES['pdf'] : null);
} catch (PdfStorageException $e) {
    uploadJson($e->httpStatus(), false, $e->getMessage());
}

uploadJson(200, true, 'De PDF "' . $stored['original_name'] . '" is opgeslagen.', [
    'storage_key' => $stored['storage_key'],
    'original_name' => $stored['original_name'],
    'size' => $stored['size'],
]);
