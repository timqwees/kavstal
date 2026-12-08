<?php
declare(strict_types=1);

/**
 * IndexNow submission для kavstal.ru.
 *
 * Использование:
 *   php tools/indexnow_submit.php --sitemap          # все URL из sitemap.xml
 *   php tools/indexnow_submit.php --urls urls.txt     # список URL по одному в строке
 *   php tools/indexnow_submit.php https://site/a https://site/b
 *
 * Ключ IndexNow: 9c4e7a1b5d8f2a6c
 * Файл-ключ должен лежать в корне сайта: /9c4e7a1b5d8f2a6c.txt
 */

const INDEXNOW_KEY = '9c4e7a1b5d8f2a6c';
const INDEXNOW_HOST = 'www.kavstal.ru';
const INDEXNOW_ENDPOINT = 'https://api.indexnow.org/indexnow';

$args = array_slice($argv, 1);
$urls = [];

if (in_array('--sitemap', $args, true)) {
    $sitemap = file_get_contents('https://www.kavstal.ru/sitemap.xml');
    if ($sitemap === false) {
        fwrite(STDERR, "Не удалось получить sitemap.xml\n");
        exit(1);
    }
    preg_match_all('/<loc>(.*?)<\/loc>/', $sitemap, $m);
    $urls = array_filter($m[0] ?? []);
} elseif (in_array('--urls', $args, true)) {
    $file = $args[array_search('--urls', $args, true) + 1] ?? '';
    $urls = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
} else {
    $urls = $args;
}

$urls = array_values(array_unique(array_filter(array_map('trim', $urls))));
$urls = array_values(array_filter($urls, fn($u) => str_starts_with($u, 'http')));

if ($urls === []) {
    fwrite(STDERR, "Нет URL для отправки\n");
    exit(1);
}

if (count($urls) > 10000) {
    fwrite(STDERR, "Слишком много URL за раз (макс. 10000), разбейте файл\n");
    exit(1);
}

$payload = [
    'key' => INDEXNOW_KEY,
    'host' => INDEXNOW_HOST,
    'urlList' => $urls,
];

$ch = curl_init(INDEXNOW_ENDPOINT);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 60,
]);
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($response === false) {
    fwrite(STDERR, "Ошибка cURL: {$error}\n");
    exit(1);
}

echo "HTTP {$code}: {$response}\n";
echo "Отправлено URL: " . count($urls) . "\n";
exit($code >= 200 && $code < 300 ? 0 : 1);