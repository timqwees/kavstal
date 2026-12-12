<?php
$site = Setting\route\function\Functions::site();
$slug = $slug ?? ($_GET['slug'] ?? '');

// Слитые дубли / старые адреса — одной 301-цепочкой на каноническую статью
$blogRedirects = [
    'kak-vybrat-metall-dlya-mangala' => 'krug-stalnoy-20-30-40-sortament-gost',
    'stalnye-marok-stali' => 'marki-stali-st3-09g2s-s245-rasshifrovka',
    'gost-na-metalloprokat-spisok' => 'gosty-na-metalloprokat-polnyy-spisok-s-rasshifrovkoy',
    'kalkulyator-vesa-metalla-kak-schitat-bez-oshibok' => 'ves-metalloprokata-tablica',
];
if (isset($blogRedirects[$slug])) {
    http_response_code(301);
    header('Location: /blog/' . $blogRedirects[$slug], true, 301);
    exit;
}

$articlesFile = __DIR__ . '/data/articles.json';
$articles = [];
if (file_exists($articlesFile)) {
    $articles = json_decode(file_get_contents($articlesFile), true) ?? [];
}
$article = null;
foreach ($articles as $a) {
    if (($a['slug'] ?? '') === $slug) { $article = $a; break; }
}
if (!$article) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

$pageUrl = $site['baseUrl'] . '/blog/' . htmlspecialchars($article['slug']);

// Предыдущий генератор оставил одинаковые лиды/FAQ во многих статьях.
// Не выводим эти вставки и не размечаем их как экспертный контент; удаляем только известные template-маркеры.
function kavOwnImageUrl(string $img, string $siteBaseUrl, string $fallback = '/public/assets/images/bgpage/product.jpg'): string {
    $img = trim($img);
    if ($img === '') $img = $fallback;
    if (preg_match('#^https?://#i', $img)
        && !str_starts_with($img, $siteBaseUrl)
        && !preg_match('#^https?://(www\.)?kavstal\.ru/#i', $img)) {
        $img = $fallback;
    }
    return (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) ? $img : rtrim($siteBaseUrl, '/') . $img;
}

function kavHasGeneratedFiller(string $text): bool {
    $text = mb_strtolower(trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($text === '') return false;
    $needles = [
        'экспертный разбор',
        'актуально на осень-зиму',
        'разбираем детально',
        'востребованный запрос в строительный сезон',
        'правильный выбор экономит',
        'ниже — выжимка по сути',
        'таблицы веса, гост, формулы',
    ];
    foreach ($needles as $needle) if (str_contains($text, $needle)) return true;
    return false;
}

function kavRemoveGeneratedFiller(string $text): string {
    $parts = preg_split('/\n\s*\n/u', $text, 2) ?: [$text];
    if (count($parts) === 2 && kavHasGeneratedFiller($parts[0])) $text = $parts[1];

    // Сгенерированный блок «Что это и зачем» без специфики темы.
    if (preg_match('/## Что это и зачем\s+(.*?)(?=\n## |\z)/su', $text, $m) && kavHasGeneratedFiller($m[1])) {
        $text = preg_replace('/## Что это и зачем\s+.*?(?=\n## |\z)/su', '', $text, 1) ?? $text;
    }
    // Универсальная таблица «Популярные размеры / ГОСТ / Вес / Цена» не относится ко всем темам.
    if (preg_match('/## Таблица \/ сравнение\s+(.*?)(?=\n## |\z)/su', $text, $m)) {
        $block = mb_strtolower($m[1]);
        if (str_contains($block, 'популярные размеры') || str_contains($block, 'гост 5781-82, 10704-91, 19903-2015')) {
            $text = preg_replace('/## Таблица \/ сравнение\s+.*?(?=\n## |\z)/su', '', $text, 1) ?? $text;
        }
    }
    return trim($text);
}

/**
 * Убирает авто-сгенерированный блок «Пошаговая инструкция (HowTo)»,
 * если статья не размечена как проверенная инструкция. Шаги вида
 * «оформите заявку» — воронка продаж, а не инструкция по теме.
 */
function kavRemoveUnverifiedHowTo(string $text, bool $verified): string {
    if ($verified) return $text;
    $text = preg_replace('/^##\s+Пошаговая инструкция.*?(?=^##\s+|\z)/msu', '', $text) ?? $text;
    return trim(preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text);
}

/**
 * Убирает из видимого FAQ вопросы, которые собраны подстановкой полного
 * заголовка статьи или шаблонного текста. Иначе пользователь видит вопрос,
 * которого нет в FAQPage, и разметка расходится с текстом.
 */
function kavRemoveMismatchedFaq(string $text, string $title): string {
    $titleKey = mb_strtolower(trim($title));
    $text = preg_replace_callback(
        '/\*\*Вопрос:\s*(.+?)\*\*\s*Ответ:\s*(.+?)(?=\n\s*\*\*Вопрос:|\n## |\z)/su',
        function ($m) use ($titleKey) {
            $question = mb_strtolower(trim(strip_tags($m[1])));
            if ($titleKey !== '' && str_contains($question, $titleKey)) return '';
            if (kavHasGeneratedFiller($m[1] . ' ' . $m[2])) return '';
            return $m[0];
        },
        $text
    ) ?? $text;
    return trim(preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text);
}

if (!empty($article['content'])) $article['content'] = kavRemoveGeneratedFiller((string) $article['content']);
if (!empty($article['content'])) $article['content'] = kavRemoveUnverifiedHowTo((string) $article['content'], !empty($article['howto_verified']));
if (!empty($article['content'])) $article['content'] = kavRemoveMismatchedFaq((string) $article['content'], (string) ($article['title'] ?? ''));
if (kavHasGeneratedFiller((string) ($article['excerpt'] ?? ''))) $article['excerpt'] = '';
if (kavHasGeneratedFiller((string) ($article['metaDescription'] ?? ''))) $article['metaDescription'] = '';

$pageTitleSuffix = ' — Блог КАВ СТАЛЬ';
$articleTitle = trim((string) ($article['title'] ?? ''));
if (mb_strlen($articleTitle . $pageTitleSuffix) <= 65) {
    $pageTitle = $articleTitle . $pageTitleSuffix;
} elseif (mb_strlen($articleTitle) > 65) {
    $pageTitle = mb_strimwidth($articleTitle, 0, 65, '…');
} else {
    $pageTitle = $articleTitle; // не режем заголовок, если без бренда он укладывается в 65
}
$pageDescription = mb_strimwidth(trim((string) ($article['metaDescription'] ?? $article['excerpt'] ?? '')), 0, 170, '');

$rawImg = $article['image'] ?? '/public/assets/images/bgpage/product.jpg';
$ogImg = kavOwnImageUrl((string) $rawImg, (string) $site['baseUrl']);
$datePublished = $article['created_at'] ?? '';
$dateModified = $article['updated_at'] ?? $datePublished;

function renderContent(string $text, array $contentImages = []): string {
    if (!$text) return '';
    $html = $text;
    $html = htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
    $html = preg_replace('/^###\s+(.+)$/m', '<h3>$1</h3>', $html);
    $html = preg_replace('/^##\s+(.+)$/m', '<h2>$1</h2>', $html);
    $html = preg_replace('/^#\s+(.+)$/m', '<h1>$1</h1>', $html);
    $html = preg_replace('/^>\s+(.+)$/m', '<blockquote><p>$1</p></blockquote>', $html);
    $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
    $html = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $html);
    $lines = explode("\n", $html);
    $inList = false;
    $inTable = false;
    $result = [];
    $h2Count = 0;
    $imgIdx = 0;
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if (preg_match('/^\|(.+)\|$/', $trimmed)) {
            if (!$inTable) {
                $inTable = true;
                $result[] = '<div class="table-wrap"><table>';
            }
            if (preg_match('/^\|[\s\-:|]+\|$/', $trimmed)) {
                continue;
            }
            $cells = array_map('trim', explode('|', trim($trimmed, '| ')));
            $result[] = '<tr>';
            foreach ($cells as $cell) {
                $result[] = '<td>' . $cell . '</td>';
            }
            $result[] = '</tr>';
        } else {
            if ($inTable) {
                $inTable = false;
                $result[] = '</table></div>';
            }
            if (preg_match('/<h2>/', $line)) {
                $h2Count++;
                $result[] = $line;
                if ($imgIdx < count($contentImages) && $h2Count > 1 && $h2Count % 2 === 0) {
                    $imgSrc = $contentImages[$imgIdx];
                    $result[] = '<figure class="article-content-img"><img src="' . $imgSrc . '" alt="" loading="lazy"></figure>';
                    $imgIdx++;
                }
            } elseif (preg_match('/^-\s+(.+)$/', $line, $m)) {
                if (!$inList) { $result[] = '<ul>'; $inList = 'ul'; }
                $result[] = '<li>' . $m[1] . '</li>';
            } elseif ($inList) {
                $result[] = '</' . $inList . '>';
                $inList = false;
                $result[] = $line;
            } else {
                $result[] = $line;
            }
        }
    }
    if ($inList) $result[] = '</' . $inList . '>';
    if ($inTable) $result[] = '</table></div>';
    $html = implode("\n", $result);
    $html = preg_replace('/\n\n+/', '</p><p>', $html);
    $html = preg_replace('/\n/', '<br>', $html);
    $html = '<p>' . $html . '</p>';
    $html = preg_replace('/<p>\s*<(h[1-3]|ul|ol|li|blockquote|div|table|figure)/', '<$1', $html);
    $html = preg_replace('/<\/(h[1-3]|ul|ol|li|blockquote|div|table|figure)>\s*<\/p>/', '</$1>', $html);
    $html = preg_replace('/<p>\s*<\/p>/', '', $html);
    $html = str_replace(["<br><table", "<br><tr", "<br><td", "<br><div", "<br><figure"], ["<table", "<tr", "<td", "<div", "<figure"], $html);
    $html = str_replace(["</table><br>", "</tr><br>", "</td><br>", "</div><br>", "</figure><br>"], ["</table>", "</tr>", "</td>", "</div>", "</figure>"], $html);
    $html = str_replace(["</td>\n<td"], ["</td><td"], $html);
    return $html;
}

