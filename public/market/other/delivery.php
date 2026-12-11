<?php $site = Setting\route\function\Functions::site(); ?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Доставка и оплата | КАВ СТАЛЬ - Условия доставки металлопроката</title>
    <meta name="description"
        content="Доставка металлопроката по Москве и Московской области. Организуем доставку подходящим транспортом, стоимость рассчитывается индивидуально. Безналичный расчёт с НДС.">

    <meta property="og:title" content="Доставка и оплата | КАВ СТАЛЬ">
    <meta property="og:description" content="Условия доставки и способы оплаты металлопроката">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo $site['baseUrl']; ?>/delivery">
    <meta property="og:image" content="<?php echo $site['baseUrl']; ?>/public/assets/images/bgpage/main.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="КАВ СТАЛЬ">
    <meta property="og:locale" content="ru_RU">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Доставка и оплата | КАВ СТАЛЬ">
    <meta name="twitter:description" content="Условия доставки и способы оплаты металлопроката">
    <meta name="twitter:image" content="<?php echo $site['baseUrl']; ?>/public/assets/images/bgpage/main.jpg">

    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="canonical" href="<?php echo $site['baseUrl']; ?>/delivery">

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

    <!-- Schema.org Delivery Charges -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Offer",
        "name": "Доставка металлопроката",
        "description": "Доставка металлопроката по Москве и Московской области.",
        "url": "<?php echo $site['baseUrl']; ?>/delivery",
        "provider": {
            "@type": "Organization",
            "name": "КАВ СТАЛЬ",
            "telephone": "+7 (495) 989-24-20"
        },
        "areaServed": {
            "@type": "City",
            "name": "Москва и Московская область"
        },
        "eligibleRegion": {
            "@type": "Country",
            "name": "RU"
        },
        "priceSpecification": [
            {
                "@type": "PriceSpecification",
                "name": "Газель (до 1.5т) — Москва (МКАД)",
                "price": "1500",
                "priceCurrency": "RUB"
            },
            {
                "@type": "PriceSpecification",
                "name": "Бортовой (до 5т) — Москва (МКАД)",
                "price": "3500",
                "priceCurrency": "RUB"
            },
            {
                "@type": "PriceSpecification",
                "name": "Манипулятор (до 10т) — Москва (МКАД)",
                "price": "8000",
                "priceCurrency": "RUB"
            }
        ],
        "availableChannel": {
            "@type": "ServiceChannel",
            "serviceType": "Доставка металлопроката"
        }
    }
    </script>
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
                    <span itemprop="name" class="text-gray-900 font-medium">Доставка и оплата</span>
                    <meta itemprop="position" content="2">
                </span>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-12 text-center">Доставка и оплата</h1>
        <!-- Delivery Section -->
        <div class="mb-16">
            <h2 class="section-title mb-8 text-center">Условия доставки</h2>

            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-red-600 to-red-500 p-8 mb-12 text-center text-white shadow-xl">
                <div class="absolute top-4 left-4 w-24 h-24 rounded-full bg-white opacity-10 blur-3xl animate-pulse">
                </div>
                <div class="absolute bottom-4 right-4 w-32 h-32 rounded-full bg-white opacity-10 blur-3xl"></div>
                <div class="absolute top-1/2 left-1/3 w-24 h-24 rounded-full bg-red-400 opacity-5 blur-3xl animate-pulse"
                    style="animation-delay:1s;"></div>
                <div class="relative z-10">
                    <span
                        class="inline-flex items-center gap-2 bg-white/10 border border-white text-white text-xs font-semibold uppercase tracking-wider px-4 py-1 rounded-full mb-4">
                        <i class="fas fa-truck-fast text-red-200"></i> Отгрузка по всей России
                    </span>
                    <h3 class="text-3xl font-extrabold text-white mb-3">Доставка металлопроката в 100+ городов</h3>
                    <p class="text-red-200 mb-8 max-w-xl mx-auto text-lg">От Калининграда до Владивостока — отгружаем в
                        любой город России. Сроки и стоимость рассчитываем индивидуально.</p>
                    <a href="/delivery-map"
                        class="group inline-flex items-center justify-center gap-3 bg-white text-red-600 px-8 py-4 rounded-xl font-extrabold text-lg shadow-2xl transition-all duration-300 ease-out hover:bg-red-50"
                        style="min-width: 280px;">
                        <i class="fas fa-map-marked-alt text-xl"></i>
                        <span>Карта отгрузок по всей России</span>
                        <i class="fas fa-arrow-right transition-transform duration-300 group-hover:scale-110"></i>
                    </a>
                    <p class="text-red-200 mt-4 text-sm">100+ городов · 9 федеральных округов · от Калининграда до
                        Владивостока</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
                <div class="bg-white rounded-xl shadow-md p-6 text-center">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-truck text-red-500 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Срочная доставка</h3>
                    <p class="text-gray-600">При заказе в первой половине дня возможна доставка в день заказа — сроки
                        уточняет менеджер</p>
                </div>
                <div class="bg-white rounded-xl shadow-md p-6 text-center">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-map-marked-alt text-red-500 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">По всей Московской области</h3>
                    <p class="text-gray-600">Доставляем металлопрокат по Москве и Московской области — сроки
                        рассчитываются индивидуально</p>
                </div>
                <div class="bg-white rounded-xl shadow-md p-6 text-center">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-weight-hanging text-red-500 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Любой объем</h3>
                    <p class="text-gray-600">От небольших партий до крупных — транспорт подбирается под объём заказа</p>
                </div>
            </div>

            <!-- Transport info -->
            <div class="bg-white rounded-2xl shadow-md overflow-hidden mb-12">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="section-title">Организация доставки</h3>
                </div>
                <div class="p-6">
                    <p class="text-gray-600 mb-4">Тип транспорта подбирается под характеристики груза: вес, длину,
                        габариты, способ погрузки и разгрузки, маршрут и пропускной режим объекта. Для поставки могут
                        использоваться малотоннажные автомобили, бортовые машины, длинномеры, манипуляторы и другой
                        специализированный транспорт.</p>
                    <p class="text-gray-600">Стоимость и срок доставки рассчитываются индивидуально после подтверждения
                        наличия товара, адреса отгрузки и адреса получателя. Если заказ комплектуется с нескольких
                        складов, менеджер заранее согласует схему поставки.</p>
                </div>
            </div>

            <!-- Delivery Prices -->
            <div class="bg-gradient-to-r from-gray-50 to-gray-100 rounded-2xl p-8">
                <h3 class="section-title mb-6">Стоимость доставки</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b-2 border-red-200">
                                <th class="text-left py-3 px-4 font-bold text-gray-900">Зона</th>
                                <th class="text-left py-3 px-4 font-bold text-gray-900">Газель (до 1.5т)</th>
                                <th class="text-left py-3 px-4 font-bold text-gray-900">ГАЗ (до 3т)</th>
                                <th class="text-left py-3 px-4 font-bold text-gray-900">Валдай (до 5т)</th>
                                <th class="text-left py-3 px-4 font-bold text-gray-900">Валдай (до 10т)</th>
                                <th class="text-left py-3 px-4 font-bold text-gray-900">Длинномер (до 20т)</th>
                                <th class="text-left py-3 px-4 font-bold text-gray-900">Манипулятор (до 5тн)</th>
                                <th class="text-left py-3 px-4 font-bold text-gray-900">Манипулятор (до 20тн)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr>
                                <td class="py-3 px-4 text-gray-700">Москва (в пределах МКАД)</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 6 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 9 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 13 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 20 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 25 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 20 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 30 000 ₽</td>
                            </tr>
                            <tr>
                                <td class="py-3 px-4 text-gray-700">До 10 км от МКАД</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 8 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 11 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 15 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 23 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 30 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 23 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 33 000 ₽</td>
                            </tr>
                            <tr>
                                <td class="py-3 px-4 text-gray-700">10-30 км от МКАД</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 11 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 13 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 16 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 24 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 30 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 25 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 35 000 ₽</td>
                            </tr>
                            <tr>
                                <td class="py-3 px-4 text-gray-700">30-50 км от МКАД</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 12 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 15 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 17 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 26 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 35 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 28 000 ₽</td>
                                <td class="py-3 px-4 text-gray-900 font-medium">от 48 000 ₽</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-sm text-gray-500 mt-4">* Точная стоимость рассчитывается индивидуально в зависимости от
                    адреса и объема</p>
            </div>
        </div>

        <!-- Payment Section -->
        <div class="mb-16">
            <h2 class="section-title mb-8 text-center">Способы оплаты</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white rounded-xl shadow-md p-6">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-file-invoice text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Безналичный расчет</h3>
                    <p class="text-gray-600">Оплата по счету для юридических лиц, ИП. Работаем с НДС 22%.</p>
                </div>
                <div class="bg-white rounded-xl shadow-md p-6">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-money-bill-wave text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Наличными</h3>
                    <p class="text-gray-600">Оплата наличными в нашем офисе или на складе. Выдаем чек и накладную.</p>
                </div>
                <div class="bg-white rounded-xl shadow-md p-6">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-credit-card text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Банковская карта</h3>
                    <p class="text-gray-600">Оплата через терминал Вашей корпоративной или личной картой. Выдаем чек.</p>
                </div>
            </div>
        </div>

        <!-- Self Pickup -->
        <div class="bg-white rounded-2xl shadow-md p-8">
            <div class="flex flex-col md:flex-row items-center justify-between">
                <div class="mb-6 md:mb-0 md:mr-8">
                    <h3 class="section-title mb-4">Самовывоз</h3>
                    <p class="text-gray-600 mb-4">Проектируемый проезд № 8342, вл. 5
                        Хованская промзона
                        Перед приездом на погрузку необходимо заранее согласовать дату и время с менеджером и направить данные на автомобиль и водителя для оформления пропуска.
                        В зависимости от выбранной продукции отгрузка также может осуществляться с железнодорожного тупика или напрямую с заводских остатков. Адрес и условия погрузки в таком случае уточняйте у вашего менеджера.</p>
                </div>
                <a href="/contacts"
                    class="bg-red-500 text-white px-8 py-3 rounded-lg font-bold hover:bg-red-500 transition whitespace-nowrap">
                    Контакты
                </a>
            </div>
        </div>
    </main>

    <?php include_once './public/components/footer.php'; ?>
    <script defer src="<?= \Setting\route\function\Functions::assetVer('/public/assets/scripts/components/cart-favorites.min.js') ?>"></script>
</body>

</html>