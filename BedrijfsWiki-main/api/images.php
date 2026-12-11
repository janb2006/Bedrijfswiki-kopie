<?php
/**
 * Afbeeldingen met toegangscontrole.
 *  GET  ?id=N               : afbeelding tonen (zelfde rechten als het document)
 *  GET  ?page=ID&src=PAD    : afbeelding van de backend (image_path uit de AI-chat) doorgeven
 *  POST image=<bestand>     : afbeelding uploaden (editor of PDF-pagina), optioneel pdf_page
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';

header('X-Content-Type-Options: nosniff');

function imageFail(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'detail' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isLoggedIn()) {
    imageFail(401, 'Je bent niet ingelogd.');
}
$user = govCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        imageFail(403, 'Je sessie is verlopen. Ververs de pagina.');
    }
    if (!$user['can_edit']) {
        imageFail(403, 'Je rol mag geen afbeeldingen toevoegen.');
    }
    $file = $_FILES['image'] ?? null;
    if (!is_array($file)) {
        imageFail(400, 'Geen afbeelding ontvangen.');
    }
    $pdfPage = isset($_POST['pdf_page']) && ctype_digit((string)$_POST['pdf_page']) ? (int)$_POST['pdf_page'] : null;
    try {
        $stored = imageStore($file, $user['username'], $pdfPage);
    } catch (RuntimeException $e) {
        imageFail(400, dbUserMessage($e));
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true] + $stored);
    exit;
}

// Afbeelding van de backend (image_path in een AI-bron)
if (isset($_GET['page'], $_GET['src'])) {
    $pageId = (int)$_GET['page'];
    $src = (string)$_GET['src'];
    $page = backendPage($pageId);
    $doc = govDoc($pageId);
    if ($page === null || !govCanAccess($user, $doc) || !govInWiki($doc, $page)) {
        imageFail(404, 'Afbeelding niet gevonden.');
    }
    if (!imageBackendPath($src, $pageId)) {
        imageFail(400, 'Ongeldig pad.');
    }
    [$status, $type, , $data] = backendRaw('/' . ltrim($src, '/'));
    if ($status >= 400 || !preg_match('#^image/(png|jpeg|gif|webp)#i', $type)) {
        imageFail(404, 'Afbeelding niet gevonden.');
    }
    header('Content-Type: ' . $type);
    header('Cache-Control: private, max-age=3600');
    echo $data;
    exit;
}

$image = imageFind((int)($_GET['id'] ?? 0));
if ($image === null) {
    imageFail(404, 'Afbeelding niet gevonden.');
}

if ($image['page_id'] === null) {
    // nog niet aan een document gekoppeld: alleen de uploader en beheer
    $allowed = $image['uploaded_by'] === $user['username'] || $user['can_manage'];
} else {
    $doc = govDoc((int)$image['page_id']);
    $allowed = $doc !== null && govCanAccess($user, $doc) && (govInWiki($doc) || govCanSeeDraft($user, $doc));
}
if (!$allowed) {
    imageFail(404, 'Afbeelding niet gevonden.');
}

$path = imagePath($image['storage_key']);
if (!is_file($path)) {
    imageFail(404, 'Afbeelding niet gevonden.');
}
header('Content-Type: ' . $image['mime']);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
header('Content-Security-Policy: default-src \'none\'');
readfile($path);
