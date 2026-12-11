<?php
/**
 * Kleine, veilige Markdown-weergave voor de wiki en de AI-chat.
 * Alle tekst wordt eerst ge-escaped; alleen een vaste set opmaak wordt omgezet naar HTML.
 * Ondersteund: koppen, vet, cursief, <u>, code, links, afbeeldingen, (geneste) lijsten,
 * tabellen, citaten, horizontale lijnen en de PDF-markering [Pagina N].
 *
 * Afbeeldingen krijgen in volgorde id="afb-1", "afb-2", ... ; mdImages() telt op dezelfde manier,
 * zodat de AI-chat naar de juiste afbeelding op de pagina kan linken.
 */

const MD_IMAGE_PATTERN = '/!\[([^\]\n]*)\]\(([^)\s]+)(?:\s+"[^"\n]*")?\)/';

function mdRender(string $text, bool $anchors = true): string
{
    $state = ['anchors' => $anchors, 'image' => 0];
    return mdBlocks(preg_split('/\r\n|\r|\n/', $text), $state);
}

function mdBlocks(array $lines, array &$state): string
{
    $html = '';
    $count = count($lines);
    $i = 0;
    while ($i < $count) {
        $line = $lines[$i];

        if (trim($line) === '') {
            $i++;
            continue;
        }

        // Codeblok
        if (preg_match('/^\s*```/', $line)) {
            $code = [];
            $i++;
            while ($i < $count && !preg_match('/^\s*```/', $lines[$i])) {
                $code[] = $lines[$i++];
            }
            $i++;
            $html .= '<pre class="md-code"><code>' . e(implode("\n", $code)) . '</code></pre>';
            continue;
        }

        // PDF-paginamarkering
        if (preg_match('/^\[Pagina (\d+)\]\s*$/', trim($line), $m)) {
            $id = $state['anchors'] ? ' id="pagina-' . (int)$m[1] . '"' : '';
            $html .= '<div class="md-page-marker"' . $id . '>Pagina ' . (int)$m[1] . '</div>';
            $i++;
            continue;
        }

        if (preg_match('/^(#{1,6})\s+(.+?)\s*#*\s*$/', $line, $m)) {
            $level = min(6, strlen($m[1]) + 1);
            $html .= "<h$level>" . mdInline($m[2], $state) . "</h$level>";
            $i++;
            continue;
        }

        if (preg_match('/^\s*([-*_])(\s*\1){2,}\s*$/', $line)) {
            $html .= '<hr>';
            $i++;
            continue;
        }

        // Tabel: kopregel + scheidingsregel
        if (str_contains($line, '|') && $i + 1 < $count
            && preg_match('/^\s*\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?\s*$/', $lines[$i + 1])) {
            $html .= '<div class="md-table-wrap"><table class="md-table"><thead><tr>';
            foreach (mdCells($line) as $cell) {
                $html .= '<th>' . mdInline($cell, $state) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            $i += 2;
            while ($i < $count && str_contains($lines[$i], '|') && trim($lines[$i]) !== '') {
                $html .= '<tr>';
                foreach (mdCells($lines[$i]) as $cell) {
                    $html .= '<td>' . mdInline($cell, $state) . '</td>';
                }
                $html .= '</tr>';
                $i++;
            }
            $html .= '</tbody></table></div>';
            continue;
        }

        if (preg_match('/^\s*>/', $line)) {
            $quote = [];
            while ($i < $count && preg_match('/^\s*>\s?(.*)$/', $lines[$i], $m)) {
                $quote[] = $m[1];
                $i++;
            }
            $html .= '<blockquote>' . mdBlocks($quote, $state) . '</blockquote>';
            continue;
        }

        if (mdListItem($line) !== null) {
            $items = [];
            while ($i < $count) {
                $item = mdListItem($lines[$i]);
                if ($item !== null && $items && $item['indent'] <= $items[0]['indent'] && $item['tag'] !== $items[0]['tag']) {
                    break; // ander soort lijst: nieuwe lijst beginnen
                }
                if ($item !== null) {
                    $items[] = $item;
                    $i++;
                } elseif (trim($lines[$i]) !== '' && $items && preg_match('/^\s+\S/', $lines[$i])) {
                    $items[count($items) - 1]['text'] .= "\n" . trim($lines[$i]);
                    $i++;
                } elseif (trim($lines[$i]) === '' && $i + 1 < $count && mdListItem($lines[$i + 1]) !== null) {
                    $i++;
                } else {
                    break;
                }
            }
            $html .= mdList($items, $state);
            continue;
        }

        // Alinea: regels tot een lege regel of een ander blok
        $para = [];
        while ($i < $count && trim($lines[$i]) !== '' && !mdStartsBlock($lines, $i)) {
            $para[] = trim($lines[$i]);
            $i++;
        }
        if (!$para) {
            $para[] = trim($lines[$i]);
            $i++;
        }
        $html .= '<p>' . mdInline(implode("\n", $para), $state) . '</p>';
    }
    return $html;
}

function mdStartsBlock(array $lines, int $i): bool
{
    $line = $lines[$i];
    return (bool)preg_match('/^\s*```|^#{1,6}\s|^\s*>|^\[Pagina \d+\]\s*$/', $line)
        || mdListItem($line) !== null
        || (str_contains($line, '|') && isset($lines[$i + 1])
            && preg_match('/^\s*\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?\s*$/', $lines[$i + 1]));
}

function mdListItem(string $line): ?array
{
    if (!preg_match('/^(\s*)([-*+]|\d{1,3}[.)])\s+(.*)$/', $line, $m)) {
        return null;
    }
    return [
        'indent' => strlen(str_replace("\t", '    ', $m[1])),
        'tag'    => ctype_digit($m[2][0]) ? 'ol' : 'ul',
        'text'   => $m[3],
    ];
}

function mdList(array $items, array &$state): string
{
    $html = '';
    $stack = [];
    foreach ($items as $item) {
        if (!$stack || $item['indent'] > end($stack)[0]) {
            $html .= '<' . $item['tag'] . '>';
            $stack[] = [$item['indent'], $item['tag']];
        } else {
            while (count($stack) > 1 && $item['indent'] < end($stack)[0]) {
                $html .= '</li></' . array_pop($stack)[1] . '>';
            }
            $html .= '</li>';
        }
        $html .= '<li>' . mdInline($item['text'], $state);
    }
    while ($stack) {
        $html .= '</li></' . array_pop($stack)[1] . '>';
    }
    return $html;
}

function mdCells(string $line): array
{
    $line = trim($line);
    $line = preg_replace('/^\||\|$/', '', $line);
    return array_map('trim', explode('|', $line));
}

function mdInline(string $text, array &$state): string
{
    $tokens = [];
    $keep = function (string $html) use (&$tokens): string {
        $tokens[] = $html;
        return "\x02" . (count($tokens) - 1) . "\x02";
    };

    $text = preg_replace_callback('/`([^`\n]+)`/', fn ($m) => $keep('<code>' . e($m[1]) . '</code>'), $text);

    $text = preg_replace_callback(MD_IMAGE_PATTERN, function ($m) use (&$state, $keep) {
        $state['image']++;
        $alt = $m[1];
        $src = $m[2];
        if (!mdSafeImage($src)) {
            return $keep('<span class="md-missing-image">[afbeelding: ' . e($alt) . ']</span>');
        }
        $id = $state['anchors'] ? ' id="afb-' . $state['image'] . '"' : '';
        return $keep('<a class="md-figure"' . $id . ' href="' . e($src) . '" target="_blank" rel="noopener">'
            . '<img src="' . e($src) . '" alt="' . e($alt) . '" loading="lazy">'
            . ($alt !== '' ? '<span class="md-caption">' . e($alt) . '</span>' : '') . '</a>');
    }, $text);

    $text = preg_replace_callback('/\[([^\]\n]+)\]\(([^)\s]+)\)/', function ($m) use ($keep) {
        if (!mdSafeLink($m[2])) {
            return $m[0];
        }
        $external = preg_match('#^https?://#i', $m[2]);
        return $keep('<a href="' . e($m[2]) . '"' . ($external ? ' target="_blank" rel="noopener"' : '') . '>' . e($m[1]) . '</a>');
    }, $text);

    $text = e($text);
    $text = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/(?<![\w*])__(?=\S)(.+?)(?<=\S)__(?![\w*])/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/(?<![\w*])\*(?=[^\s*])(.+?)(?<=[^\s*])\*(?![\w*])/s', '<em>$1</em>', $text);
    $text = preg_replace('/(?<![\w])_(?=[^\s_])(.+?)(?<=[^\s_])_(?![\w])/s', '<em>$1</em>', $text);
    $text = preg_replace('#&lt;u&gt;(.+?)&lt;/u&gt;#s', '<u>$1</u>', $text);
    $text = nl2br($text, false);

    return preg_replace_callback("/\x02(\d+)\x02/", fn ($m) => $tokens[(int)$m[1]], $text);
}

/**
 * Zet een afbeelding direct onder de markering [Pagina N] in de HTML van mdRender(), of bovenaan als die er niet is.
 * Voor de PDF-pagina die de AI-chat als afbeelding liet zien maar die niet in de tekst staat.
 */
function mdAddPageFigure(string $html, int $page, string $src): string
{
    $figure = '<a class="md-figure" id="pagina-' . $page . '-afbeelding" href="' . e($src) . '" target="_blank" rel="noopener">'
        . '<img src="' . e($src) . '" alt="Pagina ' . $page . ' uit de PDF">'
        . '<span class="md-caption">Pagina ' . $page . ' uit de PDF</span></a>';
    $marker = '<div class="md-page-marker" id="pagina-' . $page . '">Pagina ' . $page . '</div>';
    $at = strpos($html, $marker);
    return $at === false ? $figure . $html : substr_replace($html, $marker . $figure, $at, strlen($marker));
}

function mdSafeImage(string $src): bool
{
    return (bool)preg_match('#^(https?://[^\s"\'<>]+|api/images\.php\?id=\d+)$#i', $src);
}

function mdSafeLink(string $href): bool
{
    if (preg_match('#^(https?:|mailto:)#i', $href)) {
        return true;
    }
    // relatieve link binnen de site, geen javascript: of andere schema's
    return !preg_match('#^[a-z][a-z0-9+.\-]*:|^//#i', $href);
}

/**
 * Alle afbeeldingen in de tekst, in dezelfde volgorde als mdRender() ze nummert.
 * @return array<int, array{index:int, alt:string, src:string, offset:int}>
 */
function mdImages(string $text): array
{
    // codeblokken en inline code tellen niet mee; vervangen door spaties zodat offsets kloppen
    $masked = preg_replace_callback('/^\s*```.*?^\s*```/ms', fn ($m) => str_repeat(' ', strlen($m[0])), $text);
    $masked = preg_replace_callback('/`[^`\n]+`/', fn ($m) => str_repeat(' ', strlen($m[0])), $masked);
    preg_match_all(MD_IMAGE_PATTERN, $masked, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $out = [];
    foreach ($matches as $n => $m) {
        $out[] = ['index' => $n + 1, 'alt' => $m[1][0], 'src' => $m[2][0], 'offset' => $m[0][1]];
    }
    return $out;
}

/**
 * Tekst zonder Markdown-tekens (voor zoeken en context).
 */
function mdPlain(string $text): string
{
    $text = preg_replace(MD_IMAGE_PATTERN, ' $1 ', $text);
    $text = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $text);
    $text = preg_replace('/[*_`#>|]+/', ' ', $text);
    return trim(preg_replace('/\s+/u', ' ', $text));
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
