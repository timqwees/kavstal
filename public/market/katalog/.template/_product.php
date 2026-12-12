<?php
// $productID передан из роута как $name (последний сегмент URL)
$productID = $name ?? basename(dirname(__FILE__));
// =====================
$product = Setting\route\function\Functions::showProduct($productID);
$site = Setting\route\function\Functions::site();

// Абсолютный URL без двойных слэшей: canonicalUrl в каталоге уже начинается с "/".
$absUrl = static function (string $path) use ($site): string {
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return rtrim((string) $site['baseUrl'], '/') . '/' . ltrim($path, '/');
};

// Обрезка meta-текста по границе слова, чтобы заголовок не рвался посередине («характер»).
$trimMeta = static function (string $text, int $max): string {
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if ($max < 4 || mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false && $space > (int) ($max * 0.55)) {
        $cut = mb_substr($cut, 0, $space);
    }
    return rtrim($cut, " \t\n\r\0\x0B.,;:—-") . '…';
};

$productName = (string) ($product['name'] ?? $product['title'] ?? 'Товар');
$productUnits = is_array($product['units'] ?? null) ? $product['units'] : [];
$firstUnit = (string) (array_key_first($productUnits) ?? '');
$firstPrice = is_numeric($productUnits[$firstUnit] ?? null) ? (float) $productUnits[$firstUnit] : 0.0;
$inStock = !empty($product['in_stock']);
$productSpecs = [];
if (!empty($product['specs']) && is_array($product['specs'])) {
    foreach ($product['specs'] as $specKey => $specVal) {
        if (is_array($specVal) && isset($specVal['label'], $specVal['value'])) {
            $productSpecs[(string) $specVal['label']] = (string) $specVal['value'];
        } elseif (is_string($specVal) && $specVal !== '') {
            $productSpecs[(string) $specKey] = $specVal;
        }
    }
}
$productCategory = (string) ($product['categories']['title'] ?? '');
$productSubcategory = (string) ($product['categories']['subcategory_title'] ?? '');
// 404 для неизвестного товара (Unknown / legacy Uknown) — до кэша, чтобы не отдавать закэшированный 200
// Старые cloned URL X-2 / X-3 / X-4 / X-5 склеиваем одной 301 на канонический X.
if (!empty($product['_not_found'])) {
    $clonedBaseID = preg_replace('/-\d+$/', '', (string) $productID) ?? (string) $productID;
    if ($clonedBaseID !== $productID) {
        $clonedBaseProduct = Setting\route\function\Functions::showProduct($clonedBaseID);
        if (empty($clonedBaseProduct['_not_found'])) {
            $clonedTarget = (string) ($clonedBaseProduct['seo']['canonicalUrl'] ?? '/market');
            http_response_code(301);
            header('Location: ' . $clonedTarget, true, 301);
            if (ob_get_level()) { ob_end_clean(); }
            exit;
        }
    }
}
if (!empty($product['_not_found']) || ($product['title'] ?? '') === 'Uknown' || ($product['title'] ?? '') === 'Unknown') {
    http_response_code(404);
    // Удаляем битый кэш если есть (с учётом хоста)
    $_tmpKey = 'product_' . md5(($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? ''));
    $_tmpFile = __DIR__ . '/../../../../app/Storage/cache/html/' . $_tmpKey . '.html';
    if (is_file($_tmpFile)) @unlink($_tmpFile);
    if (ob_get_level()) { ob_end_clean(); }
    $path = $_SERVER['REQUEST_URI'] ?? $productID;
    include dirname(__DIR__, 4) . '/app/Models/Router/view/404/404.html';
    return;
}
// HTML-кэш полностью отключён для экономии диска (13GB лимит)
$_noCache = true;
$_cacheKey = '';
$_cacheFile = '';
$katalog = $katalog ?? '';
// =====================
// Сообщения для пользователя
$notification = App\Models\Network\Message::controll();
$successMessage = $notification['type'] === 'success' ? $notification['message'] : '';
$errorMessage = $notification['type'] === 'error' ? $notification['message'] : '';
// =====================
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    $isCategory = ($product['badge'] ?? '') === 'Категория';
    $isSubcategory = ($product['badge'] ?? '') === 'Подкатегория';
    $isListingPage = $isCategory || $isSubcategory;

    if ($isListingPage) {
        $defaultTitle = ($product['name'] ?? $product['title']) . ' — каталог металлопроката | КАВ СТАЛЬ';
        $defaultDescription = ($product['name'] ?? $product['title']) . ' — каталог продукции. Цены, характеристики, ГОСТ. Доставка по Москве и МО. Самовывоз.';
        $defaultKeywords = ($product['name'] ?? $product['title']) . ', каталог, металлопрокат, купить, цены, доставка Москва';
        $ogType = 'website';
        $ogImage = '/public/assets/images/bgpage/market.jpg';
    } else {
        // Короткий шаблон: название + ключевые запросы + бренд, без обрыва на полуслове.
        $brandSuffix = ' | ' . ($site['company'] ?? 'КАВ СТАЛЬ');
        $defaultTitle = $productName . ' — цена, ГОСТ' . $brandSuffix;
        if (mb_strlen($defaultTitle) > 65) {
            $defaultTitle = $productName . ' — цена, ГОСТ';
        }
        $defaultDescription = $productName . ' — цена, характеристики, наличие и доставка по Москве и МО. ГОСТ, резка в размер, сертификаты. Поставщик — ' . ($site['company'] ?? 'КАВ СТАЛЬ') . '.';
        $defaultKeywords = $productName . ', ' . ($product['title'] ?? '') . ', купить ' . ($product['categories']['title'] ?? 'металлопрокат') . ', ' . ($product['categories']['title'] ?? '') . ', металлопрокат москва, сортовой прокат, купить арматуру, доставка металлопроката';
        $ogType = 'product';
        $ogImage = '/public/assets/images/bgpage/product.jpg';
    }
    // Защита от двойного протокола: изображения/канонические URL могут быть уже абсолютными
    $canonicalPath = (string) ($product['seo']['canonicalUrl'] ?? '/');
    $canonicalAbs = preg_match('#^https?://#i', $canonicalPath) ? $canonicalPath : $site['baseUrl'] . $canonicalPath;
    $ogImgSrc = (string) ($product['images'][0] ?? $ogImage);
    $ogImgAbs = preg_match('#^https?://#i', $ogImgSrc) ? $ogImgSrc : $site['baseUrl'] . $ogImgSrc;
    $org = \Setting\route\function\Functions::orgProfile();
    // Жёсткий лимит snippet: title ≤65, description ≤170, обрезка по границе слова
    $metaTitle = $trimMeta((string) ($product['seo']['metaTitle'] ?? $defaultTitle), 65);
    $metaDescription = $trimMeta((string) ($product['seo']['metaDescription'] ?? $defaultDescription), 170);
    ?>
    <title><?= htmlspecialchars($metaTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDescription) ?>">
    <meta name="keywords" content="<?= htmlspecialchars(isset($product['seo']['keywords']) ? (is_array($product['seo']['keywords']) ? implode(', ', $product['seo']['keywords']) : (string)$product['seo']['keywords']) : $defaultKeywords) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalAbs) ?>">

    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="<?= htmlspecialchars($metaTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDescription) ?>">
    <meta property="og:type" content="<?= $ogType ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalAbs) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($ogImgAbs) ?>">
    <meta property="og:image:alt" content="<?= htmlspecialchars($productName) ?>">
    <meta property="og:image:width" content="800">
    <meta property="og:image:height" content="600">
    <meta property="og:site_name" content="<?= htmlspecialchars($site['company'] ?? 'КАВ СТАЛЬ') ?>">
    <meta property="og:locale" content="ru_RU">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($metaTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($metaDescription) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($ogImgAbs) ?>">
    <meta name="twitter:image:alt" content="<?= htmlspecialchars($productName) ?>">

    <!-- Additional SEO Meta Tags -->
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <meta name="author" content="<?= htmlspecialchars($site['company'] ?? 'КАВ СТАЛЬ') ?>">

    <!-- favicon -->
    <link rel="icon" type="image/png"
        href="<?php echo $site['baseUrl']; ?>/public/assets/images/icons/favicon/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml"
        href="<?php echo $site['baseUrl']; ?>/public/assets/images/icons/favicon/favicon.svg" />
    <link rel="shortcut icon" href="<?php echo $site['baseUrl']; ?>/public/assets/images/icons/favicon/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180"
        href="<?php echo $site['baseUrl']; ?>/public/assets/images/icons/favicon/apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="КАВ СТАЛЬ" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous">
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Geist:wght@100..900&display=swap" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@100..900&display=swap">
    </noscript>
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700;800&display=swap"
        as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700;800&display=swap">
    </noscript>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin="anonymous">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin="anonymous">
    <link rel="preconnect" href="<?= $site['baseUrl'] ?>" crossorigin="anonymous">

    <!-- Structured Data JSON-LD -->
    <script type="application/ld+json">
        <?php
        $orgSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $site['baseUrl'] . '#organization',
            'name' => $site['company'],
            'legalName' => $org['legalName'] ?? $site['company'],
            'url' => $site['baseUrl'],
            'logo' => (isset($org['logo']) && is_string($org['logo'])) ? $org['logo'] : $site['logo'],
            'description' => 'Металлопрокат и поставки по Москве и МО | КавСталь',
            'telephone' => $org['telephone'] ?? ($site['phone_clean'] ?? ''),
            'email' => $org['email'] ?? ($site['email'] ?? ''),
            'address' => $org['address'] ?? null,
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'sales',
                'telephone' => $org['telephone'] ?? ($site['phone_clean'] ?? ''),
                'email' => $org['email'] ?? ($site['email'] ?? ''),
                'areaServed' => 'RU',
                'availableLanguage' => 'ru'
            ],
            'identifier' => [
                ['@type' => 'PropertyValue', 'name' => 'ИНН', 'value' => '9719080724'],
                ['@type' => 'PropertyValue', 'name' => 'ОГРН', 'value' => '1257700303838']
            ]
        ];
        if (!empty($org['sameAs']) && is_array($org['sameAs'])) {
            $orgSchema['sameAs'] = array_values($org['sameAs']);
        }
        if (!empty($org['openingHours']) && is_array($org['openingHours'])) {
            $dayMap = [
                'Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday',
                'Fr' => 'Friday', 'Sa' => 'Saturday', 'Su' => 'Sunday'
            ];
            $orgSchema['openingHoursSpecification'] = [];
            foreach ($org['openingHours'] as $hours) {
                [$days, $time] = array_pad(explode(' ', trim((string) $hours), 2), 2, '');
                [$opens, $closes] = array_pad(explode('-', $time, 2), 2, '');
                if ($days === '' || $opens === '' || $closes === '') {
                    continue;
                }
                $dayList = [];
                if (str_contains($days, '-')) {
                    [$from, $to] = explode('-', $days, 2);
                    $codes = array_keys($dayMap);
                    $start = array_search($from, $codes, true);
                    $end = array_search($to, $codes, true);
                    if ($start !== false && $end !== false) {
                        foreach ($codes as $i => $code) {
                            if ($i >= $start && $i <= $end) {
                                $dayList[] = $dayMap[$code];
                            }
                        }
                    }
                } elseif (isset($dayMap[$days])) {
                    $dayList[] = $dayMap[$days];
                }
                if ($dayList) {
                    $orgSchema['openingHoursSpecification'][] = [
                        '@type' => 'OpeningHoursSpecification',
                        'dayOfWeek' => $dayList,
                        'opens' => $opens,
                        'closes' => $closes
                    ];
                }
            }
        }
        echo json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        ?>
    </script>

    <script type="application/ld+json">
    <?php
    $categoryId = (string) ($product['categories']['id'] ?? '');
    $parentId = (string) ($product['categories']['parent_id'] ?? '');

    // Загружаем товары один раз для хлебных крошек и похожих товаров
    $allProducts = Setting\route\function\Functions::getMarketProducts();

    $parentCategory = null;
    $subcategoryItem = null;
    foreach ($allProducts as $p) {
        if ($parentId !== '' && ($p['id'] ?? '') === $parentId) {
            $parentCategory = $p;
        }
        if ($categoryId !== '' && ($p['id'] ?? '') === $categoryId && ($p['badge'] ?? '') === 'Подкатегория') {
            $subcategoryItem = $p;
        }
    }

    $crumbParentTitle = (string) ($parentCategory['title'] ?? $productCategory);
    $crumbParentPath = (string) ($parentCategory['seo']['canonicalUrl'] ?? ('/market/katalog/' . $parentId));
    $crumbSubTitle = '';
    $crumbSubPath = '';
    if ($subcategoryItem) {
        $crumbSubTitle = (string) ($subcategoryItem['name'] ?? $subcategoryItem['title'] ?? $productSubcategory);
        $crumbSubPath = (string) ($subcategoryItem['seo']['canonicalUrl'] ?? '');
        if ($crumbSubPath === '') {
            $shortCatId = ($parentId !== '' && str_starts_with($categoryId, $parentId . '-'))
                ? substr($categoryId, strlen($parentId) + 1)
                : $categoryId;
            $crumbSubPath = '/market/katalog/' . $parentId . '/' . $shortCatId;
        }
    }

    $breadcrumbItems = [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Главная',
            'item' => $absUrl('/')
        ],
        [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => 'Каталог',
            'item' => $absUrl('/market')
        ]
    ];

    $position = 3;
    if ($crumbParentTitle !== '' && $crumbParentPath !== '') {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => $crumbParentTitle,
            'item' => $absUrl($crumbParentPath)
        ];
    }
    if ($crumbSubTitle !== '' && $crumbSubPath !== '') {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => $crumbSubTitle,
            'item' => $absUrl($crumbSubPath)
        ];
    }

    $breadcrumbItems[] = [
        '@type' => 'ListItem',
        'position' => $position,
        'name' => $productName,
        'item' => $canonicalAbs
    ];

    $breadcrumbList = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'numberOfItems' => count($breadcrumbItems),
        'itemListElement' => $breadcrumbItems
    ];
    echo json_encode($breadcrumbList, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    ?>
    </script>

    <script type="application/ld+json">
        <?php
        $isCategory = ($product['badge'] ?? '') === 'Категория';
        $isSubcategory = ($product['badge'] ?? '') === 'Подкатегория';
        $isListingPage = $isCategory || $isSubcategory;

        if ($isListingPage) {
            // CollectionPage schema for category/subcategory pages
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                '@id' => $absUrl((string) ($product['seo']['canonicalUrl'] ?? '/')) . '#collection',
                'name' => $productName,
                'description' => $product['description'] ?? '',
                'url' => $absUrl((string) ($product['seo']['canonicalUrl'] ?? '/')),
                'image' => $product['images'][0] ?? $absUrl('/public/assets/images/bgpage/market.jpg'),
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'name' => $productName,
                    'description' => $product['description'] ?? '',
                    'numberOfItems' => 0,
                    'itemListElement' => []
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $site['company'],
                    'url' => $site['baseUrl'],
                    'logo' => (isset($org['logo']) && is_string($org['logo'])) ? $org['logo'] : $absUrl('/public/assets/images/icons/favicon/favicon.svg')
                ]
            ];
        } else {
            $schemaImages = [];
            foreach (($product['images'] ?? []) as $schemaImage) {
                if (is_string($schemaImage) && $schemaImage !== '') {
                    $schemaImages[] = $absUrl($schemaImage);
                }
            }
            if (empty($schemaImages)) {
                $schemaImages[] = $ogImgAbs;
            }

            $additionalProperties = [];
            foreach ($productSpecs as $specLabel => $specValue) {
                if ($specValue === '') {
                    continue;
                }
                $additionalProperties[] = [
                    '@type' => 'PropertyValue',
                    'name' => $specLabel,
                    'value' => $specValue
                ];
            }

            $schemaCategory = trim($productCategory . ($productSubcategory !== '' ? ' / ' . $productSubcategory : ''));

            // Product schema for actual products
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                '@id' => $canonicalAbs . '#product',
                'name' => $productName,
                'description' => trim((string) ($product['description'] ?? '')) !== '' ? $product['description'] : $productName,
                'image' => $schemaImages,
                'url' => $canonicalAbs,
                'sku' => mb_strlen((string) ($product['id'] ?? $productID)) > 50 ? md5((string) ($product['id'] ?? $productID)) : (string) ($product['id'] ?? $productID),
                'mpn' => (string) ($product['id'] ?? $productID),
                'category' => $schemaCategory,
                'additionalProperty' => $additionalProperties
            ];

            // Offer публикуем только при реальной цене (не 0 и не «по запросу»).
            if ($firstPrice > 0 && $firstUnit !== '') {
                $offerPrice = number_format($firstPrice, 0, '', '');
                $schema['offers'] = [
                    '@type' => 'Offer',
                    'url' => $canonicalAbs,
                    'price' => $offerPrice,
                    'priceCurrency' => 'RUB',
                    'priceSpecification' => [
                        '@type' => 'UnitPriceSpecification',
                        'price' => $offerPrice,
                        'priceCurrency' => 'RUB',
                        'unitText' => $firstUnit,
                        'referenceQuantity' => [
                            '@type' => 'QuantitativeValue',
                            'value' => 1,
                            'unitText' => $firstUnit
                        ]
                    ],
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder',
                    'seller' => [
                        '@type' => 'Organization',
                        '@id' => $site['baseUrl'] . '#organization',
                        'name' => $site['company'],
                        'url' => $site['baseUrl'],
                        'telephone' => $org['telephone'],
                        'email' => $site['email'],
                        'image' => (isset($org['logo']) && is_string($org['logo'])) ? $org['logo'] : $absUrl('/public/assets/images/icons/favicon/favicon.svg'),
                        'address' => $org['address']
                    ],
                    // Сроки из реальных условий поставки; стоимость доставки не фиксируем —
                    // она рассчитывается индивидуально, поэтому shippingRate не публикуем.
                    'shippingDetails' => [
                        '@type' => 'OfferShippingDetails',
                        'deliveryTime' => [
                            '@type' => 'ShippingDeliveryTime',
                            'handlingTime' => [
                                '@type' => 'QuantitativeValue',
                                'minValue' => '0',
                                'maxValue' => '1',
                                'unitCode' => 'DAY'
                            ],
                            'transitTime' => [
                                '@type' => 'QuantitativeValue',
                                'minValue' => '0',
                                'maxValue' => '3',
                                'unitCode' => 'DAY'
                            ]
                        ],
                        'shippingDestination' => [
                            '@type' => 'DefinedRegion',
                            'addressCountry' => 'RU'
                        ]
                    ]
                ];
            }
        }
        echo json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        ?>
    </script>

    <!-- Font Awesome -->
    <link rel="preload" href="/public/assets/vendor/fontawesome/css/all.min.css" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="/public/assets/vendor/fontawesome/css/all.min.css">
    </noscript>

    <!-- Tailwind CSS -->
    <link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/tailwind.min.css') ?>">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" defer></script>
    <script src="<?= \Setting\route\function\Functions::assetVer('/public/assets/scripts/components/cart-favorites.min.js') ?>" defer></script>

    <!-- Swiper Slider CSS -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
    </noscript>

    <!-- Intl Tel Input CSS -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/intl-tel-input@27.1.3/dist/css/intlTelInput.css" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@27.1.3/dist/css/intlTelInput.css">
    </noscript>

    <!-- Local Styles -->
    <link rel="preload" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/catalog.min.css') ?>" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/catalog.min.css') ?>">
    </noscript>

    <style>
        .swiper-pagination-bullet {
            width: 6px;
            height: 6px;
            background: #d1d5db;
            opacity: 0.7;
            transition: all 0.3s ease;
        }

        .swiper-pagination-bullet-active {
            width: 20px;
            border-radius: 3px;
            background: #ef4444;
            opacity: 1;
        }

        .thumbnail-btn.active {
            border-color: #ef4444;
        }

        .mobile-menu {
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
        }

        .mobile-menu.active {
            transform: translateX(0);
        }

        .mobile-menu-overlay {
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease-in-out, visibility 0.3s ease-in-out;
        }

        .mobile-menu-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        #main-image {
            transition: transform 0.3s ease;
            cursor: zoom-in;
        }

        #main-image:hover {
            transform: scale(1.05);
        }

        @media (max-width: 1024px) {
            #main-image:hover {
                transform: none;
                cursor: default;
            }
        }

        /* Mobile gallery */
        .product-gallery-mobile .swiper-slide-active>div {
            box-shadow: none;
        }

        .product-gallery-pagination .swiper-pagination-bullet {
            background: #d1d5db;
            opacity: 0.7;
            width: 6px;
            height: 6px;
            transition: all 0.3s ease;
        }

        .product-gallery-pagination .swiper-pagination-bullet-active {
            background: #ef4444;
            opacity: 1;
            width: 20px;
            border-radius: 3px;
        }

        /* Image skeleton loader */
        .product-gallery-img {
            background: #f9fafb;
        }

        .product-gallery-img[data-loaded="false"] {
            opacity: 0;
        }

        .product-gallery-img[data-loaded="true"] {
            opacity: 1;
            transition: opacity 0.3s ease;
        }

        /* Accordion */
        .accordion-header {
            cursor: pointer;
            user-select: none;
            border-radius: 16px 16px 0 0;
        }

        .accordion-header:hover {
            background: #fafafa;
        }

        .accordion-header .accordion-icon {
            transition: transform 0.25s ease;
        }

        .accordion-header[aria-expanded="true"] .accordion-icon {
            transform: rotate(180deg);
        }

        .accordion-body {
            overflow: hidden;
            max-height: 0;
            transition: max-height 0.3s ease;
        }

        .accordion-body.open {
            max-height: 2000px;
        }

        /* Accordion first child radius */
        .accordion-header:first-child {
            border-radius: 16px 16px 0 0;
        }

        /* Sticky mobile cart */
        @media (max-width: 1023px) {
            .mobile-sticky-cart {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 40;
                background: white;
                border-top: 1px solid #e5e7eb;
                padding: 10px 16px;
                box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.08);
            }

            body {
                padding-bottom: 72px;
            }
        }

        @media (min-width: 1024px) {
            .mobile-sticky-cart {
                display: none;
            }
        }

        /* Modal */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 60;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal-overlay.active .modal-sheet {
            transform: translateY(0);
        }

        .modal-sheet {
            background: white;
            border-radius: 16px 16px 0 0;
            width: 100%;
            max-width: 480px;
            max-height: 80vh;
            overflow-y: auto;
            transform: translateY(100%);
            transition: transform 0.3s ease;
            padding: 24px;
        }

        #buyOneClickModal .modal-sheet {
            overflow: visible;
            max-height: none;
        }

        @media (min-width: 640px) {
            .modal-sheet {
                border-radius: 16px;
                margin: auto;
                max-height: 70vh;
            }
        }

        /* Tabs */
        .tab-btn {
            position: relative;
        }

        .tab-btn::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: #ef4444;
            border-radius: 1px 1px 0 0;
            transform: scaleX(0);
            transition: transform 0.25s ease;
        }

        .tab-btn.text-red-500::after {
            transform: scaleX(1);
        }

        /* Similar slider card */
        .similar-card:hover {
            transform: translateY(-2px);
        }

        /* Trust badge */
        .trust-badge {
            transition: transform 0.2s ease;
        }

        .trust-badge:hover {
            transform: translateY(-1px);
        }

        .iti__selected-dial-code {
            color: #000;
        }

        .iti {
            width: 100%;
        }
    </style>
    <?php include_once __DIR__ . "/../../../components/seo-head.php"; ?>
