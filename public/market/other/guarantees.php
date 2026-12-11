<?php $site = Setting\route\function\Functions::site(); ?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Гарантии | КАВ СТАЛЬ - Качество металлопроката</title>
    <meta name="description"
        content="Гарантии качества металлопроката от КАВ СТАЛЬ. Сертификаты ГОСТ, соответствие заявленным характеристикам. Честные цены и прозрачные условия.">

    <meta property="og:title" content="Гарантии | КАВ СТАЛЬ">
    <meta property="og:description" content="Гарантии качества металлопроката">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo $site['baseUrl']; ?>/guarantees">
    <meta property="og:image" content="<?php echo $site['baseUrl']; ?>/public/assets/images/bgpage/main.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="КАВ СТАЛЬ">
    <meta property="og:locale" content="ru_RU">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Гарантии | КАВ СТАЛЬ">
    <meta name="twitter:description" content="Гарантии качества металлопроката">
    <meta name="twitter:image" content="<?php echo $site['baseUrl']; ?>/public/assets/images/bgpage/main.jpg">

    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="canonical" href="<?php echo $site['baseUrl']; ?>/guarantees">

    <link rel="icon" type="image/png"
        href="<?php echo $site['baseUrl']; ?>/public/assets/images/icons/favicon/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml"
        href="<?php echo $site['baseUrl']; ?>/public/assets/images/icons/favicon/favicon.svg" />

    <!-- Resource Hints -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin="anonymous">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin="anonymous">
    <link rel="preconnect" href="<?php echo $site['baseUrl']; ?>" crossorigin="anonymous">

    <!-- OpenSearch -->
    <link rel="search" type="application/opensearchdescription+xml" title="КАВ СТАЛЬ"
        href="<?php echo $site['baseUrl']; ?>/opensearch.xml" />

    <link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/tailwind.min.css') ?>">
    <link rel="preload" href="/public/assets/vendor/fontawesome/css/all.min.css" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="/public/assets/vendor/fontawesome/css/all.min.css">
    </noscript>

    <!-- Schema.org Organization with Warranty -->
    <?php
    $org = \Setting\route\function\Functions::orgProfile();
    $guaranteeLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => $site['baseUrl'] . '#organization',
        'name' => $org['name'],
        'legalName' => $org['legalName'],
        'url' => $site['baseUrl'] . '/guarantees',
        'logo' => $org['logo'],
        'description' => 'Гарантии качества металлопроката от КАВ СТАЛЬ. Сертификаты ГОСТ, соответствие заявленным характеристикам.',
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'Гарантии и условия',
            'itemListElement' => [
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Сертификаты ГОСТ',
                        'description' => 'На всю продукцию предоставляем сертификаты качества и паспорта',
                    ],
                ],
                [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Service',
                        'name' => 'Фиксация цен',
                        'description' => 'Цены фиксируются на момент заказа, не меняем после отгрузки',
                    ],
                ],
            ],
        ],
        'telephone' => $org['telephone'],
        'email' => $org['email'],
        'address' => $org['address'],
        'sameAs' => $org['sameAs'],
    ];
    ?>
    <script type="application/ld+json"><?= json_encode($guaranteeLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php include_once __DIR__ . "/../../components/seo-head.php"; ?>
</head>

<body class="bg-gray-50">

    <?php include_once __DIR__ . '/../../components/header-shared.php'; ?>

    <!-- Breadcrumb -->
    <div class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 py-3">
            <nav class="flex items-center space-x-2 text-sm" itemscope itemtype="https://schema.org/BreadcrumbList">
                <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <a href="/" class="text-gray-600 hover:text-red-500" itemprop="item" itemscope
                        itemtype="https://schema.org/Thing" itemid="<?php echo $site['baseUrl']; ?>/"><i
                            class="fas fa-home"></i>
                        <span itemprop="name">Главная</span></a>
                    <meta itemprop="position" content="1">
                </span>
                <i class="fas fa-chevron-right text-gray-400 text-xs"></i>
                <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <span itemprop="name" class="text-gray-900 font-medium">Гарантии</span>
                    <meta itemprop="position" content="2">
                </span>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4 text-center">Наши гарантии</h1>
        <p class="text-xl text-gray-600 text-center mb-12 max-w-3xl mx-auto">
            Мы дорожим репутацией и гарантируем качество продукции, соответствие ГОСТ и честные условия работы
        </p>

        <!-- Main Guarantees -->
        <div class="flex flex-wrap justify-center gap-6 mb-16">
            <div class="bg-white rounded-xl shadow-md p-6 text-center hover:shadow-lg transition">
                <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-certificate text-red-500 text-3xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Сертификаты ГОСТ</h3>
                <p class="text-gray-600 text-sm">На всю продукцию предоставляем сертификаты качества и паспорта</p>
            </div>
            <div class="bg-white rounded-xl shadow-md p-6 text-center hover:shadow-lg transition">
                <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-handshake text-red-500 text-3xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Фиксация цен</h3>
                <p class="text-gray-600 text-sm">Цены фиксируются на момент заказа, не меняем после отгрузки</p>
            </div>
        </div>

        <!-- Quality Control -->
        <div class="bg-white rounded-2xl shadow-md overflow-hidden mb-16">
            <div class="p-8">
                <h2 class="section-title mb-8 text-center">Контроль качества</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                            <span class="text-2xl font-bold text-green-600">1</span>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-3">Входной контроль</h3>
                        <p class="text-gray-600">Каждая партия металлопроката проходит визуальный осмотр, контрольное
                            взвешивание и замер толщины. Проверяем продукцию на соответствие заявленным характеристикам
                            и отсутствие видимых дефектов.</p>
                    </div>
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                            <span class="text-2xl font-bold text-green-600">2</span>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-3">Правильное хранение</h3>
                        <p class="text-gray-600">Более 80% металлопроката хранится в крытых отапливаемых помещениях,
                            что позволяет снизить риск образования коррозии и повреждения продукции при хранении.</p>
                    </div>
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                            <span class="text-2xl font-bold text-green-600">3</span>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-3">Тройной весовой контроль при отгрузке</h3>
                        <p class="text-gray-600">При въезде автомобиль взвешивается на автомобильных весах, затем
                            отдельно контролируется вес отгружаемого металлопроката. Перед выездом автомобиль проходит
                            повторное взвешивание и финальный контроль отгрузки. Это позволяет исключить ошибки по весу,
                            комплектности и качеству продукции.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Documents -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-16">
            <div class="bg-white rounded-xl shadow-md p-8">
                <h3 class="text-2xl font-bold text-gray-900 mb-6">
                    <i class="fas fa-file-alt text-red-500 mr-3"></i>Документы на продукцию
                </h3>
                <ul class="space-y-4">
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i>
                        <div>
                            <span class="font-medium text-gray-900">Сертификат качества ГОСТ/ТУ</span>
                            <p class="text-sm text-gray-500">Подтверждает соответствие продукции государственным
                                стандартам</p>
                        </div>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i>
                        <div>
                            <span class="font-medium text-gray-900">Паспорт на продукцию</span>
                            <p class="text-sm text-gray-500">Содержит технические характеристики изделия, из чего было
                                произведено</p>
                        </div>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i>
                        <div>
                            <span class="font-medium text-gray-900">Закрывающие документы</span>
                            <p class="text-sm text-gray-500">УПД/ТТН, чек</p>
                        </div>
                    </li>
                </ul>
            </div>
            <div class="bg-gradient-to-br from-red-500 to-red-500 rounded-xl p-8 text-white">
                <h3 class="text-2xl font-bold mb-6">
                    <i class="fas fa-shield-alt mr-3"></i>Гарантийные обязательства
                </h3>
                <ul class="space-y-4">
                    <li class="flex items-start">
                        <i class="fas fa-check text-red-200 mt-1 mr-3"></i>
                        <span>Гарантируем соответствие металла заявленным характеристикам и ГОСТ/ТУ</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-red-200 mt-1 mr-3"></i>
                        <span>Соответствие заявленного веса фактическому — ±5% допустимое отклонение</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-red-200 mt-1 mr-3"></i>
                        <span>Пришлем фото и видео металла перед выездом со склада для подтверждения качества</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- CTA -->
        <div class="text-center bg-gradient-to-r from-red-500 to-red-500 rounded-2xl p-8 md:p-12 text-white">
            <h2 class="section-title mb-4" style="color:#fff;">Остались вопросы?</h2>
            <p class="text-lg mb-8 opacity-90">Наши специалисты ответят на все вопросы о качестве продукции и гарантиях
            </p>
            <div class="flex flex-col sm:flex-row justify-center gap-4">
                <a href="tel:+74959892420"
                    class="bg-white text-red-500 px-8 py-3 rounded-lg font-bold hover:bg-gray-100 transition">
                    <i class="fas fa-phone mr-2"></i>+7 (495) 989-24-20
                </a>
                <a href="mailto:<?= $site['email'] ?>"
                    class="bg-red-500 text-white border-2 border-white px-8 py-3 rounded-lg font-bold hover:bg-red-500 transition">
                    <i class="fas fa-envelope mr-2"></i>Написать нам
                </a>
            </div>
        </div>
    </main>

    <?php include_once './public/components/footer.php'; ?>
    <script defer src="<?= \Setting\route\function\Functions::assetVer('/public/assets/scripts/components/cart-favorites.min.js') ?>"></script>
</body>

</html>