$contentImages = array_map(function ($imgSrc) use ($site) { return kavOwnImageUrl((string) $imgSrc, (string) $site['baseUrl']); }, $article['contentImages'] ?? []);
$contentHtml = renderContent($article['content'] ?? '', $contentImages);

// Оглавление с якорями + TL;DR
$tocItems = [];
$tocUsed = [];
$contentHtml = preg_replace_callback('/<h2>(.*?)<\/h2>/su', function ($m) use (&$tocItems, &$tocUsed) {
    $titlePlain = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($titlePlain === '') return $m[0];
    $anchor = \Setting\route\function\Functions::slugify($titlePlain);
    if ($anchor === '') $anchor = 'section';
    $base = $anchor;
    $n = 2;
    while (isset($tocUsed[$anchor])) {
        $anchor = $base . '-' . $n;
        $n++;
    }
    $tocUsed[$anchor] = true;
    $tocItems[] = ['title' => $titlePlain, 'anchor' => $anchor];
    return '<h2 id="' . htmlspecialchars($anchor, ENT_QUOTES, 'UTF-8') . '">' . $m[1] . '</h2>';
}, $contentHtml) ?? $contentHtml;

$tldrRaw = trim((string) ($article['tldr'] ?? ''));
if ($tldrRaw === '') $tldrRaw = trim(strip_tags((string) ($article['excerpt'] ?? '')));
if ($tldrRaw === '' || kavHasGeneratedFiller($tldrRaw)) {
    // Берём первый осмысленный абзац, пропуская заголовки, таблицы, списки и FAQ.
    $tldrRaw = '';
    foreach (explode("\n", (string) ($article['content'] ?? '')) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (str_starts_with($line, '#')) continue;
        if (str_starts_with($line, '|')) continue;
        if (str_starts_with($line, '>')) continue;
        if (preg_match('/^(\d+\.\s+|-\s+|\*\*Вопрос:|Ответ:|Остались вопросы\?)/u', $line)) continue;
        if (kavHasGeneratedFiller($line)) continue;
        $tldrRaw = $line;
        break;
    }
}
$tldrWords = preg_split('/\s+/u', trim($tldrRaw), -1, PREG_SPLIT_NO_EMPTY) ?: [];
if (count($tldrWords) > 75) $tldrWords = array_slice($tldrWords, 0, 75);
$tldr = trim(implode(' ', $tldrWords));
if ($tldr !== '' && !preg_match('/[.!?…]$/u', $tldr)) $tldr .= '…';
if (trim($pageDescription) === '' && $tldr !== '') $pageDescription = mb_strimwidth($tldr, 0, 170, '');
if (trim($pageDescription) === '') {
    // Последний резерв: первый содержательный абзац статьи. Если его нет,
    // используем заголовок без выдуманных фактов.
    $plainContent = '';
    foreach (explode("\n", (string) ($article['content'] ?? '')) as $line) {
        $line = trim(strip_tags($line));
        if (mb_strlen($line) < 80) continue;
        if (str_starts_with($line, '#') || str_starts_with($line, '|') || str_starts_with($line, '-')) continue;
        if (preg_match('/^(\d+\.\s+|\*\*|Ответ:|Остались вопросы\?|\[ \])/u', $line)) continue;
        $plainContent = preg_replace('/\s+/u', ' ', $line) ?? $line;
        break;
    }
    if ($plainContent !== '') {
        $pageDescription = mb_strimwidth($plainContent, 0, 170, '…');
    } else {
        $pageDescription = mb_strimwidth($articleTitle . ' — статья в блоге КАВ СТАЛЬ.', 0, 170, '…');
    }
}

