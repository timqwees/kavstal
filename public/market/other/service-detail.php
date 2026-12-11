<?php
$site = Setting\route\function\Functions::site();
$service = $service ?? [];
$serviceSlug = $service['slug'] ?? '';
$title = $service['title'] ?? 'Услуга';
$h1 = $service['h1'] ?? $title;
$price = $service['price'] ?? '';
$metaDescription = $service['description'] ?? '';
$intro = $service['intro'] ?? '';
$canonicalAbs = $site['baseUrl'] . '/services/' . $serviceSlug;
$serviceLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'name' => $title,
    'description' => $metaDescription,
    'url' => $canonicalAbs,
    'provider' => ['@id' => $site['baseUrl'] . '#organization'],
    'areaServed' => ['Москва', 'Московская область', 'Россия'],
    'serviceType' => $title,
];
if ($price !== '') {
    $serviceLd['offers'] = [
        '@type' => 'Offer',
        'priceCurrency' => 'RUB',
        'description' => $price,
        'availability' => 'https://schema.org/InStock',
    ];
}
$faq = $service['faq'] ?? [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title . ' — цена, заказать в Москве | КАВ СТАЛЬ') ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDescription) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalAbs) ?>">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/tailwind.min.css') ?>">
    <script type="application/ld+json"><?= json_encode($serviceLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php include_once __DIR__ . '/../../components/seo-head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include_once __DIR__ . '/../../components/header-shared.php'; ?>
    <main class="max-w-4xl mx-auto px-4 py-10">
        <nav class="text-sm text-gray-500 mb-5"><a href="/" class="hover:text-red-500">Главная</a> / <a href="/services" class="hover:text-red-500">Услуги</a></nav>
        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4"><?= htmlspecialchars($h1) ?></h1>
        <p class="text-gray-600 leading-relaxed mb-5"><?= htmlspecialchars($intro) ?></p>
        <?php if ($price !== ''): ?><p class="inline-flex px-4 py-2 rounded-lg bg-red-50 text-red-600 font-semibold mb-6"><?= htmlspecialchars($price) ?></p><?php endif; ?>
        <section class="bg-white rounded-xl border border-gray-200 p-6 mb-6">
            <h2 class="text-xl font-bold mb-3">Что включено</h2>
            <ul class="space-y-2 text-gray-600 list-disc pl-5">
                <?php foreach (($service['features'] ?? []) as $f): ?><li><?= htmlspecialchars($f) ?></li><?php endforeach; ?>
            </ul>
        </section>
        <?php if ($faq): ?>
        <section class="mb-8">
            <h2 class="text-xl font-bold mb-4">Частые вопросы</h2>
            <div class="space-y-3">
                <?php foreach ($faq as $q=>$a): ?><details class="bg-white rounded-xl border border-gray-200 px-4 py-3"><summary class="font-medium cursor-pointer"><?= htmlspecialchars($q) ?></summary><p class="mt-2 text-sm text-gray-600"><?= htmlspecialchars($a) ?></p></details><?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        <a href="/contacts#specForm" class="inline-flex px-5 py-3 rounded-lg bg-red-500 text-white font-semibold hover:bg-red-600">Оставить заявку / загрузить спецификацию</a>
    </main>
    <?php include_once dirname(__DIR__, 2) . '/components/footer.php'; ?>
</body>
</html>