</head>

<body class="bg-zinc-50">
    <a href="#main-content"
        class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:bg-red-500 focus:text-white focus:px-4 focus:py-2 focus:rounded-lg">
        Перейти к основному содержанию
    </a>

    <?php include_once './public/components/header-shared.php'; ?>

    <main id="main-content" class="max-w-7xl mx-auto px-4 pt-4 pb-12 lg:pt-6">

        <!-- Breadcrumb -->
        <nav class="flex items-center space-x-1.5 text-sm mb-6" aria-label="Breadcrumb" itemscope
            itemtype="https://schema.org/BreadcrumbList">
            <a href="/" class="inline-flex items-center text-zinc-500 hover:text-red-500 transition-colors"
                itemprop="item" itemscope itemtype="https://schema.org/Thing" itemid="<?= htmlspecialchars($absUrl('/')) ?>">
                <svg class="me-1.5 h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                    <path
                        d="m19.707 9.293-2-2-7-7a1 1 0 0 0-1.414 0l-7 7-2 2a1 1 0 0 0 1.414 1.414L2 10.414V18a2 2 0 0 0 2 2h3a1 1 0 0 0 1-1v-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4a1 1 0 0 0 1 1h3a2 2 0 0 0 2-2v-7.586l.293.293a1 1 0 0 0 1.414-1.414Z" />
                </svg>
                <span itemprop="name">Главная</span>
            </a>
            <meta itemprop="position" content="1">
            <svg class="h-4 w-4 text-zinc-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
            </svg>

            <a href="/market" class="text-zinc-500 hover:text-red-500 transition-colors" itemprop="item" itemscope
                itemtype="https://schema.org/Thing" itemid="<?= $site['baseUrl'] ?>/market">
                <span itemprop="name">Каталог</span>
            </a>
            <meta itemprop="position" content="2">
            <svg class="h-4 w-4 text-zinc-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
            </svg>

            <?php
            $parentTitle = $crumbParentTitle !== '' ? $crumbParentTitle : 'Каталог';
            $parentPath = $crumbParentPath !== '' ? $crumbParentPath : ('/market/katalog/' . $katalog);
            $subcategoryTitle = $crumbSubTitle;
            $subcategoryPath = $crumbSubPath;
            ?>
            <a href="<?= htmlspecialchars($parentPath) ?>"
                class="text-zinc-500 hover:text-red-500 transition-colors" itemprop="item" itemscope
                itemtype="https://schema.org/Thing"
                itemid="<?= htmlspecialchars($absUrl($parentPath)) ?>">
                <span itemprop="name"><?= htmlspecialchars($parentTitle) ?></span>
            </a>
            <meta itemprop="position" content="3">
            <svg class="h-4 w-4 text-zinc-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
            </svg>

            <?php if ($subcategoryTitle !== '' && $subcategoryPath !== ''): ?>
                    <a href="<?= htmlspecialchars($subcategoryPath) ?>"
                        class="text-zinc-500 hover:text-red-500 transition-colors" itemprop="item" itemscope
                        itemtype="https://schema.org/Thing"
                        itemid="<?= htmlspecialchars($absUrl($subcategoryPath)) ?>">
                        <span itemprop="name"><?= htmlspecialchars($subcategoryTitle) ?></span>
                    </a>
                    <meta itemprop="position" content="4">
                    <svg class="h-4 w-4 text-zinc-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                    </svg>
                    <span class="text-zinc-900 font-medium"
                        itemprop="name"><?= htmlspecialchars($productName) ?></span>
                    <meta itemprop="position" content="5">
            <?php else: ?>
                    <span class="text-zinc-900 font-medium"
                        itemprop="name"><?= htmlspecialchars($productName) ?></span>
                    <meta itemprop="position" content="4">
            <?php endif; ?>
        </nav>

        <!-- Two-Column Product Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8">

            <!-- Left Column: Gallery -->
            <div class="lg:col-span-5 lg:sticky lg:top-[120px] lg:self-start">
                <!-- Desktop -->
                <div class="hidden lg:block">
                    <div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden mb-3 shadow-sm">
                        <div class="flex items-center justify-center p-6" style="aspect-ratio: 1;">
                            <img id="main-image"
                                src="<?= htmlspecialchars($product['images'][0] ?? $site['baseUrl'] . '/public/assets/images/unknown/unknown.png') ?>"
                                alt="<?= htmlspecialchars($product['name'] ?? $product['title']) ?>"
                                title="<?= htmlspecialchars($product['name'] ?? $product['title']) ?>" width="800"
                                height="800" fetchpriority="high" decoding="async"
                                class="max-w-full max-h-full object-contain">
                        </div>
                    </div>
                    <?php if (count($product['images'] ?? []) > 1): ?>
                    <div class="flex gap-2 overflow-x-auto pb-1" id="thumbnail-list">
                        <?php foreach ($product['images'] as $index => $image): ?>
                                <button
                                    class="thumbnail-btn flex-shrink-0 w-16 h-16 sm:w-20 sm:h-20 rounded-xl overflow-hidden border-2 <?= $index === 0 ? 'active border-red-500' : 'border-zinc-200' ?> hover:border-red-300 transition-colors"
                                    data-src="<?= htmlspecialchars($image) ?>"
                                    data-alt="<?= htmlspecialchars($productName) . ($index > 0 ? ' - фото ' . ($index + 1) : '') ?>">
                                    <img src="<?= htmlspecialchars($image) ?>"
                                        alt="<?= htmlspecialchars($productName) ?>" width="80"
                                        height="80" class="w-full h-full object-cover" loading="lazy">
                                </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <p class="text-xs text-zinc-400 text-center mt-3">Наведите курсор на изображение для увеличения</p>
                </div>

                <!-- Mobile -->
                <div class="lg:hidden">
                    <div class="swiper product-gallery-mobile" style="border-radius: 12px; overflow: hidden;">
                        <div class="swiper-wrapper">
                            <?php foreach ($product['images'] as $index => $image): ?>
                                    <div class="swiper-slide">
                                        <div class="bg-white border border-zinc-200 overflow-hidden" style="aspect-ratio: 1;">
                                            <img src="<?= htmlspecialchars($image) ?>"
                                                alt="<?= htmlspecialchars($product['name'] ?? $product['title']) ?> <?= $index > 0 ? '- фото ' . ($index + 1) : '' ?>"
                                                width="800" height="800"
                                                class="w-full h-full object-contain product-gallery-img"
                                                loading="<?= $index < 2 ? 'eager' : 'lazy' ?>">
                                        </div>
                                    </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="swiper-pagination product-gallery-pagination"></div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Product Info -->
            <div class="lg:col-span-7 space-y-4">

                <!-- Title + Actions -->
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h1 class="text-2xl lg:text-3xl font-bold text-zinc-900 leading-tight">
                                <?= htmlspecialchars($productName) ?>
                            </h1>
                            <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-zinc-500">
                                <span>Артикул: <span class="font-medium text-zinc-700"><?= htmlspecialchars((string) ($product['id'] ?? $productID)) ?></span></span>
                                <?php if ($productCategory !== ''): ?>
                                    <span class="text-zinc-300">·</span>
                                    <a href="<?= htmlspecialchars($parentPath) ?>" class="hover:text-red-500 transition-colors"><?= htmlspecialchars($productCategory) ?></a>
                                <?php endif; ?>
                                <?php if ($productSubcategory !== ''): ?>
                                    <span class="text-zinc-300">·</span>
                                    <a href="<?= htmlspecialchars($subcategoryPath) ?>" class="hover:text-red-500 transition-colors"><?= htmlspecialchars($productSubcategory) ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" id="product-fav-btn"
                                class="w-9 h-9 rounded-xl border border-zinc-200 flex items-center justify-center hover:border-red-300 hover:bg-red-50 transition-colors"
                                data-pid="<?= htmlspecialchars($productID) ?>" title="В избранное">
                                <svg width="16" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                                </svg>
                            </button>
                            <button type="button" id="product-share-btn"
                                class="w-9 h-9 rounded-xl border border-zinc-200 flex items-center justify-center hover:border-zinc-300 hover:bg-zinc-50 transition-colors"
                                title="Поделиться">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="18" cy="5" r="3" />
                                    <circle cx="6" cy="12" r="3" />
                                    <circle cx="18" cy="19" r="3" />
                                    <line x1="8.59" y1="13.51" x2="15.42" y2="17.49" />
                                    <line x1="15.41" y1="6.51" x2="8.59" y2="10.49" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg font-medium <?= $inStock ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $inStock ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                            <?= $inStock ? 'В наличии на складе в Москве' : 'Под заказ' ?>
                        </span>
                        <?php if (($productSpecs['ГОСТ'] ?? '') !== ''): ?>
                            <span class="inline-flex items-center px-3 py-1 rounded-lg text-zinc-600 bg-zinc-50 border border-zinc-200">
                                <?= htmlspecialchars($productSpecs['ГОСТ']) ?>
                            </span>
                        <?php endif; ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-zinc-500 bg-zinc-50 border border-zinc-200">
                            Отгрузка 0–1 рабочий день
                        </span>
                    </div>
                </div>

                <!-- Price + Cart Card -->
                <div class="bg-white rounded-2xl border border-zinc-200 p-5 lg:p-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                        <div class="min-w-0">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Цена за 1 <?= htmlspecialchars($firstUnit) ?><?= $firstUnit !== '' ? '' : ' единицу' ?></div>
                            <div class="flex flex-wrap items-baseline gap-2 mt-1">
                                <span class="text-3xl lg:text-4xl font-bold text-zinc-900" id="current-price">
                                    <?= $firstPrice > 0 ? number_format($firstPrice, 0, '', ' ') : 'Цена по запросу' ?>
                                </span>
                                <span class="text-lg text-zinc-500"
                                    id="current-unit"><?= $firstPrice > 0 ? '₽ / ' . htmlspecialchars($firstUnit) : '' ?></span>
                            </div>
                            <div class="text-xs text-zinc-500 mt-1">С НДС 22% · доставка рассчитывается отдельно</div>
                            <div class="flex flex-wrap gap-2 mt-2 text-sm" id="alternative-prices">
                                <?php foreach ($productUnits as $unit => $price):
                                    if ($unit !== $firstUnit && is_numeric($price)): ?>
                                                <span
                                                    class="bg-zinc-50 px-3 py-1 rounded-lg border border-zinc-200 hover:border-red-200 hover:bg-red-50 transition-colors">
                                                    <strong class="text-red-500"><?= number_format((float) $price, 0, '', ' ') ?>
                                                        ₽</strong> / <?= htmlspecialchars($unit) ?>
                                                </span>
                                        <?php endif; endforeach; ?>
                            </div>
                        </div>
                        <div class="flex items-end gap-3 shrink-0">
                            <div>
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="text-xs font-medium text-zinc-500">Количество</span>
                                    <button type="button"
                                        class="qty-preset text-[10px] px-1.5 py-0.5 rounded text-zinc-400 hover:text-red-500 hover:bg-red-50 transition font-medium leading-none"
                                        data-qty="1">1</button>
                                    <button type="button"
                                        class="qty-preset text-[10px] px-1.5 py-0.5 rounded text-zinc-400 hover:text-red-500 hover:bg-red-50 transition font-medium leading-none"
                                        data-qty="5">5</button>
                                    <button type="button"
                                        class="qty-preset text-[10px] px-1.5 py-0.5 rounded text-zinc-400 hover:text-red-500 hover:bg-red-50 transition font-medium leading-none"
                                        data-qty="10">10</button>
                                    <button type="button"
                                        class="qty-preset text-[10px] px-1.5 py-0.5 rounded text-zinc-400 hover:text-red-500 hover:bg-red-50 transition font-medium leading-none"
                                        data-qty="20">20</button>
                                </div>
                                <div class="flex items-center border border-zinc-200 rounded-xl overflow-hidden">
                                    <button type="button"
                                        class="cart-qty-btn cart-qty-minus w-10 h-10 flex items-center justify-center text-zinc-500 hover:text-red-500 hover:bg-red-50 transition text-lg"
                                        data-product-id="<?= htmlspecialchars($productID) ?>"
                                        aria-label="Уменьшить количество">−</button>
                                    <input type="number" id="cart-qty-input" value="1" min="1" aria-label="Количество"
                                        inputmode="numeric"
                                        class="w-20 h-10 text-center border-x border-zinc-200 text-sm font-medium focus:outline-none"
                                        data-product-id="<?= htmlspecialchars($productID) ?>">
                                    <button type="button"
                                        class="cart-qty-btn cart-qty-plus w-10 h-10 flex items-center justify-center text-zinc-500 hover:text-red-500 hover:bg-red-50 transition text-lg"
                                        data-product-id="<?= htmlspecialchars($productID) ?>"
                                        aria-label="Увеличить количество">+</button>
                                </div>
                            </div>
                            <div>
                                <label for="cart-unit-select"
                                    class="block text-xs font-medium text-zinc-500 mb-1">Единица</label>
                                <select id="cart-unit-select"
                                    class="w-full h-10 px-3 border border-zinc-200 rounded-xl text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500 bg-white min-w-[110px]">
                                    <?php foreach ($productUnits as $unit => $price): ?>
                                            <option value="<?= htmlspecialchars($unit) ?>" data-price="<?= (float) $price ?>">
                                                <?= htmlspecialchars($unit) ?> —
                                                <?= number_format((float) $price, 0, '', ' ') ?>
                                                ₽
                                            </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-t border-zinc-100">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <button type="button" id="add-to-cart-btn" data-goal="add_to_cart"
                                class="w-full bg-red-500 text-white py-3 px-6 rounded-xl hover:bg-red-600 transition-all font-medium shadow-sm flex items-center justify-center gap-2">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="21" r="1" />
                                    <circle cx="20" cy="21" r="1" />
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                                </svg>
                                В заявку
                            </button>
                            <button type="button" id="buy-one-click-btn" data-goal="buy_one_click"
                                class="w-full border-2 border-red-500 text-red-500 py-3 px-6 rounded-xl hover:bg-red-50 transition-all font-medium flex items-center justify-center gap-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg>
                                Купить в 1 клик
                            </button>
                        </div>
                        <div id="cart-feedback" class="hidden text-sm font-medium mt-2"></div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-500">
                        <span class="inline-flex items-center gap-1.5"><i class="fas fa-file-invoice text-emerald-500"></i> Сертификат ГОСТ и паспорт партии</span>
                        <span class="inline-flex items-center gap-1.5"><i class="fas fa-receipt text-emerald-500"></i> Счёт и закрывающие документы</span>
                    </div>
                </div>

                <!-- Benefits -->
                <div class="grid grid-cols-2 gap-2 sm:gap-3">
                    <div class="bg-white border border-zinc-200 rounded-xl p-3">
                        <div class="text-xs font-semibold text-zinc-900">Сертификаты ГОСТ</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5 leading-snug">Сертификат качества и паспорт на партию</div>
                    </div>
                    <div class="bg-white border border-zinc-200 rounded-xl p-3">
                        <div class="text-xs font-semibold text-zinc-900">Резка в размер</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5 leading-snug">От 50 ₽/рез, по вашей разметке</div>
                    </div>
                    <div class="bg-white border border-zinc-200 rounded-xl p-3">
                        <div class="text-xs font-semibold text-zinc-900">Доставка и самовывоз</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5 leading-snug">Москва, МО и регионы России</div>
                    </div>
                    <div class="bg-white border border-zinc-200 rounded-xl p-3">
                        <div class="text-xs font-semibold text-zinc-900">Весовой контроль</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5 leading-snug">Тройная проверка перед отгрузкой</div>
                    </div>
                </div>

                <!-- Key Specs -->
                <?php if (!empty($productSpecs)): ?>
                        <div class="bg-white rounded-2xl border border-zinc-200 p-5">
                            <h2 class="text-xs font-semibold text-zinc-500 mb-3 uppercase tracking-wider">Характеристики</h2>
                            <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                                <?php $specCount = 0;
                                foreach ($productSpecs as $label => $value):
                                    if ($value === '') {
                                        continue;
                                    }
                                    if ($specCount >= 8) {
                                        break;
                                    }
                                    $specCount++; ?>
                                        <div class="flex justify-between py-2 border-b border-zinc-50">
                                            <span class="text-zinc-500"><?= htmlspecialchars($label) ?></span>
                                            <span
                                                class="font-medium text-zinc-900 text-right ml-2"><?= htmlspecialchars($value) ?></span>
                                        </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($productSpecs) > 8): ?>
                                    <button onclick="document.querySelector('[data-section=specs]').scrollIntoView({behavior:'smooth'})"
                                        class="mt-3 text-sm text-red-500 hover:text-red-600 font-medium">
                                        Все характеристики <i class="fas fa-arrow-right ml-1"></i>
                                    </button>
                            <?php endif; ?>
                        </div>
                <?php endif; ?>

                <!-- Short description -->
                <?php if (trim((string) ($product['description'] ?? '')) !== ''): ?>
                    <div class="bg-white rounded-2xl border border-zinc-200 p-5">
                        <h2 class="text-xs font-semibold text-zinc-500 mb-2 uppercase tracking-wider">Описание</h2>
                        <p class="text-sm text-zinc-600 leading-relaxed"><?= nl2br(htmlspecialchars((string) $product['description'])) ?></p>
                        <button type="button" onclick="document.querySelector('[data-tab=tab-desc]').click()"
                            class="mt-3 text-sm text-red-500 hover:text-red-600 font-medium">Подробнее о товаре</button>
                    </div>
                <?php endif; ?>

                <!-- Delivery + Contact -->
                <div class="bg-white border border-zinc-200 rounded-2xl p-5 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <div class="flex items-center gap-2 font-semibold text-zinc-900">
                                <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                Доставка по Москве и МО
                            </div>
                            <p class="text-zinc-600 mt-1.5">Отгрузка со склада — 0–1 рабочий день, доставка — до 3 дней. Стоимость рассчитывается по адресу и весу груза.</p>
                            <a href="/delivery" class="inline-block mt-1.5 text-red-500 hover:text-red-600 font-medium">Условия доставки</a>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 font-semibold text-zinc-900">
                                <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                                Самовывоз со склада
                            </div>
                            <p class="text-zinc-600 mt-1.5"><?= htmlspecialchars((string) ($site['address'] ?? 'г. Москва, пл. Семёновская, д. 7, к. 17, пом. 2/2')) ?></p>
                            <p class="text-zinc-500 mt-1"><?= htmlspecialchars((string) ($site['workingHours'] ?? 'Пн-Пт: 9:00-18:00, Сб: 9:00-15:00')) ?></p>
                        </div>
                    </div>

                    <div class="border-t border-zinc-100 pt-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="font-semibold text-zinc-900 text-sm">Нужна резка в размер?</div>
                                <div class="text-sm text-zinc-500">Резка от 50 ₽/рез. Укажите размеры или пришлите чертёж.</div>
                            </div>
                            <a href="/services#cutting" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-red-500 text-white font-semibold hover:bg-red-600 transition-colors shrink-0 text-sm">Заказать резку</a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <a href="tel:<?= '+' . ltrim(preg_replace('/[^0-9]/', '', $site['phone_clean'] ?? $site['phone'] ?? '+74959892420'), '0+') ?>"
                            class="flex items-center justify-center gap-2 border border-zinc-200 text-zinc-700 py-3 px-4 rounded-xl hover:bg-zinc-50 transition font-medium text-sm">
                            <i class="fas fa-phone-alt text-red-500"></i> Заказать по звонку
                        </a>
                        <button type="button"
                            onclick="event.preventDefault();document.getElementById('specOverlay').classList.add('show');document.getElementById('specModal').classList.add('show');"
                            class="flex items-center justify-center gap-2 border border-zinc-200 text-zinc-700 py-3 px-4 rounded-xl hover:bg-zinc-50 transition font-medium text-sm cursor-pointer">
                            <i class="fas fa-envelope text-red-500"></i> Загрузить спецификацию
                        </button>
                        <a href="https://t.me/kavstal_bot" target="_blank" rel="noopener"
                            class="flex items-center justify-center gap-2 bg-sky-500 text-white py-3 px-4 rounded-xl hover:bg-sky-600 transition font-medium text-sm">
                            <i class="fab fa-telegram-plane"></i> Telegram
                        </a>
                    </div>

                    <div class="rounded-xl bg-zinc-50 border border-zinc-100 p-4">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-emerald-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                            <div>
                                <div class="font-semibold text-zinc-900 text-sm">Проверено отделом металлопроката КАВ СТАЛЬ</div>
                                <p class="mt-1 text-sm text-zinc-600">Карточка составлена по данным поставщика: ГОСТ, марка, размер и единица измерения. Цену, наличие и сроки подтверждает менеджер при оформлении заявки.</p>
                                <p class="mt-2 text-xs text-zinc-500">ООО «КАВ Сталь» · ИНН 9719080724 · ОГРН 1257700303838 · <a href="/about" class="text-red-500 hover:underline">О компании</a> · <a href="/guarantees" class="text-red-500 hover:underline">Гарантии и документы</a></p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Below the Fold Sections -->
        <div class="mt-12 space-y-6">

            <!-- Tabs: Описание | Характеристики | Доставка и оплата -->
            <div class="bg-white rounded-2xl border border-zinc-200 overflow-hidden shadow-sm">
                <div class="border-b border-zinc-100">
                    <div class="flex overflow-x-auto" role="tablist">
                        <button
                            class="tab-btn px-6 lg:px-8 py-4 text-sm font-medium whitespace-nowrap transition-colors text-red-500"
                            data-tab="tab-desc" role="tab" aria-selected="true">Описание</button>
                        <button
                            class="tab-btn px-6 lg:px-8 py-4 text-sm font-medium whitespace-nowrap transition-colors text-zinc-500 hover:text-zinc-700"
                            data-tab="tab-specs" role="tab" aria-selected="false">Характеристики</button>
                        <button
                            class="tab-btn px-6 lg:px-8 py-4 text-sm font-medium whitespace-nowrap transition-colors text-zinc-500 hover:text-zinc-700"
                            data-tab="tab-delivery" role="tab" aria-selected="false">Доставка и оплата</button>
                        <button
                            class="tab-btn px-6 lg:px-8 py-4 text-sm font-medium whitespace-nowrap transition-colors text-zinc-500 hover:text-zinc-700"
                            data-tab="tab-guarantees" role="tab" aria-selected="false">Гарантии и документы</button>
                    </div>
                </div>

                <!-- Tab: Описание -->
                <div id="tab-desc" class="tab-content px-6 lg:px-8 py-6 lg:py-8" role="tabpanel">
                    <?php if (!empty($product['description'])): ?>
                            <div class="text-zinc-600 leading-relaxed text-sm lg:text-base max-w-3xl space-y-3">
                                <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                                <p>Поставка со склада в Москве: резка в размер, сертификат качества ГОСТ и паспорт на партию, доставка по Москве и Московской области, самовывоз. Точные цену, наличие и сроки подтверждает менеджер при оформлении заявки.</p>
                                <?php if (!empty($productSpecs)): ?>
                                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-sm text-zinc-600">
                                        <?php foreach ($productSpecs as $specLabel => $specValue): ?>
                                            <?php if ($specValue !== ''): ?>
                                                <li><span class="text-zinc-400"><?= htmlspecialchars($specLabel) ?>:</span> <span class="font-medium text-zinc-700"><?= htmlspecialchars($specValue) ?></span></li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <p class="text-xs text-zinc-500">Материал подготовлен отделом металлопроката КАВ СТАЛЬ. Источник характеристик — карточка поставщика и указанный ГОСТ.</p>
                            </div>
                    <?php else: ?>
                            <p class="text-sm text-zinc-400">Описание не указано</p>
                    <?php endif; ?>
                </div>

                <!-- Tab: Характеристики -->
                <div id="tab-specs" class="tab-content px-6 lg:px-8 py-6 lg:py-8 hidden" data-section="specs"
                    role="tabpanel">
                    <?php if (!empty($product['specs']) && is_array($product['specs'])): ?>
                            <?php
                            $allSpecs = [];
                            foreach ($product['specs'] as $key => $val) {
                                if (is_array($val) && isset($val['label'], $val['value'])) {
                                    $allSpecs[$val['label']] = $val['value'];
                                } elseif (is_string($val) && $val !== '') {
                                    $allSpecs[$key] = $val;
                                }
                            }
                            ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-1">
                                <?php foreach ($allSpecs as $label => $value): ?>
                                        <div class="flex justify-between py-3 border-b border-zinc-50">
                                            <span class="text-zinc-500 text-sm"><?= htmlspecialchars($label) ?></span>
                                            <span
                                                class="font-medium text-zinc-900 text-sm text-right ml-2">
                                                <?php if (mb_strtolower((string) $label) === 'гост' && $value !== ''): ?>
                                                    <a href="/tools#gost-search" class="text-red-500 hover:underline"><?= htmlspecialchars((string) $value) ?></a>
                                                <?php elseif ($value !== ''): ?>
                                                    <?= htmlspecialchars((string) $value) ?>
                                                <?php else: ?>
                                                    <span class="text-zinc-400">По документации завода; сертификат ГОСТ/ТУ по запросу</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                <?php endforeach; ?>
                            </div>
                    <?php else: ?>
                            <p class="text-sm text-zinc-400">Характеристики не указаны</p>
                    <?php endif; ?>
                </div>

                <!-- Tab: Доставка и оплата -->
                <div id="tab-delivery" class="tab-content px-6 lg:px-8 py-6 lg:py-8 hidden" role="tabpanel">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div class="border border-zinc-100 rounded-xl p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-medium text-zinc-900">Автотранспорт</h4>
                                    <span class="text-xs text-zinc-400 bg-zinc-50 px-2 py-0.5 rounded-full">1-3
                                        дня</span>
                                </div>
                                <p class="text-zinc-600 text-sm mb-3">Доставка по Москве и Московской области</p>
                                <ul class="text-sm text-zinc-500 space-y-1">
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Грузовики 5-20 тонн
                                    </li>
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Разгрузка на объекте
                                    </li>
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Страховка груза</li>
                                </ul>
                            </div>
                            <div class="border border-zinc-100 rounded-xl p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-medium text-zinc-900">Ж/д транспорт</h4>
                                    <span class="text-xs text-zinc-400 bg-zinc-50 px-2 py-0.5 rounded-full">3-7
                                        дней</span>
                                </div>
                                <p class="text-zinc-600 text-sm mb-3">Доставка в регионы России</p>
                                <ul class="text-sm text-zinc-500 space-y-1">
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Вагоны и контейнеры
                                    </li>
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>До ж/д станции</li>
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Трекинг груза</li>
                                </ul>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="border border-zinc-100 rounded-xl p-4">
                                <h4 class="font-medium text-zinc-900 mb-2">Безналичный расчет</h4>
                                <p class="text-zinc-600 text-sm mb-3">Для юридических лиц и ИП</p>
                                <ul class="text-sm text-zinc-500 space-y-1">
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Счет с НДС</li>
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Отсрочка платежа
                                    </li>
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Договор поставки
                                    </li>
                                </ul>
                            </div>
                            <div class="border border-zinc-100 rounded-xl p-4">
                                <h4 class="font-medium text-zinc-900 mb-2">Наличный расчет</h4>
                                <p class="text-zinc-600 text-sm mb-3">Для физических лиц</p>
                                <ul class="text-sm text-zinc-500 space-y-1">
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Оплата при получении
                                    </li>
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Кассовые чеки</li>
                                    <li class="flex items-center gap-2"><span
                                            class="w-1 h-1 bg-red-400 rounded-full shrink-0"></span>Расписка о получении
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="mt-6 bg-zinc-50 border border-zinc-100 rounded-xl p-4">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-info-circle text-zinc-400 mt-0.5"></i>
                            <div class="text-sm text-zinc-600 space-y-1">
                                <p>• Цена и срок поставки подтверждаются после оформления заявки</p>
                                <p>• Доставка рассчитывается индивидуально под характеристики груза</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab: Гарантии и документы -->
                <div id="tab-guarantees" class="tab-content px-6 lg:px-8 py-6 lg:py-8 hidden" role="tabpanel">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="font-semibold text-zinc-900 mb-3">Документы на поставку</h3>
                            <ul class="space-y-2 text-sm text-zinc-600">
                                <li class="flex items-start gap-2"><i class="fas fa-check text-emerald-500 mt-0.5"></i> Сертификат качества ГОСТ и паспорт на партию</li>
                                <li class="flex items-start gap-2"><i class="fas fa-check text-emerald-500 mt-0.5"></i> Счёт, спецификация и договор поставки</li>
                                <li class="flex items-start gap-2"><i class="fas fa-check text-emerald-500 mt-0.5"></i> Закрывающие документы по факту отгрузки</li>
                                <li class="flex items-start gap-2"><i class="fas fa-check text-emerald-500 mt-0.5"></i> Работа с юридическими и физическими лицами</li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="font-semibold text-zinc-900 mb-3">Контроль качества</h3>
                            <ul class="space-y-2 text-sm text-zinc-600">
                                <li class="flex items-start gap-2"><i class="fas fa-check text-emerald-500 mt-0.5"></i> Входной контроль и проверка заявленных параметров</li>
                                <li class="flex items-start gap-2"><i class="fas fa-check text-emerald-500 mt-0.5"></i> Тройной весовой контроль перед отгрузкой</li>
                                <li class="flex items-start gap-2"><i class="fas fa-check text-emerald-500 mt-0.5"></i> Фото и видео груза перед выездом — по запросу</li>
                                <li class="flex items-start gap-2"><i class="fas fa-check text-emerald-500 mt-0.5"></i> Возврат в течение 14 дней при сохранении товарного вида</li>
                            </ul>
                        </div>
                    </div>
                    <div class="mt-6 bg-zinc-50 border border-zinc-100 rounded-xl p-4 text-sm text-zinc-600">
                        <p>Гарантия распространяется на соответствие продукции заявленным характеристикам и ГОСТ. Подробные условия — на странице <a href="/guarantees" class="text-red-500 hover:underline">«Гарантии и документы»</a>.</p>
                    </div>
                </div>
            </div>
        <?php
        $originalProduct = $product; // FAQ и остальные блоки ниже должны видеть текущий товар, а не последний похожий
        $similarProducts = [];
        if (!empty($originalProduct['categories']['id'])) {
            $currentCatId = $originalProduct['categories']['id'];
            foreach ($allProducts as $p) {
                if (isset($p['categories']['id']) && $p['categories']['id'] === $currentCatId && $p['id'] !== $productID) {
                    $similarProducts[] = $p;
                }
            }
            $similarProducts = array_slice($similarProducts, 0, 6);
        }
        ?>
        <?php if (!empty($similarProducts)): ?>
                <div class="bg-white rounded-2xl border border-zinc-200 p-5 lg:p-6 shadow-sm mt-6">
                    <div class="flex items-center justify-between mb-5">
                        <h2 class="text-lg font-bold text-zinc-900">Похожие товары</h2>
                        <div class="flex items-center gap-2">
                            <button
                                class="similar-prev w-8 h-8 bg-white border border-zinc-200 rounded-full flex items-center justify-center hover:bg-zinc-50 hover:border-red-200 transition disabled:opacity-30">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="3" stroke-linecap="round">
                                    <polyline points="15 18 9 12 15 6" />
                                </svg>
                            </button>
                            <button
                                class="similar-next w-8 h-8 bg-white border border-zinc-200 rounded-full flex items-center justify-center hover:bg-zinc-50 hover:border-red-200 transition disabled:opacity-30">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="3" stroke-linecap="round">
                                    <polyline points="9 18 15 12 9 6" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="swiper similar-slider" style="padding-bottom: 28px;">
                        <div class="swiper-wrapper">
                            <?php foreach ($similarProducts as $item):
                                $product = $item;
                                $idx = $itemIdx = 0;
                                $cardOpts = ['filter' => false, 'qty' => false, 'swiper' => false, 'itemscope' => false];
                                ?>
                                    <div class="swiper-slide">
                                        <?php include __DIR__ . '/../../../components/product_card.php'; ?>
                                    </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="swiper-pagination similar-pagination" style="bottom: 0;"></div>
                    </div>
                </div>
        <?php endif; ?>
        <?php $product = $originalProduct; ?>

        <?php
        // Тематические статьи блога — реальные материалы КАВ СТАЛЬ, без выдуманных текстов.
        $relatedArticles = [];
        $articleHaystack = mb_strtolower($productCategory . ' ' . $productSubcategory . ' ' . $productName);
        $articleMap = [
            'уголок' => [
                ['ugolok-50kh50-75kh75-100kh100-ves-gde-primenyayut', 'Уголок 50×50, 75×75, 100×100 — вес и применение'],
                ['ugolok-dlya-karkasa-50-ili-75', 'Уголок для каркаса — 50 или 75']
            ],
            'арматур' => [
                ['armatura-vidy-gost-kak-vybrat', 'Арматура: виды, ГОСТ и как выбрать'],
                ['skolko-vesit-1m-armatury-12-14-16-tablitsa', 'Сколько весит 1 м арматуры 12, 14, 16']
            ],
            'труб' => [
                ['tablitsa-vesa-trub-kruglykh-i-profilnykh-skachat', 'Таблица веса труб — круглых и профильных'],
                ['chem-rezat-trubu-rovno-rezka-na-kav-stal-v-razmer', 'Чем резать трубу ровно — резка в размер']
            ],
            'лист' => [
                ['list-g-k-vs-kh-k-vs-otsinkovannyy-otlichiya-i-tseny', 'Лист г/к, х/к и оцинкованный — отличия'],
                ['ves-lista-formula-onlayn-kalkulyator', 'Вес листа: формула и онлайн-калькулятор']
            ],
            'швеллер' => [
                ['shveller-10p-12p-16p-razmery-gost-8240-tsena', 'Швеллер 10П, 12П, 16П — размеры, ГОСТ, цена']
            ],
            'балк' => [
                ['balka-dvutavrovaya-16-20-30-nesushchaya-sposobnost-ves', 'Балка двутавровая 16, 20, 30 — вес и нагрузка']
            ],
            'круг' => [
                ['krug-stalnoy-20-30-40-sortament-gost', 'Круг стальной 20, 30, 40 — сортамент, ГОСТ']
            ]
        ];
        foreach ($articleMap as $needle => $articles) {
            if (str_contains($articleHaystack, $needle)) {
                $relatedArticles = $articles;
                break;
            }
        }
        if (empty($relatedArticles)) {
            $relatedArticles = [
                ['gosty-na-metalloprokat-polnyy-spisok-s-rasshifrovkoy', 'ГОСТы на металлопрокат — полный список'],
                ['ves-metalloprokata-tablica', 'Вес металлопроката — таблица и калькулятор']
            ];
        }
        ?>
        <div class="bg-white rounded-2xl border border-zinc-200 p-5 lg:p-6 shadow-sm mt-6">
            <h2 class="text-lg font-bold text-zinc-900 mb-4">Полезные статьи</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($relatedArticles as [$articleSlug, $articleTitle]): ?>
                    <a href="/blog/<?= htmlspecialchars($articleSlug) ?>"
                        class="group flex items-start justify-between gap-3 rounded-xl border border-zinc-200 px-4 py-3 hover:border-red-200 hover:bg-red-50/40 transition-colors">
                        <span class="text-sm font-medium text-zinc-700 group-hover:text-red-600"><?= htmlspecialchars($articleTitle) ?></span>
                        <i class="fas fa-arrow-right text-xs text-zinc-300 group-hover:text-red-500 mt-1"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        </div>

        <!-- Weight per meter + meters per ton -->
        <section class="max-w-7xl mx-auto px-4 py-8" aria-labelledby="weight-title">
            <h2 id="weight-title" class="section-title mb-3">Вес 1 м и «сколько метров в тонне»</h2>
            <?php
            $wName = mb_strtolower((string) ($product['name'] ?? $product['title'] ?? ''));
            $wSizeRaw = (string) ($product['specs']['Размер'] ?? $product['specs']['диаметр'] ?? '');
            $weightRows = [];
            if (str_contains($wName, 'арматура') || str_contains($wName, 'круг') || str_contains($wName, 'катанка') || str_contains($wName, 'проволока')) {
                preg_match_all('/\d+(?:[.,]\d+)?/u', $wSizeRaw, $wm);
                $nums = array_map(fn($x) => (float) str_replace(',', '.', $x), $wm[0] ?? []);
                $nums = array_values(array_filter($nums, fn($x) => $x > 0));
                if (empty($nums)) {
                    if (preg_match('/(\d+(?:[.,]\d+)?)\s*мм/u', $wName, $nm)) $nums[] = (float) str_replace(',', '.', $nm[1]);
                }
                foreach (array_unique($nums) as $d) {
                    $kgM = 0.006165 * $d * $d;
                    $weightRows[] = [$d . ' мм', $kgM, $kgM > 0 ? 1000 / $kgM : null];
                }
            } elseif (str_contains($wName, 'квадрат')) {
                preg_match_all('/\d+(?:[.,]\d+)?/u', $wSizeRaw ?: $wName, $wm);
                $nums = array_map(fn($x) => (float) str_replace(',', '.', $x), $wm[0] ?? []);
                foreach (array_unique(array_filter($nums, fn($x) => $x > 0)) as $a) {
                    $kgM = 0.00785 * $a * $a;
                    $weightRows[] = [$a . '×' . $a . ' мм', $kgM, $kgM > 0 ? 1000 / $kgM : null];
                }
            }
            ?>
            <?php if ($weightRows): ?>
                <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white">
                    <table class="w-full text-sm">
                        <thead class="bg-zinc-50"><tr><th class="px-4 py-3 text-left">Размер</th><th class="px-4 py-3 text-right">Вес 1 м, кг</th><th class="px-4 py-3 text-right">Метров в тонне</th></tr></thead>
                        <tbody class="divide-y">
                            <?php foreach ($weightRows as $wr): ?>
                                <tr><td class="px-4 py-3"><?= htmlspecialchars((string) $wr[0]) ?></td><td class="px-4 py-3 text-right"><?= number_format($wr[1], 3, '.', ' ') ?></td><td class="px-4 py-3 text-right"><?= $wr[2] !== null ? number_format($wr[2], 1, '.', ' ') : '—' ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-sm text-zinc-600">Вес 1 м, площадь и «сколько метров в тонне» для этого сортамента зависят от размера и профиля. Воспользуйтесь <a href="/tools#weight-calculator" class="text-red-500 hover:underline">калькулятором веса</a> или полной <a href="/blog/ves-metalloprokata-tablica" class="text-red-500 hover:underline">таблицей веса</a>; точную цифру подтвердит менеджер.</p>
            <?php endif; ?>
        </section>

        <!-- FAQ: типовые вопросы по металлопрокату -->
        <section class="max-w-7xl mx-auto px-4 py-10" aria-labelledby="faq-title">
            <h2 id="faq-title" class="section-title mb-6">Частые вопросы</h2>
            <div class="space-y-4" itemscope itemtype="https://schema.org/FAQPage">
                <?php
                $faqPrice = null;
                $faqUnit = '';
                foreach (($product['units'] ?? []) as $u => $p) {
                    if (is_numeric($p) && (float) $p > 0 && ($faqPrice === null || (float) $p < $faqPrice)) {
                        $faqPrice = (float) $p;
                        $faqUnit = (string) $u;
                    }
                }
                $faqPriceText = $faqPrice !== null
                    ? 'от ' . number_format($faqPrice, 0, '', ' ') . ' ₽' . ($faqUnit !== '' ? ' за ' . $faqUnit : '')
                    : 'по запросу';
                $faqItems = [
                    'Сколько стоит ' . ($product['name'] ?? 'данная продукция') . '?' =>
                        'Цена — ' . $faqPriceText . '. Итоговая стоимость зависит от объёма, марки и резки в размер — менеджер рассчитает её по вашему списку.',
                    'Есть ли ' . ($product['name'] ?? 'товар') . ' в наличии?' =>
                        ($product['in_stock'] ?? false)
                        ? 'Позиция есть на складе в Москве. Отгрузка возможна в день заказа или на следующий рабочий день, самовывоз — со склада.'
                        : 'Позиция поставляется под заказ. Срок отгрузки уточняйте у менеджера — в среднем от 1 до 3 рабочих дней.',
                    'Какой ГОСТ и ТУ указаны для позиции «' . ($product['name'] ?? 'данная продукция') . '»?' =>
                        'Продукция реализуется в соответствии с действующими ГОСТ и ТУ. Конкретный стандарт указан в карточке товара (характеристика «ГОСТ») или уточняется у менеджера при заказе.',
                    'Осуществляете ли вы резку металлопроката в размер?' =>
                        'Да, КАВ СТАЛЬ выполняет резку металлопроката в размер по требованию заказчика. Детали и стоимость согласовываются с менеджером.',
                    'Какие условия доставки металлопроката по Москве и МО?' =>
                        'Доставка осуществляется по Москве и Московской области. Срок отгрузки — от 0 до 1 рабочего дня, срок транспортировки — до 3 дней. Подробности на странице доставки.',
                    'Какая форма оплаты доступна при заказе?' =>
                        'Оплата производится по безналичному расчёту для юридических и физических лиц. Возможна оплата по счёту с НДС. Детали уточняйте у менеджера.',
                    'Выдаёте ли сертификаты и закрывающие документы?' =>
                        'Да. На партию предоставляем сертификат качества ГОСТ и паспорт, оформляем счёт, спецификацию, договор поставки и закрывающие документы по факту отгрузки.',
                    'Можно ли забрать металлопрокат со склада самостоятельно?' =>
                        'Да, самовывоз доступен со склада по адресу: г. Москва, пл. Семёновская, д. 7, к. 17, пом. 2/2. График: Пн–Пт 9:00–18:00, Сб 9:00–15:00.',
                    'Есть ли гарантия на металлопрокат?' =>
                        'На всю продукцию предоставляется гарантия соответствия заявленным характеристикам и ГОСТ. Условия возврата — в течение 14 дней при сохранении товарного вида.'
                ];
                foreach ($faqItems as $q => $a):
                    ?>
                        <div class="border border-zinc-200 rounded-lg p-4" itemscope itemprop="mainEntity"
                            itemtype="https://schema.org/Question">
                            <h3 class="font-semibold text-zinc-900" itemprop="name"><?= htmlspecialchars($q) ?></h3>
                            <div itemprop="acceptedAnswer" itemscope itemtype="https://schema.org/Answer">
                                <p class="mt-2 text-zinc-600" itemprop="text"><?= htmlspecialchars($a) ?></p>
                            </div>
                        </div>
                <?php endforeach; ?>
            </div>
        </section>

        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "FAQPage",
            "mainEntity": <?php
                $faqJson = [];
                foreach ($faqItems as $q => $a) {
                    $faqJson[] = [
                        '@type' => 'Question',
                        'name' => $q,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]
                    ];
                }
                echo json_encode($faqJson, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            ?>
        }
        </script>
    </main>

    <?php include_once './public/components/footer.php'; ?>

    <!-- Image Lightbox -->
    <div class="fixed inset-0 bg-black/90 z-50 hidden items-center justify-center p-4" id="imageLightbox" role="dialog"
        aria-modal="true">
        <button
            class="absolute top-4 right-4 w-10 h-10 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center transition text-white"
            id="closeLightbox" aria-label="Закрыть">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
        <button
            class="absolute left-4 top-1/2 -translate-y-1/2 w-10 h-10 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center transition text-white"
            id="lbPrev" aria-label="Предыдущее">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round">
                <polyline points="15 18 9 12 15 6" />
            </svg>
        </button>
        <button
            class="absolute right-4 top-1/2 -translate-y-1/2 w-10 h-10 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center transition text-white"
            id="lbNext" aria-label="Следующее">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round">
                <polyline points="9 18 15 12 9 6" />
            </svg>
        </button>
        <img id="lbImage" src="" alt="" class="max-w-full max-h-[85vh] object-contain rounded-lg select-none">
        <div class="absolute bottom-4 left-1/2 -translate-x-1/2 text-white/70 text-sm" id="lbCounter"></div>
    </div>

    <!-- Buy in 1 Click Modal -->
    <div class="modal-overlay" id="buyOneClickModal">
        <div class="modal-sheet">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-zinc-900">Купить в 1 клик</h3>
                <button id="closeBuyModal"
                    class="w-8 h-8 rounded-full bg-zinc-100 flex items-center justify-center hover:bg-zinc-200 transition"
                    aria-label="Закрыть">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>
            <div class="flex items-center gap-3 mb-5 p-3 bg-zinc-50 rounded-xl">
                <img src="<?= htmlspecialchars($product['images'][0] ?? $site['baseUrl'] . '/public/assets/images/unknown/unknown.png') ?>"
                    alt="" width="56" height="56"
                    class="w-14 h-14 rounded-xl object-contain bg-white border border-zinc-100">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-zinc-900 truncate">
                        <?= htmlspecialchars($product['name'] ?? $product['title']) ?>
                    </p>
                    <?php if ($firstPrice > 0): ?>
                            <p class="text-sm font-bold text-red-500 mt-0.5"><?= number_format($firstPrice, 0, '', ' ') ?> ₽ /
                                <?= htmlspecialchars($firstUnit) ?>
                            </p>
                    <?php endif; ?>
                </div>
            </div>
            <form id="buyOneClickForm" class="ajax-form space-y-4" method="POST" action="/send/email"
                data-goal="buy_one_click_form">
                <input type="hidden" name="product_id" value="<?= htmlspecialchars($productID) ?>">
                <input type="hidden" name="redirect_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                <div>
                    <label class="block text-sm font-medium text-zinc-700 mb-1">Ваше имя *</label>
                    <input type="text" name="name" required
                        class="w-full px-4 py-2.5 border border-zinc-200 rounded-xl focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm"
                        placeholder="Иван Иванов">
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-700 mb-1">Телефон *</label>
                    <input type="tel" name="phone" data-type-phone required
                        class="w-full px-4 py-2.5 border border-zinc-200 rounded-xl focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm"
                        placeholder="(___) ___-__-__">
                </div>
                <div class="hidden"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                <button type="submit"
                    class="w-full bg-red-500 text-white py-3 rounded-xl hover:bg-red-500 transition font-medium text-sm">
                    Оставить запрос
                </button>
                <p class="text-xs text-zinc-400 text-center">Мы перезвоним в течение 15 минут</p>
            </form>
        </div>
    </div>

    <!-- Sticky Mobile Cart Bar -->
    <div class="mobile-sticky-cart lg:hidden" id="mobileStickyCart">
        <div class="flex items-center gap-2">
            <div class="flex-1 min-w-0">
                <p class="text-[11px] text-zinc-400 truncate leading-tight">
                    <?= htmlspecialchars($product['name'] ?? $product['title']) ?>
                </p>
                <p class="text-lg font-bold text-zinc-900 leading-tight">
                    <?php if ($firstPrice > 0): ?>
                            <?= number_format($firstPrice, 0, '', ' ') ?> <span
                                class="text-xs font-normal text-zinc-500">₽/<?= htmlspecialchars($firstUnit) ?></span>
                    <?php else: ?>
                            Цена по запросу
                    <?php endif; ?>
                </p>
            </div>
            <div class="flex items-center border border-zinc-200 rounded-xl overflow-hidden shrink-0">
                <button type="button"
                    class="cart-qty-btn cart-qty-minus w-8 h-9 flex items-center justify-center text-zinc-500 hover:text-red-500 hover:bg-red-50 transition text-sm font-medium"
                    data-product-id="<?= htmlspecialchars($productID) ?>">−</button>
                <input type="number" id="mobile-qty-input" value="1" min="1" aria-label="Количество"
                    class="w-9 h-9 text-center border-x border-zinc-200 text-xs font-medium focus:outline-none"
                    data-product-id="<?= htmlspecialchars($productID) ?>">
                <button type="button"
                    class="cart-qty-btn cart-qty-plus w-8 h-9 flex items-center justify-center text-zinc-500 hover:text-red-500 hover:bg-red-50 transition text-sm font-medium"
                    data-product-id="<?= htmlspecialchars($productID) ?>">+</button>
            </div>
            <button type="button" id="mobile-add-to-cart-btn"
                class="shrink-0 bg-red-500 text-white py-2.5 px-4 rounded-xl hover:bg-red-500 transition font-medium text-xs flex items-center gap-1.5">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1" />
                    <circle cx="20" cy="21" r="1" />
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                </svg>
                В заявку
            </button>
        </div>
    </div>

    <!-- Swiper Slider JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script>
    <script src="<?= \Setting\route\function\Functions::assetVer('/public/assets/scripts/main/header.min.js') ?>" defer></script>
    <script src="<?= \Setting\route\function\Functions::assetVer('/public/assets/scripts/components/toggleWindow.min.js') ?>" defer></script>
    <script src="<?= \Setting\route\function\Functions::assetVer('/public/assets/scripts/components/share.min.js') ?>" defer></script>
    <script src="<?= \Setting\route\function\Functions::assetVer('/public/assets/scripts/components/swiper.min.js') ?>" defer></script>

    <script>
        window.__productPrices = <?= json_encode($product['units']) ?>;
        window.__productImages = <?= json_encode($product['images']) ?>;
        window.dataLayer = window.dataLayer || [];
        dataLayer.push({ ecommerce: null });
        dataLayer.push({
            event: 'view_item',
            ecommerce: {
                currency: 'RUB',
                value: <?= json_encode((float) ($product['units'][array_key_first($product['units'])] ?? 0)) ?>,
                items: [{
                    item_id: <?= json_encode($product['id'] ?? '') ?>,
                    item_name: <?= json_encode($product['name'] ?? $product['title'] ?? '') ?>,
                    price: <?= json_encode((float) ($product['units'][array_key_first($product['units'])] ?? 0)) ?>
                }]
            }
        });
    </script>
    <script defer src="<?= \Setting\route\function\Functions::assetVer('/public/assets/scripts/main/product.min.js') ?>"></script>

    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@27.1.3/dist/js/intlTelInputWithUtils.min.js"
        defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll("[data-type-phone]").forEach(function (input) {
                window.intlTelInput(input, {
                    initialCountry: "ru",
                    separateDialCode: true,
                });
            });
            document.querySelectorAll('input[data-type-phone]').forEach(function (input) {
                input.addEventListener('input', function (e) {
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.startsWith('7') || value.startsWith('8')) {
                        value = value.substring(1);
                    }
                    value = value.substring(0, 10);
                    if (value.length > 0) {
                        let formatted = '';
                        if (value.length >= 1) formatted += '(' + value.substring(0, 3);
                        if (value.length >= 4) formatted += ') ' + value.substring(3, 6);
                        if (value.length >= 7) formatted += '-' + value.substring(6, 8);
                        if (value.length >= 9) formatted += '-' + value.substring(8, 10);
                        e.target.value = formatted;
                    } else {
                        e.target.value = '';
                    }
                    e.target.setCustomValidity('');
                });
                input.addEventListener('blur', function () {
                    const digits = this.value.replace(/\D/g, '');
                    if (digits.length !== 10) {
                        this.setCustomValidity('Введите полный номер телефона');
                    } else {
                        this.setCustomValidity('');
                    }
                });
            });
            // e-commerce: add_to_cart
            document.querySelectorAll('#add-to-cart-btn, #mobile-add-to-cart-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var qty = parseInt(document.getElementById('cart-qty-input')?.value || document.getElementById('mobile-qty-input')?.value || 1);
                    var price = <?= json_encode((float) ($product['units'][array_key_first($product['units'])] ?? 0)) ?>;
                    dataLayer.push({ ecommerce: null });
                    dataLayer.push({
                        event: 'add_to_cart',
                        ecommerce: {
                            currency: 'RUB',
                            value: price * qty,
                            items: [{
                                item_id: <?= json_encode($product['id'] ?? '') ?>,
                                item_name: <?= json_encode($product['name'] ?? $product['title'] ?? '') ?>,
                                price: price,
                                quantity: qty
                            }]
                        }
                    });
                });
            });
        });
    </script>

    <?php /* HTML-кэш отключён — ничего не пишем на диск */ ?>
</body>

</html>