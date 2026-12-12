<?php
$site = Setting\route\function\Functions::site();
$landing = $landing ?? [];
$slug = $landing['slug'] ?? '';
$title = $landing['title'] ?? 'Металлопрокат';
$h1 = $landing['h1'] ?? $title;
$metaDescription = $landing['description'] ?? '';
$intro = $landing['intro'] ?? '';
$canonicalPath = '/' . ltrim((string) ($landing['path'] ?? $slug), '/');
$canonicalAbs = $site['baseUrl'] . $canonicalPath;
$categoryID = $landing['category'] ?? '';
$matchRegex = $landing['match'] ?? '';
$relatedArticles = $landing['articles'] ?? [];
$priceUnitPreference = $landing['priceUnit'] ?? '';

$allProducts = Setting\route\function\Functions::getMarketProducts();
$landingProducts = [];
foreach ($allProducts as $p) {
    if (($p['badge'] ?? '') === 'Категория' || ($p['badge'] ?? '') === 'Подкатегория') continue;
    if ($categoryID !== '' && (($p['categories']['parent_id'] ?? '') !== $categoryID)) continue;
    $hay = ($p['name'] ?? '') . ' ' . ($p['title'] ?? '') . ' ' . ($p['specs']['Марка'] ?? '') . ' ' . ($p['specs']['Размер'] ?? '') . ' ' . ($p['keywords'] ?? [] ? (is_array($p['keywords']) ? implode(' ', $p['keywords']) : (string) $p['keywords']) : '');
    if ($matchRegex !== '' && !preg_match($matchRegex, $hay)) continue;
    $landingProducts[] = $p;
}
usort($landingProducts, function ($a, $b) {
    $ap = null; $bp = null;
    foreach (($a['units'] ?? []) as $v) if (is_numeric($v) && $v > 0 && ($ap === null || $v < $ap)) $ap = (float) $v;
    foreach (($b['units'] ?? []) as $v) if (is_numeric($v) && $v > 0 && ($bp === null || $v < $bp)) $bp = (float) $v;
    return ($ap ?? PHP_INT_MAX) <=> ($bp ?? PHP_INT_MAX);
});
$shownProducts = array_slice($landingProducts, 0, 24);
$totalItems = count($landingProducts);

$minPrice = null; $minUnit = '';
foreach ($landingProducts as $p) {
    foreach (($p['units'] ?? []) as $u => $v) {
        if (!is_numeric($v) || (float) $v <= 0) continue;
        if ($priceUnitPreference !== '' && (string) $u !== $priceUnitPreference) {
            // не отбрасываем, просто не усложняем: берём глобальный минимум ниже
        }
        if ($minPrice === null || (float) $v < $minPrice) { $minPrice = (float) $v; $minUnit = (string) $u; }
    }
}
$minPriceLabel = $minPrice !== null
    ? 'от ' . number_format($minPrice, 0, '', ' ') . ' ₽' . ($minUnit !== '' ? '/' . $minUnit : '')
    : 'цена по запросу';

$faqName = trim((string) ($landing['faqName'] ?? preg_replace('/\s+купить.*$/iu', '', $h1)));
if ($faqName === '') $faqName = $title;
$faqNameLower = mb_strtolower($faqName);
$faqItems = [
    'Сколько стоит ' . $faqNameLower . ' в Москве?' => 'Цена — ' . $minPriceLabel . '. Точная стоимость зависит от марки, размера, объёма, резки в размер и актуального прайса.',
    'Есть ли ' . $faqNameLower . ' в наличии?' => 'Основные позиции есть на складе в Москве; недостающие поставляются под заказ. Менеджер проверит наличие и срок отгрузки.',
    'По какому ГОСТу поставляется ' . $faqNameLower . '?' => 'Стандарт указан в карточке товара. Сертификаты качества ГОСТ/ТУ и паспорта предоставляются по запросу.',
    'Можно ли заказать резку в размер?' => 'Да, резка в размер по размерам заказчика. Резка от 50 ₽/рез; стоимость зависит от толщины и типа металла.',
    'Как доставляете заказы по Москве и России?' => 'Доставка по Москве, Московской области и регионам России; самовывоз со склада. Отгрузка от 0–1 рабочего дня, транспортировка по срокам логистики.',
    'Какие документы предоставляете?' => 'Да, счета, акты, ТОРГ-12 / накладные, сертификаты и паспорта; НДС 22% при заказе для юридических лиц.',
];
$faqLd = [];
foreach ($faqItems as $q => $a) { $faqLd[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]]; }