$articleTags = array_map('trim', array_filter(array_map('trim', explode(',', $article['tags'] ?? '')), fn($t) => $t !== ''));
$related = [];
foreach ($articles as $a) {
    if (($a['slug'] ?? '') === $slug) continue;
    $score = 0;
    if (($a['category'] ?? '') === ($article['category'] ?? '')) $score += 3;
    $aTags = array_map('trim', array_filter(array_map('trim', explode(',', $a['tags'] ?? '')), fn($t) => $t !== ''));
    foreach ($aTags as $t) {
        if (in_array($t, $articleTags, true)) $score += 1;
    }
    if ($score > 0) $related[] = ['article' => $a, 'score' => $score];
}
usort($related, fn($x, $y) => $y['score'] <=> $x['score']);
$related = array_map(fn($r) => $r['article'], array_slice($related, 0, 4));
if (count($related) < 4) {
    foreach ($articles as $a) {
        if (($a['slug'] ?? '') !== $slug && count($related) < 4 && !in_array($a, $related, true)) $related[] = $a;
    }
}
$related = array_slice(array_values($related), 0, 4);

usort($articles, fn($a, $b) => strtotime($b['created_at'] ?? '0') <=> strtotime($a['created_at'] ?? '0'));
$prevArticle = null;
$nextArticle = null;
foreach ($articles as $i => $a) {
    if (($a['slug'] ?? '') === $slug) {
        $prevArticle = $articles[$i + 1] ?? null;
        $nextArticle = $articles[$i - 1] ?? null;
        break;
    }
}

function ozDateArticle(string $dateStr): string {
    $ts = strtotime($dateStr);
    $months = ['янв','фев','мар','апр','май','июн','июл','авг','сен','окт','ноя','дек'];
    return date('d', $ts) . ' ' . $months[(int)date('m', $ts) - 1] . ' ' . date('Y', $ts);
}

function estimateReadTime(string $content): int {
    $text = strip_tags($content ?? '');
    return max(1, (int)ceil(mb_strlen($text) / 1500));
}

