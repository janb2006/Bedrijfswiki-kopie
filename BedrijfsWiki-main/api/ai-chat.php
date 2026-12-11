<?php
/**
 * AI-chat: stuurt de vraag naar de backend en controleert het antwoord voordat de gebruiker het ziet.
 *  1. Bronnen waar de gebruiker geen toegang toe heeft → geen antwoord (vertrouwelijkheid).
 *  2. Elke bron wordt een link naar de wiki-pagina (page.php?id=…).
 *  3. Gaat de vraag over een afbeelding of knop, dan worden de afbeeldingen uit de bronpagina
 *     getoond met een link naar de plek op de pagina waar ze staan.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';

header('Content-Type: application/json; charset=utf-8');

function chatOut(string $reply, string $answer = '', int $status = 200): never
{
    http_response_code($status);
    echo json_encode(['reply' => $reply, 'answer' => $answer], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}
if (!isLoggedIn()) {
    chatOut('Je bent niet ingelogd. Log opnieuw in.', '', 401);
}
if (!csrfValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    chatOut('Je sessie is verlopen. Ververs de pagina.', '', 403);
}
$user = govCurrentUser();

$data = json_decode(file_get_contents('php://input'), true);
$message = trim((string)($data['message'] ?? ''));

// Eerder gesprek (maximaal 6 berichten) voor vervolgvragen
$history = [];
foreach (array_slice((array)($data['history'] ?? []), -6) as $m) {
    $role = (($m['role'] ?? '') === 'user') ? 'user' : 'assistant';
    $text = trim(mb_substr((string)($m['text'] ?? ''), 0, 1000));
    if ($text !== '') {
        $history[] = ['role' => $role, 'text' => $text];
    }
}

if ($message === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Message is required']);
    exit;
}

set_time_limit(200);
try {
    // excluded_page_ids: de AI zoekt niet in documenten waar deze gebruiker geen toegang toe heeft
    $out = backend('POST', '/chat', [
        'client'            => WIKI_CLIENT,
        'question'          => $message,
        'history'           => $history,
        'excluded_page_ids' => govDeniedPageIds($user),
    ], 190);
} catch (BackendException $e) {
    chatOut('De AI-backend is niet bereikbaar.', '', 502);
}

$answer = (string)($out['answer'] ?? '');
// Geen bronvermelding als de AI zegt dat het antwoord niet in de wiki staat
$noAnswer = (bool)preg_match('/niet in de (bedrijfs)?wiki|geen antwoord geven|niet in de context/i', $answer);
$wantsImage = chatWantsImage($message);

/* ---------- 1. Toegang tot de bronnen ---------- */
$sources = [];
foreach ((array)($out['sources'] ?? []) as $s) {
    $id = (int)(is_array($s) ? ($s['page_id'] ?? 0) : 0);
    if ($id > 0 && !isset($sources[$id])) {
        $sources[$id] = [
            'image_path'  => is_array($s) ? ($s['image_path'] ?? null) : null,
            'page_number' => is_array($s) && isset($s['page_number']) ? (int)$s['page_number'] : null,
        ];
    }
}
$docs = govDocs(array_keys($sources));
$blocked = [];
foreach ($sources as $id => &$src) {
    $page = null;
    try {
        $page = backendPage($id);
    } catch (BackendException $e) {
        // pagina tijdelijk niet op te halen: behandelen als niet toegankelijk
    }
    $doc = $docs[$id] ?? null;
    $wiki = $page !== null ? govWikiVersion($doc, $page) : null;
    if ($page === null || $wiki === null || !govCanAccess($user, $doc)) {
        $blocked[] = $id;
        continue;
    }
    $src += ['id' => $id, 'title' => $wiki['title'], 'content' => $wiki['content']];
}
unset($src);

if ($blocked && !$noAnswer) {
    govAudit('chat_blocked', $blocked[0], 'Vraag: ' . mb_substr($message, 0, 200) . ' | bronnen: ' . implode(',', $blocked));
    $text = 'Je hebt geen toegang tot de informatie die nodig is om deze vraag te beantwoorden. '
        . 'Neem contact op met de eigenaar van het document of een beheerder als je denkt dat je toegang nodig hebt.';
    chatOut('<p>' . e($text) . '</p>', $text);
}
$sources = array_filter($sources, fn ($s) => isset($s['id']));

