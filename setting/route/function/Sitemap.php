<?php declare(strict_types=1);

namespace Setting\route\function;

/**
 * Генератор XML Sitemap для SEO
 */
class Sitemap
{

    /**
     * Генерация sitemap.xml
     * @param string $format 'yandex' или 'google'
     */
    public static function generate(string $format = 'yandex'): string
    {
        $instance = new self();
        return $instance->buildXml($format);
    }

    public static function saveToFile(string $path, string $content): bool
    {
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        return file_put_contents($path, $content) !== false;
    }

    // Лёгкий кэш: 2 файла sitemap_*.xml (~3МБ каждый), TTL 1ч, не растёт
    public static function outputCompressed(string $format = 'yandex', bool $createFile = false): void
    {
        $filePath = './file/sitemap_' . $format . '.xml';
        if (file_exists($filePath) && (time() - filemtime($filePath)) < 3600) {
            $etag = md5_file($filePath);
            if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === $etag) { http_response_code(304); return; }
            header('Content-Type: application/xml; charset=utf-8');
            header('ETag: ' . $etag);
            header('Cache-Control: public, max-age=3600');
            readfile($filePath);
            return;
        }
        $xml = self::generate($format);
        $etag = md5($xml);
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === $etag) { http_response_code(304); return; }
        if ($createFile) self::saveToFile($filePath, $xml);
        header('Content-Type: application/xml; charset=utf-8');
        header('ETag: ' . $etag);
        header('Cache-Control: public, max-age=3600');
        header('Content-Length: ' . strlen($xml));
        echo $xml;
    }

    /**
     * Построение XML
     * @param string $format 'yandex' или 'google'
     */
    private function buildXml(string $format = 'yandex'): string
    {
        $urls = $this->collectUrls();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $url) {
            $xml .= $this->buildUrlEntry($url, $format);
        }

        $xml .= '</urlset>' . "\n";
        return $xml;
    }

    /**
     * Сбор всех URL
     */
    private function collectUrls(): array
    {
        $urls = [];

        // Главная страница
        $urls[] = [
            'loc' => '/',
            'priority' => '1.0',
            'changefreq' => 'daily'
        ];

        // Страница маркета
        $urls[] = [
            'loc' => '/market',
            'priority' => '0.9',
            'changefreq' => 'daily'
        ];

        // Статические страницы
        $otherPages = [
            '/about',
            '/contacts',
            '/delivery',
            '/delivery-map',
            '/guarantees',
            '/services',
            '/tools'
        ];
        foreach ($otherPages as $page) {
            $urls[] = [
                'loc' => $page,
                'priority' => '0.5',
                'changefreq' => 'monthly'
            ];
        }

        // Отдельные посадочные под спрос + услуги
        $extraLandings = [
            '/armatura-8-mm', '/armatura-10-mm', '/armatura-12-mm', '/armatura-16-mm', '/armatura-a500s',
            '/balka-dvutavrovaya-20', '/balka-dvutavrovaya-30-s',
            '/truba-profilnaya-40x20', '/truba-profilnaya-60x40', '/truba-profilnaya-80x80', '/truba-profilnaya-100x100',
            '/shveller-10p', '/shveller-12p', '/shveller-16p',
            '/services/cutting', '/services/bending', '/services/welding', '/services/painting', '/services/delivery', '/services/consult',
        ];
        foreach ($extraLandings as $landingUrl) {
            $urls[] = ['loc' => $landingUrl, 'priority' => '0.7', 'changefreq' => 'weekly'];
        }

        // Блог: список и статьи
        $blogFile = __DIR__ . '/../../../public/blog/data/articles.json';
        if (file_exists($blogFile)) {
            $blogArticles = json_decode(file_get_contents($blogFile), true) ?? [];
            $urls[] = [
                'loc' => '/blog',
                'priority' => '0.6',
                'changefreq' => 'weekly'
            ];
            foreach ($blogArticles as $article) {
                if (!empty($article['slug'])) {
                    $urls[] = [
                        'loc' => '/blog/' . $article['slug'],
                        'priority' => '0.8',
                        'changefreq' => 'weekly',
                        'lastmod' => $article['updated_at'] ?? $article['created_at'] ?? null
                    ];
                }
            }
        }

        // Получаем все продукты/категории/подкатегории
        $products = Functions::listProducts();

        // Собираем уникальные категории
        $categories = [];
        $subcategories = [];
        $productUrls = [];

        foreach ($products as $product) {
            $badge = $product['badge'] ?? null;
            $canonicalUrl = $product['seo']['canonicalUrl'] ?? null;

            if (!$canonicalUrl) {
                continue;
            }

            // Очищаем URL
            $canonicalUrl = str_replace(\Setting\route\function\Functions::site()['baseUrl'], '', $canonicalUrl);

            // Не пускаем в sitemap мусорные/неканонические URL
            if ($canonicalUrl === '' || $canonicalUrl[0] !== '/' || str_contains($canonicalUrl, '?') || str_contains($canonicalUrl, '#')) {
                continue;
            }

            // Категории (priority 0.8)
            if ($badge === 'Категория') {
                $categories[$canonicalUrl] = [
                    'loc' => $canonicalUrl,
                    'priority' => '0.8',
                    'changefreq' => 'weekly'
                ];
            }
            // Подкатегории (priority 0.7)
            elseif ($badge === 'Подкатегория') {
                $subcategories[$canonicalUrl] = [
                    'loc' => $canonicalUrl,
                    'priority' => '0.7',
                    'changefreq' => 'weekly'
                ];
            }
            // Товары (priority 0.6)
            else {
                $productUrls[$canonicalUrl] = [
                    'loc' => $canonicalUrl,
                    'priority' => '0.6',
                    'changefreq' => 'weekly'
                ];
            }
        }

        // Добавляем в порядке важности
        $urls = array_merge($urls, $categories, $subcategories, $productUrls);

        // Лимит протокола Sitemap — 50 000 URL на один файл
        if (count($urls) > 50000) {
            $urls = array_slice($urls, 0, 50000);
        }

        return $urls;
    }

    /**
     * Построение записи URL
     * @param string $format 'yandex' или 'google'
     */
    private function buildUrlEntry(array $url, string $format = 'yandex'): string
    {
        $fullUrl = \Setting\route\function\Functions::site()['baseUrl'] . $url['loc'];

        $xml = "  <url>\n";
        $xml .= "    <loc>" . htmlspecialchars($fullUrl, ENT_XML1, 'UTF-8') . "</loc>\n";

        // lastmod пишем только если дата реально известна.
        // Нельзя подставлять сегодняшнюю дату всем URL — поисковики перестают доверять lastmod.
        if (!empty($url['lastmod'])) {
            $ts = strtotime((string) $url['lastmod']);
            if ($ts !== false) {
                $xml .= "    <lastmod>" . date('Y-m-d', $ts) . "</lastmod>\n";
            }
        }

        // Для Яндекса добавляем changefreq и priority
        if ($format === 'yandex') {
            $xml .= "    <changefreq>" . $url['changefreq'] . "</changefreq>\n";
            $xml .= "    <priority>" . $url['priority'] . "</priority>\n";
        }

        $xml .= "  </url>\n";

        return $xml;
    }
}