$readTime = estimateReadTime($article['content'] ?? '');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta name="abstract" content="<?= htmlspecialchars(isset($tldr) ? $tldr : ($article['excerpt'] ?? '')) ?>">
    <meta name="keywords" content="<?= htmlspecialchars($article['tags'] ?? '') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($pageUrl) ?>">
    <link rel="alternate" type="application/rss+xml" title="Блог КАВ СТАЛЬ — RSS" href="<?= htmlspecialchars($site['baseUrl'] . '/rss.xml') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?= htmlspecialchars($pageUrl) ?>">
    <meta property="og:locale" content="ru_RU">
    <meta property="og:image" content="<?= htmlspecialchars($ogImg) ?>">
    <meta property="article:published_time" content="<?= htmlspecialchars($datePublished) ?>">
    <meta property="article:modified_time" content="<?= htmlspecialchars($dateModified) ?>">
    <?php if (!empty($article['category'])): ?><meta property="article:section" content="<?= htmlspecialchars($article['category']) ?>"><?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($article['metaDescription'] ?? $article['excerpt'] ?? '') ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($ogImg) ?>">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <meta name="author" content="<?= htmlspecialchars($article['author'] ?? $site['company']) ?>">

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin="anonymous">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin="anonymous">
    <link rel="preconnect" href="<?= $site['baseUrl'] ?>">

    <link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/tailwind.min.css') ?>">
    <link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/catalog.css') ?>">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" defer></script>
    <link rel="preload" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/main.css') ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/main.css') ?>"></noscript>
    <link rel="preload" href="/public/assets/vendor/fontawesome/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="/public/assets/vendor/fontawesome/css/all.min.css"></noscript>
    <?php include_once __DIR__ . '/../components/seo-head.php'; ?>
    
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 80px; }
        body {
            margin: 0; font-family: 'Onest', system-ui, -apple-system, sans-serif;
            background: #fff; color: #1a1a1a;
            -webkit-font-smoothing: antialiased;
        }
        img { max-width: 100%; display: block; }
        a { color: inherit; text-decoration: none; }

        /* ── Container ─────────────────────────────────────── */
        .article-container { max-width: 1152px; margin: 0 auto; padding: 0 16px; }
        @media (min-width: 640px) { .article-container { padding: 0 24px; } }
        .article-py { padding-top: 24px; padding-bottom: 48px; }

        /* ── Breadcrumbs (domozmsk style) ──────────────────── */
        .breadcrumbs {
            display: flex; flex-wrap: wrap; align-items: center;
            gap: 8px; font-size: 14px; color: #6b7280;
            margin-bottom: 20px;
        }
        .breadcrumbs a { color: #6b7280; transition: color 0.2s; }
        .breadcrumbs a:hover { color: #dc2626; }
        .breadcrumbs__sep { color: #d1d5db; }
        .breadcrumbs__current { color: #111827; font-weight: 500; }

        /* ── Content Grid (domozmsk 12-col) ────────────────── */
        .article-grid {
            display: grid; grid-template-columns: 1fr;
            gap: 32px;
        }
        .article-main { max-width: 100%; overflow: hidden; overflow-wrap: break-word; }
        @media (min-width: 960px) {
            .article-grid {
                grid-template-columns: repeat(12, 1fr);
                gap: 32px;
            }
            .article-main { grid-column: span 8; }
            .article-sidebar { grid-column: span 4; }
        }

        /* ── Article Meta Row (domozmsk) ───────────────────── */
        .article-meta-row {
            display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between;
            gap: 12px; margin-bottom: 14px;
        }
        .article-meta-left { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; font-size: 13px; color: #6b7280; }
        .article-meta-left time { display: inline-flex; align-items: center; gap: 5px; }
        .article-meta-left time svg { width: 14px; height: 14px; opacity: 0.5; }
        .article-readtime { display: inline-flex; align-items: center; gap: 5px; }
        .article-readtime svg { width: 14px; height: 14px; opacity: 0.5; }
        .article-meta-sep { color: #d1d5db; }

        .article-tags { display: flex; flex-wrap: wrap; gap: 8px; }
        .article-tags a {
            font-size: 12px; font-weight: 600; color: #16a34a;
            padding: 2px 8px; border-radius: 6px;
            background: #f0fdf4;
            transition: all 0.2s;
        }
        .article-tags a:hover { background: #dcfce7; color: #15803d; text-decoration: none; }

        .article-cat-chip {
            display: inline-block; padding: 4px 12px; border-radius: 8px;
            background: #fef2f2; color: #dc2626;
            font-size: 12px; font-weight: 700; margin-bottom: 12px;
        }

        .article-title {
            font-size: 32px; line-height: 1.2; font-weight: 800; color: #111827;
            margin: 0 0 12px;
        }
        @media (min-width: 768px) { .article-title { font-size: 40px; } }

        .article-excerpt {
            font-size: 15px; line-height: 1.6; color: #7a7f8c;
            max-width: 650px; margin-bottom: 20px;
        }

        /* ── Author Row (domozmsk style) ───────────────────── */
        .article-author-row {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; flex-wrap: wrap;
        }
        .article-author-info { display: flex; align-items: center; gap: 10px; }
        .article-author-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: #dc2626; color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 800;
        }
        .article-author-name { font-size: 13px; font-weight: 700; color: #111827; }
        .article-author-label { font-size: 12px; color: #9ca3af; }

        .article-author-cta { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-cta {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 10px 24px; border-radius: 10px;
            font-size: 13px; font-weight: 600; font-family: 'Onest', sans-serif;
            transition: all 0.2s; cursor: pointer;
        }
        .btn-cta--primary { background: #dc2626; color: #fff; border: none; }
        .btn-cta--primary:hover { background: #b91c1c; }
        .btn-cta--outline {
            background: #fff; color: #111827;
            border: 1px solid #e5e7eb;
        }
        .btn-cta--outline:hover { background: #f9fafb; border-color: #d1d5db; }

        .article-tldr {
            margin-top: 24px;
            padding: 14px 16px;
            border-left: 4px solid #dc2626;
            background: #fff;
            border-radius: 10px;
        }
        .article-tldr strong { display:block; margin-bottom:6px; color:#111827; }
        .article-tldr p { margin:0; color:#4b5563; }
        .article-toc {
            margin: 18px 0 24px;
            padding: 14px 16px;
            background:#fff;
            border:1px solid #e5e7eb;
            border-radius:10px;
            font-size:14px;
        }
        .article-toc strong { display:block; margin-bottom:8px; color:#111827; }
        .article-toc ol { margin:0; padding-left:20px; }
        .article-toc li { margin:4px 0; }
        .article-toc a { color:#b91c1c; }

        /* ── Article Body ──────────────────────────────────── */
        .article-body {
            margin-top: 28px;
            font-size: 16px; line-height: 1.75; color: #1a1a1a;
            max-width: 100%; overflow-wrap: break-word;
        }
        .article-body h2 {
            font-size: 22px; font-weight: 700; margin-top: 2em; margin-bottom: 0.5em;
            color: #111827; padding-bottom: 0.4em; border-bottom: 1px solid #e5e7eb;
        }
        .article-body h3 {
            font-size: 17px; font-weight: 600; margin-top: 1.4em; margin-bottom: 0.4em;
            color: #111827;
        }
        .article-body p { margin-bottom: 1.1em; }
        .article-body ul, .article-body ol { margin-bottom: 1.2em; padding-left: 1.2em; }
        .article-body li { margin-bottom: 0.3em; line-height: 1.6; }
        .article-body strong { font-weight: 600; color: #111827; }
        .article-body blockquote {
            padding: 1em 1.25em; margin: 1.25em 0;
            background: #f5f5f5; border-radius: 10px;
            font-size: 0.95em; color: #6b7280;
            border-left: 3px solid #dc2626;
        }
        .article-body blockquote p { margin-bottom: 0; }
        .article-body .table-wrap {
            overflow-x: auto; margin: 1.25em 0;
            border: 1px solid #e5e7eb; border-radius: 10px;
        }
        .article-body table {
            width: 100%; border-collapse: collapse;
            font-size: 14px; line-height: 1.5;
        }
        .article-body thead th {
            background: #f5f5f5; padding: 10px 14px;
            text-align: left; font-weight: 700; color: #111827;
            border-bottom: 1px solid #e5e7eb;
        }
        .article-body tbody td {
            padding: 8px 14px; border-bottom: 1px solid #f0f0f0;
            color: #374151;
        }
        .article-body tbody tr:last-child td { border-bottom: none; }
        .article-body tbody tr:hover { background: #fafbfc; }
        .article-body tbody td:first-child { font-weight: 600; color: #111827; }
        .article-body img {
            width: 100%; border-radius: 10px;
            margin: 1.25em 0;
        }
        .article-hero-img {
            margin-top: 20px; margin-bottom: 6px;
            border-radius: 12px; overflow: hidden;
        }
        .article-hero-img img {
            width: 100%; aspect-ratio: 16/9; object-fit: cover;
        }
        .article-content-img {
            margin: 1.5em 0; border-radius: 10px; overflow: hidden;
            max-width: 100%;
        }
        .article-content-img img {
            width: 100%; aspect-ratio: 16/9; object-fit: cover;
            margin: 0;
        }
        .article-body a {
            color: #dc2626; text-decoration: underline;
            text-underline-offset: 3px; transition: color 0.2s;
        }
        .article-body a:hover { color: #b91c1c; }

        /* ── Sidebar (domozmsk style) ──────────────────────── */
        .article-sidebar { display: flex; flex-direction: column; gap: 16px; }
        @media (min-width: 960px) { .article-sidebar { position: sticky; top: 24px; height: fit-content; } }

        .sidebar-card {
            background: #fff; border: 1px solid #e6e7ee;
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }
        .sidebar-card__header {
            padding: 16px 20px; background: transparent;
            border-bottom: 1px solid #e6e7ee;
            font-size: 14px; font-weight: 700; color: #111827;
        }
        .sidebar-card__body { padding: 12px 14px 16px; }

        .toc-link {
            display: block; padding: 6px 10px; font-size: 12px;
            color: #6b7280; border-radius: 6px;
            transition: all 0.15s; line-height: 1.4; text-decoration: none;
            border-left: 2px solid transparent;
        }
        .toc-link:hover { color: #dc2626; background: #fef2f2; }
        .toc-link.active { color: #dc2626; background: #fef2f2; border-left-color: #dc2626; font-weight: 600; }

        .sidebar-related-item {
            display: flex; gap: 10px; padding: 8px;
            border-radius: 10px; text-decoration: none;
            transition: background 0.2s;
        }
        .sidebar-related-item:hover { background: #f9fafb; }
        .sidebar-related-img {
            width: 84px; height: 64px; border-radius: 8px;
            object-fit: cover; flex-shrink: 0; background: #f5f5f5;
        }
        .sidebar-related-title {
            font-size: 13px; font-weight: 600; line-height: 1.35; color: #111827;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
            transition: color 0.2s;
        }
        .sidebar-related-item:hover .sidebar-related-title { color: #dc2626; }
        .sidebar-related-date { font-size: 12px; color: #9ca3af; margin-top: 3px; }

        .sidebar-cta-gradient {
            border-radius: 16px; overflow: hidden;
            background: linear-gradient(135deg, #dc2626 0%, #7f1d1d 100%);
            padding: 24px; color: #fff;
        }
        .sidebar-cta-gradient__title {
            font-size: 18px; font-weight: 800; color: #fff; margin-bottom: 6px;
        }
        .sidebar-cta-gradient__desc {
            font-size: 13px; color: rgba(255,255,255,0.7); margin-bottom: 16px; line-height: 1.5;
        }
        .sidebar-cta-gradient__btn {
            display: flex; align-items: center; justify-content: center;
            width: 100%; padding: 12px; border-radius: 10px;
            background: #fff; color: #dc2626;
            font-size: 13px; font-weight: 700;
            transition: background 0.2s; text-decoration: none;
        }
        .sidebar-cta-gradient__btn:hover { background: #fef2f2; }
        .sidebar-cta-gradient__btn svg { margin-left: 6px; width: 14px; height: 14px; }

        /* ── Prev / Next ────────────────────────────────────── */
        .article-prevnext {
            display: grid; grid-template-columns: 1fr 1fr; gap: 12px;
            margin-top: 28px;
        }
        @media (max-width: 640px) { .article-prevnext { grid-template-columns: 1fr; } }
        .article-prevnext__link {
            display: flex; flex-direction: column; gap: 4px;
            padding: 16px; border: 1px solid #e5e7eb; border-radius: 12px;
            background: #fff; transition: all 0.2s;
        }
        .article-prevnext__link:hover {
            border-color: #dc2626;
            box-shadow: 0 4px 16px rgba(220,38,38,0.08);
        }
        .article-prevnext__link--next { text-align: right; align-items: flex-end; }
        .article-prevnext__label {
            font-size: 12px; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.05em; color: #9ca3af;
        }
        .article-prevnext__title {
            font-size: 14px; font-weight: 700; color: #111827; line-height: 1.35;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
            transition: color 0.2s;
        }
        .article-prevnext__link:hover .article-prevnext__title { color: #dc2626; }

        /* ── Related Cluster ────────────────────────────────── */
        .related-cluster { margin-top: 40px; }
        .related-cluster__title {
            font-size: 24px; font-weight: 800; color: #111827;
            margin: 0 0 20px;
        }
        .related-cluster__grid {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px;
        }
        @media (max-width: 1024px) { .related-cluster__grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 560px) { .related-cluster__grid { grid-template-columns: 1fr; } }
        .related-cluster__card {
            display: flex; flex-direction: column;
            border: 1px solid #e5e7eb; border-radius: 12px;
            background: #fff; overflow: hidden; transition: all 0.2s;
        }
        .related-cluster__card:hover { border-color: #dc2626; box-shadow: 0 6px 20px rgba(220,38,38,0.08); }
        .related-cluster__img-wrap {
            height: 140px; overflow: hidden; background: #f3f4f6;
        }
        .related-cluster__img-wrap img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s; }
        .related-cluster__card:hover .related-cluster__img-wrap img { transform: scale(1.04); }
        .related-cluster__body { padding: 14px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
        .related-cluster__cat {
            align-self: flex-start; padding: 3px 10px; border-radius: 6px;
            background: #fef2f2; color: #dc2626;
            font-size: 12px; font-weight: 700;
        }
        .related-cluster__title {
            font-size: 14px; font-weight: 700; color: #111827; line-height: 1.35;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
            transition: color 0.2s;
        }
        .related-cluster__card:hover .related-cluster__title { color: #dc2626; }
        .related-cluster__meta { font-size: 12px; color: #9ca3af; margin-top: auto; }

        /* ── CTA Section ───────────────────────────────────── */
        .cta-section {
            margin-top: 40px; padding: 36px; position: relative; overflow: hidden;
            background: linear-gradient(135deg, #111827 0%, #1f2937 55%, #7f1d1d 130%);
            border-radius: 16px; text-align: center;
        }
        .cta-section::before {
            content: ''; position: absolute; top: -80px; right: -80px;
            width: 240px; height: 240px; pointer-events: none;
            background: radial-gradient(circle, rgba(220,38,38,0.35) 0%, transparent 70%);
        }
        .cta-section > * { position: relative; z-index: 1; }
        .cta-section__title {
            font-size: 20px; font-weight: 800; color: #fff; margin: 0 0 8px;
        }
        .cta-section__desc {
            font-size: 14px; line-height: 1.6; color: #9ca3af;
            max-width: 480px; margin: 0 auto 20px;
        }
        .cta-section__actions { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .cta-section .btn-cta--outline {
            background: rgba(255,255,255,0.06); color: #fff;
            border: 1px solid rgba(255,255,255,0.18);
        }
        .cta-section .btn-cta--outline:hover {
            background: rgba(255,255,255,0.12); border-color: rgba(255,255,255,0.3);
        }

        /* ── Share ─────────────────────────────────────────── */
        .article-share {
            display: flex; align-items: center; gap: 6px;
        }
        .article-share__label {
            font-size: 12px; color: #9ca3af; font-weight: 500;
        }
        .article-share__btn {
            width: 30px; height: 30px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 8px; border: 1px solid #e5e7eb;
            background: #fff; color: #6b7280; cursor: pointer;
            transition: all 0.2s; padding: 0;
        }
        .article-share__btn svg { width: 14px; height: 14px; }
        .article-share__btn:hover { border-color: #dc2626; color: #dc2626; background: #fef2f2; }
        .article-share__btn.copied { background: #dc2626; color: #fff; border-color: #dc2626; }

        /* ── Author Bio ────────────────────────────────────── */
        .author-bio {
            margin-top: 28px; padding: 20px;
            background: #f5f5f5; border: 1px solid #e5e7eb;
            border-radius: 12px;
            display: flex; align-items: center; gap: 14px;
        }
        .author-bio__avatar {
            width: 48px; height: 48px; border-radius: 50%;
            background: #dc2626; color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; font-weight: 800; flex-shrink: 0;
        }
        .author-bio__name {
            font-size: 14px; font-weight: 700; color: #111827;
        }
        .author-bio__role {
            font-size: 12px; color: #9ca3af; margin-top: 2px;
        }
        .author-bio__desc {
            font-size: 12px; line-height: 1.5; color: #6b7280; margin-top: 4px;
        }

        /* ── Back to Top ───────────────────────────────────── */
        .back-to-top {
            position: fixed; bottom: 24px; right: 24px;
            width: 40px; height: 40px; border-radius: 10px;
            background: #dc2626; color: #fff;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; border: none;
            box-shadow: 0 2px 10px rgba(220,38,38,0.3);
            opacity: 0; visibility: hidden;
            transform: translateY(8px);
            transition: all 0.25s;
            z-index: 100;
        }
        .back-to-top.visible {
            opacity: 1; visibility: visible;
            transform: translateY(0);
        }
        .back-to-top:hover { background: #b91c1c; }
        .back-to-top svg { width: 18px; height: 18px; }

        /* ── Reading Progress ──────────────────────────────── */
        .reading-progress {
            position: fixed; top: 0; left: 0; right: 0;
            height: 2px; z-index: 9999;
        }
        .reading-progress__bar {
            height: 100%; width: 0%;
            background: #dc2626;
            transition: width 0.1s linear;
        }

        @media (max-width: 600px) {
            .article-share { display: none; }
        }
        *:focus-visible { outline: 2px solid #dc2626; outline-offset: 2px; border-radius: 4px; }
    </style>
</head>
<body>

<div class="reading-progress" id="reading-progress"><div class="reading-progress__bar" id="reading-progress-bar"></div></div>

<?php include __DIR__ . '/../components/header-shared.php'; ?>

<main class="py-8 lg:py-20 mb-[5%]">
    <section class="article-py">
        <div class="article-container">

            <!-- Breadcrumbs (Schema.org) -->
            <nav class="breadcrumbs" aria-label="Breadcrumb" itemscope itemtype="https://schema.org/BreadcrumbList">
                <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <a itemprop="item" href="<?= htmlspecialchars($site['baseUrl']) ?>"><span itemprop="name">Главная</span></a>
                    <meta itemprop="position" content="1">
                </span>
                <span class="breadcrumbs__sep">/</span>
                <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <a itemprop="item" href="<?= htmlspecialchars($site['baseUrl'] . '/blog') ?>"><span itemprop="name">Блог</span></a>
                    <meta itemprop="position" content="2">
                </span>
                <span class="breadcrumbs__sep">/</span>
                <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <span class="breadcrumbs__current" itemprop="name"><?= htmlspecialchars(mb_strimwidth($article['title'], 0, 50, '...')) ?></span>
                    <meta itemprop="position" content="3">
                </span>
            </nav>

            <div class="article-grid">

                <!-- Article Main (8 cols) -->
                <article class="article-main" itemscope itemtype="https://schema.org/BlogPosting">
                    <meta itemprop="datePublished" content="<?= htmlspecialchars($datePublished) ?>">
                    <meta itemprop="dateModified" content="<?= htmlspecialchars($dateModified) ?>">
                    <meta itemprop="author" content="<?= htmlspecialchars($article['author'] ?? $site['company']) ?>">
                    <meta itemprop="articleSection" content="<?= htmlspecialchars($article['category'] ?? '') ?>">

                    <div class="article-meta-row">
                        <div class="article-meta-left">
                            <time datetime="<?= htmlspecialchars($datePublished) ?>">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <?= ozDateArticle($datePublished) ?>
                            </time>
                            <span class="article-meta-sep">·</span>
                            <span class="article-readtime">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <?= $readTime ?> мин чтения
                            </span>
                        </div>
                        <div class="article-share">
                            <button type="button" class="article-share__btn" title="Поделиться" onclick="if(navigator.share){navigator.share({title:'<?= htmlspecialchars($article['title'], ENT_QUOTES) ?>',url:'<?= htmlspecialchars($pageUrl, ENT_QUOTES) ?>'})}else{navigator.clipboard.writeText('<?= htmlspecialchars($pageUrl, ENT_QUOTES) ?>');this.classList.add('copied');setTimeout(()=>this.classList.remove('copied'),1500)}">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                            </button>
                        </div>
                    </div>

                    <a href="<?= htmlspecialchars($site['baseUrl'] . '/blog') ?>" class="article-cat-chip"><?= htmlspecialchars($article['category'] ?? 'Статья') ?></a>

                    <h1 class="article-title" itemprop="headline"><?= htmlspecialchars($article['title']) ?></h1>

                    <?php if ($tldr !== ''): ?>
                    <section class="article-tldr" aria-label="Коротко">
                        <strong>Коротко</strong>
                        <p itemprop="description"><?= htmlspecialchars($tldr) ?></p>
                    </section>
                    <?php endif; ?>

                    <?php if (!empty($tocItems)): ?>
                    <nav class="article-toc" aria-label="Оглавление">
                        <strong>Оглавление</strong>
                        <ol>
                            <?php foreach ($tocItems as $tocItem): ?>
                                <li><a href="#<?= htmlspecialchars($tocItem['anchor']) ?>"><?= htmlspecialchars($tocItem['title']) ?></a></li>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                    <?php endif; ?>

                    <div class="article-author-row">
                        <div class="article-author-info">
                            <div class="article-author-avatar"><?= htmlspecialchars(mb_substr($article['author'] ?? $site['company'], 0, 1)) ?></div>
                            <div>
                                <div class="article-author-name"><?= htmlspecialchars($article['author'] ?? $site['company']) ?></div>
                                <div class="article-author-label">Автор</div>
                            </div>
                        </div>
                        <div class="article-author-cta">
                            <a href="tel:<?= htmlspecialchars('+' . ltrim(preg_replace('/[^0-9]/', '', $site['phone_clean'] ?? $site['phone'] ?? '+74959892420'), '0+')) ?>" class="btn-cta btn-cta--primary">
                                Позвонить
                            </a>
                            <a href="/contacts" class="btn-cta btn-cta--outline">
                                Написать нам
                            </a>
                        </div>
                    </div>

                    <!-- Article Body -->
                    <?php if (!empty($rawImg)): ?>
                    <div class="article-hero-img">
                        <img src="<?= htmlspecialchars($ogImg) ?>" alt="<?= htmlspecialchars($article['title']) ?>" loading="eager">
                    </div>
                    <?php endif; ?>
                    <div class="article-body" id="article-body"><?= $contentHtml ?></div>

                    <?php
                    $articleHay = mb_strtolower(($article['title'] ?? '') . ' ' . ($article['tags'] ?? '') . ' ' . ($article['content'] ?? ''));
                    $articleCatalogMap = [
                        'арматура' => ['Арматура', '/market/katalog/armatura'],
                        'труба' => ['Трубы', '/market/katalog/truby'],
                        'трубы' => ['Трубы', '/market/katalog/truby'],
                        'лист' => ['Листовой прокат', '/market/katalog/listovoy-prokat'],
                        'балка' => ['Балки', '/market/katalog/balki'],
                        'швеллер' => ['Швеллер', '/market/katalog/shveller'],
                        'уголок' => ['Уголок', '/market/katalog/ugolok'],
                        'профнастил' => ['Профнастил', '/market/katalog/profnastil'],
                        'сетка' => ['Сетка', '/market/katalog/setka'],
                    ];
                    $articleCatalogLinks = [];
                    $articleCatalogUrls = [];
                    foreach ($articleCatalogMap as $kw => $link) {
                        if (str_contains($articleHay, $kw) && !isset($articleCatalogUrls[$link[1]])) {
                            $articleCatalogLinks[] = $link;
                            $articleCatalogUrls[$link[1]] = true;
                            if (count($articleCatalogLinks) >= 3) break;
                        }
                    }
                    if (count($articleCatalogLinks) < 3) {
                        foreach ([['Арматура','/market/katalog/armatura'], ['Трубы','/market/katalog/truby'], ['Листовой прокат','/market/katalog/listovoy-prokat']] as $link) {
                            if (!isset($articleCatalogUrls[$link[1]])) {
                                $articleCatalogLinks[] = $link;
                                $articleCatalogUrls[$link[1]] = true;
                                if (count($articleCatalogLinks) >= 3) break;
                            }
                        }
                    }
                    ?>
                    <section class="article-related-catalog" style="margin-top:28px;padding:18px;border:1px solid #e5e7eb;border-radius:12px;background:#fff">
                        <h2 class="section-title" style="margin-bottom:12px">Подобрать по теме в каталоге</h2>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px">
                            <?php foreach ($articleCatalogLinks as $acl): ?>
                                <a href="<?= htmlspecialchars($acl[1]) ?>" class="article-cat-chip"><?= htmlspecialchars($acl[0]) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <a href="/contacts#specForm" class="btn-cta" style="display:inline-flex;padding:10px 16px;border-radius:10px;background:#dc2626;color:#fff;text-decoration:none;font-weight:600">Загрузить спецификацию и получить расчёт</a>
                    </section>

                    <!-- Tags -->
                    <?php if (!empty($article['tags'])): ?>
                    <div class="article-tags" style="margin-top:24px;">
                        <?php foreach (array_slice(explode(',', $article['tags']), 0, 3) as $tag):
                            $tag = trim($tag); if ($tag): ?>
                            <a href="<?= htmlspecialchars($site['baseUrl'] . '/blog?q=' . urlencode($tag)) ?>"><?= htmlspecialchars($tag) ?></a>
                        <?php endif; endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Prev / Next -->
                    <?php if ($prevArticle || $nextArticle): ?>
                    <div class="article-prevnext">
                        <?php if ($prevArticle): ?>
                        <a href="<?= htmlspecialchars($site['baseUrl'] . '/blog/' . $prevArticle['slug']) ?>" class="article-prevnext__link">
                            <span class="article-prevnext__label">← Предыдущая</span>
                            <span class="article-prevnext__title"><?= htmlspecialchars($prevArticle['title']) ?></span>
                        </a>
                        <?php else: ?>
                        <span></span>
                        <?php endif; ?>
                        <?php if ($nextArticle): ?>
                        <a href="<?= htmlspecialchars($site['baseUrl'] . '/blog/' . $nextArticle['slug']) ?>" class="article-prevnext__link article-prevnext__link--next">
                            <span class="article-prevnext__label">Следующая →</span>
                            <span class="article-prevnext__title"><?= htmlspecialchars($nextArticle['title']) ?></span>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Author Bio -->
                    <div class="author-bio">
                        <div class="author-bio__avatar"><?= htmlspecialchars(mb_substr($article['author'] ?? $site['company'], 0, 1)) ?></div>
                        <div>
                            <div class="author-bio__name"><?= htmlspecialchars($article['author'] ?? $site['company']) ?></div>
                            <div class="author-bio__role">Специалист по металлопрокату</div>
                            <div class="author-bio__desc">Пишем экспертные статьи на основе реального опыта работы с металлом.</div>
                        </div>
                    </div>

                </article>

                <!-- Sidebar (4 cols) -->
                <aside class="article-sidebar">

                    <!-- Table of Contents (рендерим сразу, чтобы блок не появлялся после загрузки и не сдвигал сайдбар) -->
                    <?php if (count($tocItems) >= 2): ?>
                    <div class="sidebar-card" id="toc-sidebar">
                        <div class="sidebar-card__header">Содержание</div>
                        <div class="sidebar-card__body" id="toc-sidebar-body">
                            <?php foreach ($tocItems as $tocItem): ?>
                            <a href="#<?= htmlspecialchars($tocItem['anchor']) ?>" class="toc-link"><?= htmlspecialchars($tocItem['title']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Related Articles -->
                    <?php if (!empty($related)): ?>
                    <div class="sidebar-card">
                        <div class="sidebar-card__header">Читайте также</div>
                        <div class="sidebar-card__body">
                            <?php foreach ($related as $r):
                                $rImg = kavOwnImageUrl((string) ($r['image'] ?? '/public/assets/images/bgpage/product.jpg'), (string) $site['baseUrl']);
                                $rDate = ozDateArticle($r['created_at'] ?? 'now');
                            ?>
                            <a href="<?= htmlspecialchars($site['baseUrl'] . '/blog/' . $r['slug']) ?>" class="sidebar-related-item">
                                <img class="sidebar-related-img" src="<?= htmlspecialchars($rImg) ?>" alt="<?= htmlspecialchars($r['title']) ?>" loading="lazy">
                                <div>
                                    <div class="sidebar-related-title"><?= htmlspecialchars($r['title']) ?></div>
                                    <div class="sidebar-related-date"><?= $rDate ?></div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- CTA Gradient Card -->
                    <div class="sidebar-cta-gradient">
                        <div class="sidebar-cta-gradient__title">Расчёт стоимости</div>
                        <div class="sidebar-cta-gradient__desc">Ответим за 5 минут · Бесплатно</div>
                        <a href="tel:<?= htmlspecialchars('+' . ltrim(preg_replace('/[^0-9]/', '', $site['phone_clean'] ?? $site['phone'] ?? '+74959892420'), '0+')) ?>" class="sidebar-cta-gradient__btn">
                            Позвонить: <?= htmlspecialchars($site['phone'] ?? '+7 (495) 989-24-20') ?>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>

                </aside>
            </div>

            <!-- Related Articles Cluster -->
            <?php if (!empty($related)): ?>
            <div class="related-cluster">
                <h2 class="section-title mb-5">Похожие статьи</h2>
                <div class="related-cluster__grid">
                    <?php foreach ($related as $r):
                        $rImg = kavOwnImageUrl((string) ($r['image'] ?? '/public/assets/images/bgpage/product.jpg'), (string) $site['baseUrl']);
                        $rCat = $r['category'] ?? 'Статья';
                    ?>
                    <a href="<?= htmlspecialchars($site['baseUrl'] . '/blog/' . $r['slug']) ?>" class="related-cluster__card">
                        <div class="related-cluster__img-wrap">
                            <img src="<?= htmlspecialchars($rImg) ?>" alt="<?= htmlspecialchars($r['title']) ?>" loading="lazy">
                        </div>
                        <div class="related-cluster__body">
                            <span class="related-cluster__cat"><?= htmlspecialchars($rCat) ?></span>
                            <div class="related-cluster__title"><?= htmlspecialchars($r['title']) ?></div>
                            <div class="related-cluster__meta"><?= ozDateArticle($r['created_at'] ?? 'now') ?> · <?= estimateReadTime($r['content'] ?? '') ?> мин чтения</div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- CTA -->
            <div class="cta-section">
                <div class="cta-section__title">Нужна консультация по закупке металла?</div>
                <p class="cta-section__desc">Позвоните или напишите — подберём оптимальный сорт, рассчитаем вес и стоимость.</p>
                <div class="cta-section__actions">
                    <a href="tel:<?= htmlspecialchars('+' . ltrim(preg_replace('/[^0-9]/', '', $site['phone_clean'] ?? $site['phone'] ?? '+74959892420'), '0+')) ?>" class="btn-cta btn-cta--primary">Позвонить: <?= htmlspecialchars($site['phone'] ?? '+7 (495) 989-24-20') ?></a>
                    <a href="/contacts" class="btn-cta btn-cta--outline">Написать нам</a>
                </div>
            </div>
        </div>
    </section>
</main>

<button class="back-to-top" id="back-to-top" onclick="window.scrollTo({top:0,behavior:'smooth'})">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
</button>

<?php include_once __DIR__ . '/../components/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var articleBody = document.getElementById('article-body');
    var tocBody = document.getElementById('toc-sidebar-body');

    if (articleBody) {
        var h2s = articleBody.querySelectorAll('h2');
        if (tocBody && h2s.length >= 2) {
            var tocLinks = tocBody.querySelectorAll('.toc-link');
            tocLinks.forEach(function(link) {
                link.addEventListener('click', function(e) {
                    var href = link.getAttribute('href') || '';
                    var target = href.charAt(0) === '#' ? document.getElementById(decodeURIComponent(href.slice(1))) : null;
                    if (!target) return;
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    history.pushState(null, '', link.getAttribute('href'));
                });
            });

            var observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        tocLinks.forEach(function(l) { l.classList.remove('active'); });
                        var idx = Array.prototype.indexOf.call(h2s, entry.target);
                        if (tocLinks[idx]) tocLinks[idx].classList.add('active');
                    }
                });
            }, { rootMargin: '-80px 0px -60% 0px', threshold: 0 });
            h2s.forEach(function(h2) { observer.observe(h2); });
        } else {
            h2s.forEach(function(h2, i) { h2.id = 'section-' + i; });
        }
    }

    var progressBar = document.getElementById('reading-progress-bar');
    if (progressBar) {
        window.addEventListener('scroll', function() {
            var scrollHeight = document.documentElement.scrollHeight - window.innerHeight;
            var scrolled = (window.scrollY / scrollHeight) * 100;
            progressBar.style.width = Math.min(scrolled, 100) + '%';
        }, { passive: true });
    }

    var backToTop = document.getElementById('back-to-top');
    if (backToTop) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 400) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
        }, { passive: true });
    }
});
</script>

<?php
$authorName = trim((string) ($article['author'] ?? $site['company']));
$siteName = trim((string) $site['company']);
if ($authorName === '') $authorName = $siteName;
$authorType = mb_strtolower($authorName) === mb_strtolower($siteName) ? 'Organization' : 'Person';
$authorLd = ['@type' => $authorType, 'name' => $authorName];
if ($authorType === 'Organization') {
    $authorLd['url'] = $site['baseUrl'];
}
if ($authorType === 'Person') {
    $authorLd['jobTitle'] = 'Специалист по металлопрокату';
    if (!empty($article['authorUrl'])) $authorLd['url'] = $article['authorUrl'];
    if (!empty($article['authorSameAs'])) $authorLd['sameAs'] = $article['authorSameAs'];
}
?>
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "BlogPosting",
    "headline": <?= json_encode($article['title'], JSON_UNESCAPED_UNICODE) ?>,
    "description": <?= json_encode($pageDescription !== '' ? $pageDescription : ($article['metaDescription'] ?? $article['excerpt'] ?? ''), JSON_UNESCAPED_UNICODE) ?>,
    "image": <?= json_encode($ogImg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    "author": <?= json_encode($authorLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    "publisher": {
        "@type": "Organization",
        "@id": <?= json_encode($site['baseUrl'] . '#organization', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        "name": <?= json_encode($site['company'], JSON_UNESCAPED_UNICODE) ?>,
        "url": <?= json_encode($site['baseUrl'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        "logo": { "@type": "ImageObject", "url": <?= json_encode($site['baseUrl'] . '/public/assets/images/icons/favicon/favicon.svg', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?> }
    },
    "datePublished": <?= json_encode($datePublished, JSON_UNESCAPED_UNICODE) ?>,
    "dateModified": <?= json_encode($dateModified, JSON_UNESCAPED_UNICODE) ?>,
    "url": <?= json_encode($pageUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    "mainEntityOfPage": { "@type": "WebPage", "@id": <?= json_encode($pageUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?> },
    "articleSection": <?= json_encode($article['category'] ?? 'Металлопрокат', JSON_UNESCAPED_UNICODE) ?>,
    "wordCount": <?= count(preg_split('/\s+/u', trim(strip_tags($article['content'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: []) ?>
}
</script>
<?php
// FAQPage + HowTo + BreadcrumbList — для 100 горячих статей
$faqJson = null;
$howToJson = null;
if (!empty($article['content']) && str_contains($article['content'], 'FAQ')) {
    $faqItems = [];
    // Парсим блоки **Вопрос: ...** Ответ: ...
    if (preg_match_all('/\*\*Вопрос:\s*(.+?)\*\*\s*Ответ:\s*(.+?)(?=\n\*\*Вопрос:|\n## |\z)/su', $article['content'], $m, PREG_SET_ORDER)) {
        foreach ($m as $qa) {
            $q = trim(strip_tags($qa[1]));
            $a = trim(strip_tags($qa[2]));
            $qLower = mb_strtolower($q);
            $articleTitleKey = mb_strtolower(trim((string) $articleTitle));
            $templateQuestion = kavHasGeneratedFiller($q . ' ' . $a);
            $titleInjectedQuestion = $articleTitleKey !== '' && str_contains($qLower, $articleTitleKey);
            if ($q && $a && !$templateQuestion && !$titleInjectedQuestion) $faqItems[] = ['@type'=>'Question','name'=>$q,'acceptedAnswer'=>['@type'=>'Answer','text'=>$a]];
        }
    }
    if (count($faqItems) >= 1) {
        $faqJson = ['@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>$faqItems];
    }
}
// HowTo эмитим только для явно проверенных пошаговых инструкций, не для авто-сгенерированных блоков.
if (!empty($article['howto_verified']) && !empty($article['content']) && str_contains($article['content'], 'Пошаговая инструкция')) {
    preg_match_all('/\d+\.\s+(.+)/', $article['content'], $steps);
    $howSteps = [];
    foreach (array_slice($steps[1] ?? [],0,6) as $s) {
        $s = trim(strip_tags($s));
        if ($s) $howSteps[] = ['@type'=>'HowToStep','name'=>$s,'text'=>$s];
    }
    if (count($howSteps) >= 2) {
        $howToJson = ['@context'=>'https://schema.org','@type'=>'HowTo','name'=>$article['title'],'step'=>$howSteps,'totalTime'=>'PT15M'];
    }
}
if ($faqJson): ?>
<script type="application/ld+json"><?= json_encode($faqJson, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT) ?></script>
<?php endif; ?>
<?php if ($howToJson): ?>
<script type="application/ld+json"><?= json_encode($howToJson, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT) ?></script>
<?php endif; ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {"@type":"ListItem","position":1,"name":"Главная","item":"<?= $site['baseUrl'] ?>/"},
    {"@type":"ListItem","position":2,"name":"Блог","item":"<?= $site['baseUrl'] ?>/blog"},
    {"@type":"ListItem","position":3,"name":<?= json_encode($article['title'], JSON_UNESCAPED_UNICODE) ?>,"item":<?= json_encode($pageUrl, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>}
  ]
}
</script>
</body>
</html>
