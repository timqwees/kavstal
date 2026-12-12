<?php
declare(strict_types=1);

/**
 * IndexNow submission для kavstal.ru.
 *
 * Использование:
 *   php bin/indexnow_submit.php --sitemap          # все URL из sitemap.xml
 *   php bin/indexnow_submit.php --sitemap --dry-run # проверить без отправки
 *   php bin/indexnow_submit.php --urls urls.txt     # список URL по одному в строке
 *   php bin/indexnow_submit.php https://site/a https://site/b
 *
 * Файл-ключа отдаётся из корня сайта: /<key>.txt.
 */

const INDEXNOW_KEY = '9c4e7a1b5d8f2a6c';
const INDEXNOW_HOST = 'www.kavstal.ru';
const INDEXNOW_ENDPOINT = 'https://api.indexnow.org/indexnow';

$args = array_slice($argv, 1);
$urls = [];
$dryRun = in_array('--dry-run', $args, true);

if (in_array('--sitemap', $args, true)) {
    $sitemapUrl = 'https://www.kavstal.ru/sitemap.xml';
    $sitemapOption = array_search('--sitemap-url', $args, true);
    if ($sitemapOption !== false && isset($args[$sitemapOption + 1])) {
        $sitemapUrl = (string) $args[$sitemapOption + 1];
    }

    $sitemap = file_get_contents($sitemapUrl);
    if ($sitemap === false) {
        fwrite(STDERR, "Не удалось получить sitemap.xml\n");
        exit(1);
    }

    preg_match_all('/<loc>\s*(.*?)\s*<\/loc>/si', $sitemap, $matches);
    $urls = $matches[1] ?? [];
    $urls = array_map(
        fn($url) => html_entity_decode(trim($url), ENT_QUOTES | ENT_XML1, 'UTF-8'),
        $urls,
    );
} elseif (in_array('--urls', $args, true)) {
    $file = $args[array_search('--urls', $args, true) + 1] ?? '';
    $urls = $file !== '' ? (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [];
} else {
    $optionValues = ['--sitemap-url', '--urls'];
    $urls = array_values(array_filter($args, function ($arg) use ($optionValues) {
        return !in_array($arg, ['--dry-run', '--sitemap'], true) && !in_array($arg, $optionValues, true);
    }));
}

$urls = array_values(array_unique(array_filter(array_map('trim', $urls))));
$urls = array_values(array_filter($urls, function ($url) {
    return str_starts_with($url, 'http://') || str_starts_with($url, 'https://');
}));

if ($urls === []) {
    fwrite(STDERR, "Нет URL для отправки\n");
    exit(1);
}

if (count($urls) > 10000) {
    fwrite(STDERR, "Слишком много URL за раз (макс. 10000), разбейте файл\n");
    exit(1);
}

if ($dryRun) {
    echo "Dry run: URL готовы к отправке: " . count($urls) . "\n";
    echo "Ключ проверки: https://" . INDEXNOW_HOST . '/<key>.txt' . "\n";
    exit(0);
}

$payload = [
    'key' => INDEXNOW_KEY,
    'keyLocation' => 'https://' . INDEXNOW_HOST . '/' . INDEXNOW_KEY . '.txt',
    'host' => INDEXNOW_HOST,
    'urlList' => $urls,
];

$ch = curl_init(INDEXNOW_ENDPOINT);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 60,
]);
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

if ($response === false) {
    fwrite(STDERR, "Ошибка cURL: {$error}\n");
    exit(1);
}

$success = $code >= 200 && $code < 300;

echo "HTTP {$code}: {$response}\n";
echo ($success ? 'Отправлено URL: ' : 'Не принято IndexNow, URL в запросе: ') . count($urls) . "\n";
exit($success ? 0 : 1);