$offerCatalog = [];
$listItems = [];
foreach ($shownProducts as $i => $p) {
    $pPrice = null;
    foreach (($p['units'] ?? []) as $v) if (is_numeric($v) && (float) $v > 0 && ($pPrice === null || (float) $v < $pPrice)) $pPrice = (float) $v;
    $pUrl = $p['seo']['canonicalUrl'] ?? '/market';
    if (!preg_match('#^https?://#i', (string) $pUrl)) $pUrl = $site['baseUrl'] . $pUrl;
    $offer = [
        '@type' => 'Offer', 'name' => $p['name'] ?? ($p['title'] ?? 'Позиция'), 'url' => $pUrl,
        'priceCurrency' => 'RUB', 'availability' => !empty($p['in_stock']) ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder',
        'seller' => ['@id' => $site['baseUrl'] . '#organization'],
    ];
    if ($pPrice !== null) $offer['price'] = number_format($pPrice, 0, '', '');
    $offerCatalog[] = $offer;
    $listItems[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $p['name'] ?? ($p['title'] ?? 'Позиция'), 'url' => $pUrl];
}
$ld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'CollectionPage', '@id' => $canonicalAbs . '#page', 'name' => $title,
            'description' => $metaDescription, 'url' => $canonicalAbs,
            'mainEntity' => ['@type' => 'OfferCatalog', 'name' => $title, 'itemListElement' => $offerCatalog],
        ],
        ['@type' => 'ItemList', 'name' => $title, 'itemListElement' => $listItems],
        ['@type' => 'FAQPage', 'mainEntity' => $faqLd],
    ],
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    // Если цена уже известна, выводим её прямо в title, не раздувая сниппет.
    $displayTitle = $title;
    if ($minPriceLabel !== '' && !str_contains($displayTitle, '₽') && !str_contains($displayTitle, 'от ')) {
        $titleBase = preg_replace('/\s*—\s*цена$/u', '', $displayTitle) ?? $displayTitle;
        $displayTitle = $titleBase . ' — цена ' . $minPriceLabel;
        if (mb_strlen($displayTitle) > 65) $displayTitle = $titleBase . ' — ' . $minPriceLabel;
        if (mb_strlen($displayTitle) > 65) $displayTitle = mb_strimwidth($displayTitle, 0, 65, '');
    } elseif (mb_strlen($displayTitle) > 65) {
        $displayTitle = mb_strimwidth($displayTitle, 0, 65, '');
    }
    $displayDescription = $metaDescription;
    if ($minPriceLabel !== '' && !str_contains($displayDescription, '₽')) {
        $withPrice = 'Цена ' . $minPriceLabel . '. ' . $displayDescription;
        $displayDescription = mb_strimwidth($withPrice, 0, 170, '');
    }
    ?>
    <title><?= htmlspecialchars($displayTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($displayDescription) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalAbs) ?>">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <meta property="og:title" content="<?= htmlspecialchars($displayTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($displayDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalAbs) ?>">
    <link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/tailwind.min.css') ?>">
    <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php include_once dirname(__DIR__) . '/components/seo-head.php'; ?>
</head>
<body class="bg-zinc-50">
    <?php include_once dirname(__DIR__) . '/components/header-market.php'; ?>
    <main class="max-w-7xl mx-auto px-4 py-10">
        <nav class="text-sm text-zinc-500 mb-5" aria-label="Breadcrumb">
            <a href="/" class="hover:text-red-500">Главная</a> / <a href="/market" class="hover:text-red-500">Каталог</a>
            <?php if ($categoryID): ?> / <a href="<?= htmlspecialchars('/market/katalog/' . $categoryID) ?>" class="hover:text-red-500"><?= htmlspecialchars($categoryID) ?></a><?php endif; ?>
        </nav>
        <h1 class="text-3xl md:text-4xl font-bold text-zinc-900 mb-4"><?= htmlspecialchars($h1) ?></h1>
        <p class="text-zinc-600 max-w-4xl leading-relaxed mb-6"><?= htmlspecialchars($intro) ?></p>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
            <div class="bg-white rounded-xl border border-zinc-200 p-4"><div class="text-xs text-zinc-500">Цена</div><div class="font-semibold"><?= htmlspecialchars($minPriceLabel) ?></div></div>
            <div class="bg-white rounded-xl border border-zinc-200 p-4"><div class="text-xs text-zinc-500">Позиции</div><div class="font-semibold"><?= $totalItems ?></div></div>
            <div class="bg-white rounded-xl border border-zinc-200 p-4"><div class="text-xs text-zinc-500">Отгрузка</div><div class="font-semibold">0–1 р.д. / под заказ</div></div>
        </div>

        <section class="bg-white rounded-xl border border-zinc-200 p-4 mb-6">
            <h2 class="font-semibold mb-3">Условия и доверие</h2>
            <ul class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm text-zinc-600">
                <li>Резка в размер</li><li>Доставка по Москве, МО и России</li><li>Самовывоз</li><li>НДС 22%</li>
                <li>Закрывающие документы</li><li>Тройной весовой контроль</li><li>Входной контроль</li><li>Фото/видео по запросу</li>
            </ul>
        </section>

        <?php if ($shownProducts): ?>
        <section class="mb-8">
            <h2 class="section-title mb-4">Позиции по размеру</h2>
            <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white">
                <table class="w-full text-sm min-w-[760px]">
                    <thead class="bg-zinc-50"><tr><th class="px-4 py-3 text-left">Наименование</th><th class="px-4 py-3 text-left">Марка / ГОСТ</th><th class="px-4 py-3 text-left">Размер</th><th class="px-4 py-3 text-right">Цена</th><th class="px-4 py-3 text-center">Наличие</th></tr></thead>
                    <tbody class="divide-y">
                    <?php foreach ($shownProducts as $p):
                        $pPrice = null; $pUnit='';
                        foreach (($p['units'] ?? []) as $u=>$v) if (is_numeric($v) && (float)$v > 0 && ($pPrice === null || (float)$v < $pPrice)) { $pPrice=(float)$v; $pUnit=(string)$u; }
                        $pUrl = $p['seo']['canonicalUrl'] ?? '/market';
                        $pSize = $p['specs']['Размер'] ?? ($p['specs']['диаметр'] ?? '');
                        $pGost = $p['specs']['ГОСТ'] ?? '';
                        $pMark = $p['specs']['Марка'] ?? ($p['title'] ?? '');
                        $pHref = preg_match('#^https?://#i',(string)$pUrl) ? $pUrl : $pUrl;
                    ?>
                        <tr>
                            <td class="px-4 py-3"><a href="<?= htmlspecialchars($pHref) ?>" class="font-medium hover:text-red-500"><?= htmlspecialchars($p['name'] ?? $p['title'] ?? 'Позиция') ?></a></td>
                            <td class="px-4 py-3 text-zinc-500"><?= htmlspecialchars(trim($pMark . ($pGost ? ' · ' . $pGost : ''))) ?></td>
                            <td class="px-4 py-3 text-zinc-500"><?= htmlspecialchars((string)$pSize) ?></td>
                            <td class="px-4 py-3 text-right"><?= $pPrice !== null ? number_format($pPrice,0,'',' ') . ' ₽' . ($pUnit ? '/' . htmlspecialchars($pUnit) : '') : 'по запросу' ?></td>
                            <td class="px-4 py-3 text-center"><?= !empty($p['in_stock']) ? 'В наличии' : 'Под заказ' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php else: ?>
            <p class="bg-white rounded-xl border border-zinc-200 p-5 mb-6 text-zinc-600">Конкретные позиции по этому размеру проверяются у менеджера. Пришлите запрос или спецификацию — подберём аналог с тем же назначением.</p>
        <?php endif; ?>

        <section class="mb-8">
            <h2 class="section-title mb-4">Смежные разделы</h2>
            <p class="text-sm text-zinc-600 flex flex-wrap gap-3">
                <a class="text-red-500 hover:underline" href="<?= htmlspecialchars($categoryID ? '/market/katalog/' . $categoryID : '/market') ?>">Весь раздел</a>
                <a class="text-red-500 hover:underline" href="/market/katalog/armatura">Арматура</a>
                <a class="text-red-500 hover:underline" href="/market/katalog/truby">Трубы</a>
                <a class="text-red-500 hover:underline" href="/market/katalog/listovoy-prokat">Листовой прокат</a>
            </p>
        </section>

        <?php if ($relatedArticles): ?>
        <section class="mb-8">
            <h2 class="section-title mb-4">Полезные статьи</h2>
            <ul class="list-disc pl-5 space-y-2 text-sm">
                <?php foreach ($relatedArticles as $ra): ?>
                    <li><a href="<?= htmlspecialchars($ra[1]) ?>" class="text-red-500 hover:underline"><?= htmlspecialchars($ra[0]) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <section class="mb-8" aria-labelledby="landing-faq-title">
            <h2 id="landing-faq-title" class="section-title mb-4">Частые вопросы</h2>
            <div class="space-y-3">
                <?php foreach ($faqItems as $q=>$a): ?>
                    <details class="bg-white rounded-xl border border-zinc-200 px-4 py-3"><summary class="font-medium cursor-pointer"><?= htmlspecialchars($q) ?></summary><p class="mt-2 text-sm text-zinc-600"><?= htmlspecialchars($a) ?></p></details>
                <?php endforeach; ?>
            </div>
        </section>

        <a href="/contacts#specForm" class="inline-flex px-5 py-3 rounded-lg bg-red-500 text-white font-semibold hover:bg-red-600">Загрузить спецификацию и получить расчёт</a>
    </main>
    <?php include_once dirname(__DIR__) . '/components/footer.php'; ?>
</body>
</html>