/* ---------- 2. Antwoord en links naar de bron ---------- */
$reply = $answer !== '' ? mdRender($answer, false) : '';

if (!$noAnswer && $sources) {
    $links = array_map(
        fn ($s) => '<a href="page.php?id=' . $s['id'] . '" target="_blank" rel="noopener">' . e($s['title']) . '</a>',
        $sources
    );
    $reply .= '<div class="chat-sources"><span>Bron' . (count($links) > 1 ? 'nen' : '') . ':</span> ' . implode(' ', $links) . '</div>';
}

/* ---------- 3. Afbeeldingen ---------- */
if ($wantsImage || array_filter(array_column($sources, 'image_path'))) {
    $images = $noAnswer ? [] : chatImagesFromSources($sources, $message . ' ' . $answer);
    if (!$images && $wantsImage) {
        $images = chatImageSearch($user, $message);
    }
    if ($images) {
        $reply .= '<div class="chat-images">' . implode('', array_map('chatImageCard', $images)) . '</div>';
    } elseif ($wantsImage === 2) {
        $reply .= '<p class="chat-note">Er is geen afbeelding gevonden in de wiki bij deze vraag.</p>';
    }
}

echo json_encode(['reply' => $reply, 'answer' => $answer], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

/* ---------- Hulpfuncties ---------- */

/**
 * Vraagt de gebruiker om een afbeelding (2), of naar iets wat je het beste met een afbeelding laat zien,
 * zoals een knop of waar je moet klikken (1)? Anders 0.
 */
function chatWantsImage(string $question): int
{
    if (preg_match('/\b(afbeelding(en)?|plaatje|foto(\'?s)?|screenshot|schermafbeelding|figuur|tekening|schema|diagram|icoon|logo|'
        . 'laat\b.{0,40}\bzien|toon( me| mij)?|hoe ziet|eruit\s?ziet)\b/iu', $question)) {
        return 2;
    }
    return preg_match('/\b(knop(pen|je)?|button|bedieningspaneel|scherm|menu|waar (moet ik |kan ik )?(op )?(klik|druk)\w*)\b/iu', $question) ? 1 : 0;
}

function chatWords(string $text): array
{
    $stop = ['de', 'het', 'een', 'en', 'van', 'in', 'op', 'te', 'dat', 'die', 'is', 'voor', 'met', 'aan', 'er', 'je', 'ik',
        'moet', 'welke', 'waar', 'hoe', 'wat', 'kan', 'zijn', 'wordt', 'naar', 'bij', 'om', 'of', 'als', 'dan', 'ook',
        'deze', 'dit', 'niet', 'klik', 'klikken', 'druk', 'drukken', 'knop', 'afbeelding', 'laat', 'zien', 'toon', 'staat'];
    preg_match_all('/[\p{L}\p{N}]{3,}/u', mb_strtolower($text), $m);
    return array_values(array_diff(array_unique($m[0]), $stop));
}

/**
 * Afbeeldingen uit de goedgekeurde inhoud van de bronpagina's, gesorteerd op hoe goed de tekst
 * eromheen past bij de vraag en het antwoord. Valt terug op de afbeeldingen van de eerste bron.
 */
function chatImagesFromSources(array $sources, string $text): array
{
    $words = chatWords($text);
    $candidates = [];
    $rank = 0;
    foreach ($sources as $s) {
        $rank++;
        $images = array_filter(mdImages($s['content']), fn ($img) => mdSafeImage($img['src']));
        $pdfPage = (int)($s['page_number'] ?? 0);
        // Afbeeldingen in de tekst op dezelfde PDF-pagina als de bron: die staan ook echt op de wiki-pagina
        $onPage = !empty($s['image_path']) && $pdfPage
            ? array_column(array_filter($images, fn ($img) => imagePdfPage($s['content'], $img['offset']) === $pdfPage), 'offset')
            : [];
        if (!empty($s['image_path']) && !$onPage) {
            $path = (string)$s['image_path'];
            $local = imageBackendPath($path, (int)$s['id']);
            $candidates[] = [
                'src'   => $local ? 'api/images.php?page=' . $s['id'] . '&src=' . rawurlencode($path) : $path,
                // page.php zet deze afbeelding onder [Pagina N]; anders opent de link een pagina zonder deze afbeelding
                'href'  => 'page.php?id=' . $s['id'] . ($pdfPage && $local
                    ? '&pdfpagina=' . $pdfPage . '&afbeelding=' . rawurlencode($path) . '#pagina-' . $pdfPage . '-afbeelding'
                    : ($pdfPage ? '#pagina-' . $pdfPage : '')),
                'title' => $s['title'], 'page' => $pdfPage ?: null, 'alt' => '', 'score' => 100 - $rank, 'rank' => $rank,
            ];
        }
        foreach ($images as $img) {
            $context = mb_strtolower($img['alt'] . ' ' . imageContext($s['content'], $img['offset']));
            $score = in_array($img['offset'], $onPage, true) ? 100 - $rank : 0;
            foreach ($words as $w) {
                if (str_contains($context, $w)) {
                    $score++;
                }
            }
            $candidates[] = [
                'src'   => $img['src'],
                'href'  => 'page.php?id=' . $s['id'] . '#afb-' . $img['index'],
                'title' => $s['title'],
                'page'  => imagePdfPage($s['content'], $img['offset']),
                'alt'   => $img['alt'],
                'score' => $score,
                'rank'  => $rank,
            ];
        }
    }
    if (!$candidates) {
        return [];
    }
    usort($candidates, fn ($a, $b) => [$b['score'], $a['rank']] <=> [$a['score'], $b['rank']]);
    if ($candidates[0]['score'] > 0) {
        return array_slice(array_values(array_filter($candidates, fn ($c) => $c['score'] > 0)), 0, 3);
    }
    // niets past duidelijk: toon de afbeelding(en) van de beste bron
    $first = $candidates[0]['rank'];
    return array_slice(array_values(array_filter($candidates, fn ($c) => $c['rank'] === $first)), 0, 2);
}

/**
 * Geen bruikbaar antwoord van de AI, maar wel een vraag naar een afbeelding:
 * zoek zelf in de afbeeldingen van goedgekeurde documenten waar de gebruiker toegang toe heeft.
 */
function chatImageSearch(array $user, string $question): array
{
    $words = chatWords($question);
    if (!$words) {
        return [];
    }
    $pageIds = db()->query('SELECT DISTINCT page_id FROM images WHERE page_id IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
    $sources = [];
    foreach (govDocs($pageIds) as $id => $doc) {
        if (!govCanAccess($user, $doc) || !govInWiki($doc)) {
            continue;
        }
        $wiki = govWikiVersion($doc, []);
        if ($wiki === null) {
            continue;
        }
        $titleHits = count(array_filter($words, fn ($w) => str_contains(mb_strtolower($wiki['title']), $w)));
        $sources[] = ['id' => $id, 'title' => $wiki['title'], 'content' => $wiki['content'], 'image_path' => null, 'boost' => $titleHits];
    }
    $found = [];
    foreach ($sources as $s) {
        foreach (chatImagesFromSources([$s], $question) as $img) {
            $img['score'] += $s['boost'] * 2;
            if ($img['score'] > 0) {
                $found[] = $img;
            }
        }
    }
    usort($found, fn ($a, $b) => $b['score'] <=> $a['score']);
    return array_slice($found, 0, 3);
}

function chatImageCard(array $img): string
{
    $label = e($img['title']) . ($img['page'] ? ' · pagina ' . (int)$img['page'] : '');
    return '<a class="chat-image" href="' . e($img['href']) . '" target="_blank" rel="noopener" title="Open de pagina waar deze afbeelding staat">'
        . '<img src="' . e($img['src']) . '" alt="' . e($img['alt'] ?: $img['title']) . '" loading="lazy" onerror="this.closest(\'.chat-image\').remove()">'
        . '<span>' . $label . '</span></a>';
}
