<?php
/**
 * Afbeeldingen uit de editor en uit PDF-pagina's. Bestanden staan in storage/images
 * (niet direct bereikbaar) en worden geserveerd via api/images.php met een toegangscontrole.
 * In de documenttekst staan ze als ![omschrijving](api/images.php?id=N).
 */

require_once __DIR__ . '/governance.php';
require_once __DIR__ . '/markdown.php';

const IMAGE_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];

/**
 * @return array{id:int, url:string}
 */
function imageStore(array $file, string $username, ?int $pdfPage = null): array
{
    if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('De afbeelding kon niet worden ontvangen.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    $size = (int)($file['size'] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('De afbeelding is niet geldig aangeleverd.');
    }
    if ($size < 1 || $size > IMAGE_MAX_BYTES) {
        throw new RuntimeException('De afbeelding is te groot (maximaal 5 MB).');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!isset(IMAGE_TYPES[$mime]) || @getimagesize($tmp) === false) {
        throw new RuntimeException('Alleen PNG-, JPG-, GIF- of WebP-afbeeldingen zijn toegestaan.');
    }

    $key = gmdate('Y/m/') . bin2hex(random_bytes(16)) . '.' . IMAGE_TYPES[$mime];
    $path = imagePath($key);
    if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0750, true) && !is_dir(dirname($path))) {
        throw new RuntimeException('De opslagmap voor afbeeldingen kan niet worden aangemaakt.');
    }
    if (!move_uploaded_file($tmp, $path)) {
        throw new RuntimeException('De afbeelding kon niet worden opgeslagen.');
    }

    $name = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]+/u', '_', basename((string)($file['name'] ?? 'afbeelding'))), 0, 190);
    db()->prepare('INSERT INTO images (storage_key, mime, original_name, pdf_page, uploaded_by) VALUES (?, ?, ?, ?, ?)')
        ->execute([$key, $mime, $name, $pdfPage, $username]);
    $id = (int)db()->lastInsertId();
    return ['id' => $id, 'url' => 'api/images.php?id=' . $id];
}

function imagePath(string $key): string
{
    return rtrim(IMAGE_STORAGE_DIR, '\\/') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
}

function imageFind(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM images WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Koppelt afbeeldingen uit de tekst aan de pagina. Alleen eigen, nog losse afbeeldingen
 * of afbeeldingen die al bij deze pagina horen.
 */
function imageLinkToPage(int $pageId, string $content, string $username): void
{
    $stmt = db()->prepare('UPDATE images SET page_id = ? WHERE id = ? AND ((page_id IS NULL AND uploaded_by = ?) OR page_id = ?)');
    foreach (mdImages($content) as $img) {
        if (preg_match('/^api\/images\.php\?id=(\d+)$/', $img['src'], $m)) {
            $stmt->execute([$pageId, (int)$m[1], $username, $pageId]);
        }
    }
}

function imageDeleteForPage(int $pageId): void
{
    $stmt = db()->prepare('SELECT id, storage_key FROM images WHERE page_id = ?');
    $stmt->execute([$pageId]);
    foreach ($stmt->fetchAll() as $row) {
        $path = imagePath($row['storage_key']);
        if (is_file($path)) {
            unlink($path);
        }
    }
    db()->prepare('DELETE FROM images WHERE page_id = ?')->execute([$pageId]);
}

/**
 * Tekst rond een afbeelding: een stukje ervoor en de tekst erna tot de volgende PDF-pagina.
 */
function imageContext(string $content, int $offset): string
{
    $before = substr($content, max(0, $offset - 300), min(300, $offset));
    $after = substr($content, $offset, 1500);
    $next = strpos($after, "\n[Pagina ", 1);
    if ($next !== false) {
        $after = substr($after, 0, $next);
    }
    $prev = strrpos($before, '[Pagina ');
    if ($prev !== false) {
        $before = substr($before, $prev);
    }
    return mb_scrub(mdPlain($before . ' ' . $after), 'UTF-8');
}

/**
 * Geldig pad van een afbeelding op de backend (image_path uit de AI-chat), bijv. /manuals/addit/50/page/3.png.
 * Het pad moet bij het document horen: het nummer van de pagina staat erin als eigen deel.
 */
function imageBackendPath(string $src, int $pageId): bool
{
    return (bool)preg_match('#^/?[A-Za-z0-9_\-./]+\.(png|jpe?g|gif|webp)$#i', $src)
        && !str_contains($src, '..')
        && str_contains('/' . trim($src, '/') . '/', '/' . $pageId . '/');
}

/**
 * PDF-paginanummer van een afbeelding (laatste [Pagina N] ervoor), of null.
 */
function imagePdfPage(string $content, int $offset): ?int
{
    if (preg_match_all('/\[Pagina (\d+)\]/', substr($content, 0, $offset), $m)) {
        return (int)end($m[1]);
    }
    return null;
}
