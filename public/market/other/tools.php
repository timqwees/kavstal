<?php
$site = Setting\route\function\Functions::site();
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Калькуляторы металла — вес, арматура, ГОСТ | КАВ СТАЛЬ</title>
    <meta name="description"
        content="Онлайн-калькуляторы КАВ СТАЛЬ: вес металла, арматура на ленточный фундамент, поиск ГОСТ. Рассчитайте объём и закажите поставку с доставкой.">
    <link rel="canonical" href="<?= htmlspecialchars($site['baseUrl'] . '/tools') ?>">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="stylesheet" href="<?= \Setting\route\function\Functions::assetVer('/public/assets/styles/tailwind.min.css') ?>">
    <?php include_once __DIR__ . '/../../components/seo-head.php'; ?>
    <?php
    $toolsUrl = $site['baseUrl'] . '/tools';
    $toolsLd = [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        '@id' => $toolsUrl . '#app',
        'name' => 'Калькуляторы металла КАВ СТАЛЬ',
        'url' => $toolsUrl,
        'description' => 'Онлайн-калькуляторы веса металла, арматуры на ленточный фундамент и поиска ГОСТ.',
        'applicationCategory' => 'UtilityApplication',
        'operatingSystem' => 'All',
        'browserRequirements' => 'Requires JavaScript',
        'inLanguage' => 'ru-RU',
        'isAccessibleForFree' => true,
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'RUB',
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => $site['company'],
            'url' => $site['baseUrl'],
            'logo' => $site['baseUrl'] . '/public/assets/images/icons/favicon/favicon.svg',
        ],
    ];
    $weightHowTo = [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        '@id' => $toolsUrl . '#weight-calculator',
        'name' => 'Как рассчитать вес металла',
        'description' => 'Пошаговый расчёт массы арматуры, квадрата, листа, трубы и уголка по размерам.',
        'totalTime' => 'PT2M',
        'step' => [
            ['@type' => 'HowToStep', 'position' => 1, 'name' => 'Выберите вид проката', 'text' => 'Укажите арматуру, квадрат, лист, трубу, уголок или швеллер.'],
            ['@type' => 'HowToStep', 'position' => 2, 'name' => 'Введите размеры', 'text' => 'Укажите диаметр, сторону, толщину стенки или толщину листа в миллиметрах.'],
            ['@type' => 'HowToStep', 'position' => 3, 'name' => 'Укажите количество', 'text' => 'Введите длину в метрах, площадь листа в м² или количество штук.'],
            ['@type' => 'HowToStep', 'position' => 4, 'name' => 'Получите результат', 'text' => 'Калькулятор покажет ориентировочную массу в килограммах и тоннах.'],
        ],
    ];
    $foundationHowTo = [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        '@id' => $toolsUrl . '#foundation-calculator',
        'name' => 'Как рассчитать арматуру на ленточный фундамент',
        'description' => 'Расчёт длины и массы арматуры для одного слоя сетки ленточного фундамента.',
        'totalTime' => 'PT2M',
        'step' => [
            ['@type' => 'HowToStep', 'position' => 1, 'name' => 'Введите размеры фундамента', 'text' => 'Укажите длину и ширину ленты в метрах.'],
            ['@type' => 'HowToStep', 'position' => 2, 'name' => 'Задайте шаг сетки', 'text' => 'Укажите расстояние между стержнями в миллиметрах.'],
            ['@type' => 'HowToStep', 'position' => 3, 'name' => 'Выберите диаметр', 'text' => 'Введите диаметр арматуры в миллиметрах.'],
            ['@type' => 'HowToStep', 'position' => 4, 'name' => 'Оцените объём', 'text' => 'Калькулятор покажет погонные метры, массу и запас 5% для одного слоя сетки.'],
        ],
    ];
    $gostHowTo = [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        '@id' => $toolsUrl . '#gost-search',
        'name' => 'Как найти ГОСТ на металлопрокат',
        'description' => 'Поиск стандарта по виду проката, названию или номеру ГОСТ.',
        'totalTime' => 'PT1M',
        'step' => [
            ['@type' => 'HowToStep', 'position' => 1, 'name' => 'Введите запрос', 'text' => 'Укажите вид проката или номер стандарта, например «арматура» или «34028».'],
            ['@type' => 'HowToStep', 'position' => 2, 'name' => 'Выберите подходящую строку', 'text' => 'Сверьте название продукции, номер ГОСТ и область применения.'],
            ['@type' => 'HowToStep', 'position' => 3, 'name' => 'Подтвердите стандарт', 'text' => 'Уточните действующую редакцию ГОСТ и требования к партии у менеджера или в сертификате.'],
        ],
    ];
    ?>
    <script type="application/ld+json"><?= json_encode($toolsLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <script type="application/ld+json"><?= json_encode($weightHowTo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <script type="application/ld+json"><?= json_encode($foundationHowTo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <script type="application/ld+json"><?= json_encode($gostHowTo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</head>

<body class="bg-gray-50">
    <?php include_once __DIR__ . '/../../components/header-shared.php'; ?>

    <main class="max-w-6xl mx-auto px-4 py-10">
        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-3">Калькуляторы металла</h1>
        <p class="text-gray-600 max-w-3xl mb-8">Быстро рассчитайте вес, армирование и найдите стандарт. Результаты
            справочные — точный расчёт и смету менеджер подготовит по вашим чертежам.</p>

        <nav class="flex flex-wrap gap-3 mb-8" aria-label="Инструменты">
            <a href="#weight-calculator" class="px-4 py-2 rounded-lg bg-red-500 text-white font-medium">Вес металла</a>
            <a href="#foundation-calculator" class="px-4 py-2 rounded-lg bg-white border border-gray-200">Арматура на фундамент</a>
            <a href="#gost-search" class="px-4 py-2 rounded-lg bg-white border border-gray-200">Поиск ГОСТ</a>
            <a href="/contacts#specForm" class="px-4 py-2 rounded-lg bg-gray-900 text-white">Загрузить спецификацию</a>
        </nav>

        <section id="weight-calculator" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 mb-6">
            <h2 class="text-2xl font-bold mb-4">Калькулятор веса металла</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <label class="block"><span class="text-sm text-gray-600">Вид</span>
                    <select id="w-type" class="mt-1 w-full border rounded-lg px-3 py-2">
                        <option value="rebar">Арматура / круг</option>
                        <option value="square">Квадрат</option>
                        <option value="sheet">Лист</option>
                        <option value="tube-round">Труба круглая</option>
                        <option value="tube-square">Труба профильная квадратная</option>
                        <option value="angle">Уголок равнополочный</option>
                        <option value="channel">Швеллер (оценка по весу 1 м)</option>
                    </select>
                </label>
                <label class="block"><span class="text-sm text-gray-600">Размер A / диаметр, мм</span>
                    <input id="w-a" type="number" value="12" min="0" class="mt-1 w-full border rounded-lg px-3 py-2">
                </label>
                <label class="block"><span class="text-sm text-gray-600">Размер B / стенка, мм</span>
                    <input id="w-b" type="number" value="1" min="0" class="mt-1 w-full border rounded-lg px-3 py-2">
                </label>
                <label class="block"><span class="text-sm text-gray-600">Количество метров / м² / шт.</span>
                    <input id="w-qty" type="number" value="1" min="0" class="mt-1 w-full border rounded-lg px-3 py-2">
                </label>
            </div>
            <p id="w-result" class="mt-4 text-lg font-semibold text-gray-900" role="status"></p>
            <p class="mt-1 text-xs text-gray-500">Для листа размер B = толщина мм, количество = площадь м². Для трубы
                круглой размер B = толщина стенки мм. Для трубы профильной размер B = толщина стенки мм.</p>
        </section>

        <section id="foundation-calculator" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 mb-6">
            <h2 class="text-2xl font-bold mb-4">Арматура на ленточный фундамент</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <label class="block"><span class="text-sm text-gray-600">Длина, м</span><input id="f-length" type="number" value="10" min="0" class="mt-1 w-full border rounded-lg px-3 py-2"></label>
                <label class="block"><span class="text-sm text-gray-600">Ширина, м</span><input id="f-width" type="number" value="10" min="0" class="mt-1 w-full border rounded-lg px-3 py-2"></label>
                <label class="block"><span class="text-sm text-gray-600">Шаг сетки, мм</span><input id="f-step" type="number" value="150" min="50" class="mt-1 w-full border rounded-lg px-3 py-2"></label>
                <label class="block"><span class="text-sm text-gray-600">Диаметр, мм</span><input id="f-d" type="number" value="12" min="6" class="mt-1 w-full border rounded-lg px-3 py-2"></label>
            </div>
            <p id="f-result" class="mt-4 text-lg font-semibold text-gray-900" role="status"></p>
            <p class="mt-4 text-xs text-gray-500">Расчёт для одного слоя сетки. Уточняйте привязку, защитный слой и
                охват; выходные стержни и узлы принимаются по чертежу.</p>
        </section>

        <section id="gost-search" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
            <h2 class="text-2xl font-bold mb-4">Поиск ГОСТ и ТУ</h2>
            <input id="g-query" type="search" placeholder="Например: арматура, 34028, 8240, лист, труба"
                class="w-full border rounded-lg px-4 py-3">
            <ul id="g-results" class="mt-4 space-y-2 text-sm text-gray-700"></ul>
        </section>
    </main>

    <?php include_once dirname(__DIR__, 2) . '/components/footer.php'; ?>

    <script>
        (function () {
            const $ = (id) => document.getElementById(id);
            const num = (id) => parseFloat($(id).value || '0') || 0;

            const weightPerMeter = {
                rebar(d, b) { return 0.006165 * d * d; },
                square(a) { return 0.00785 * a * a; },
                'tube-round'(D, t) { return 0.02466 * (D - t) * t; },
                'tube-square'(a, t) { return 0.0157 * (a + a - 2 * t) * t; },
                angle(a, t) { return 0.00785 * (a + a - t) * t; },
                channel(a) { return a || 0; }
            };

            function updateWeight() {
                const type = $('w-type').value;
                const a = num('w-a');
                const b = num('w-b');
                const qty = num('w-qty');
                let kg = 0;
                if (type === 'sheet') {
                    kg = b * 7.85 * qty; // b=толщина мм, qty=м²
                } else if (type === 'square') {
                    kg = weightPerMeter.square(a) * qty;
                } else if (type === 'tube-round') {
                    kg = weightPerMeter['tube-round'](a, b) * qty;
                } else if (type === 'tube-square') {
                    kg = weightPerMeter['tube-square'](a, b) * qty;
                } else if (type === 'angle') {
                    kg = weightPerMeter.angle(a, b) * qty;
                } else if (type === 'channel') {
                    kg = 0; // без таблицы начальных размеров не выдумываем коэффициент
                    $('w-result').textContent = 'Для швеллера выберите номер и получите вес 1 м в сортаментной таблице, затем умножьте на длину.';
                    return;
                } else {
                    kg = weightPerMeter.rebar(a, b) * qty;
                }
                $('w-result').textContent = 'Ориентировочно: ' + kg.toFixed(2) + ' кг' + (kg >= 1000 ? ' ≈ ' + (kg / 1000).toFixed(3) + ' т' : '');
            }

            function updateFoundation() {
                const length = num('f-length');
                const width = num('f-width');
                const step = num('f-step') / 1000;
                const d = num('f-d');
                if (!length || !width || !step) { $('f-result').textContent = ''; return; }
                const cellsAcrossWidth = Math.max(1, Math.ceil(width / step));
                const cellsAlongLength = Math.max(1, Math.ceil(length / step));
                // Один слой сетки. Расчётное количество стержней:
                // вдоль длины — (ячейки по ширине + 1); поперёк — (ячейки по длине + 1)
                const totalMeters = ((cellsAcrossWidth + 1) * length + (cellsAlongLength + 1) * width);
                const kgPerM = 0.006165 * d * d;
                const kg = totalMeters * kgPerM;
                const kgWithReserve = kg * 1.05;
                $('f-result').textContent = 'Ориентировочно: ' + totalMeters.toFixed(1) + ' п.м. арматуры, ' + kg.toFixed(1) + ' кг ≈ ' + (kg / 1000).toFixed(3) + ' т; с запасом 5% — ' + kgWithReserve.toFixed(1) + ' кг';
            }

            const GOST = [
                { name: 'Арматура класса А500С', gost: 'ГОСТ 34028-2016', scope: 'арматура строительная армированная А500С' },
                { name: 'Арматура класса А240', gost: 'ГОСТ 34028-2016', scope: 'арматура гладкая А240' },
                { name: 'Арматура класса А500С стальная антисейсмическая', gost: 'ГОСТ 34028-2016', scope: 'арматура' },
                { name: 'Швеллеры горячекатаные', gost: 'ГОСТ 8240-97', scope: 'швеллер 10П 12П 16П' },
                { name: 'Балки двутавровые горячекатаные', gost: 'ГОСТ 26020-83', scope: 'балка двутавровая 16 20 30' },
                { name: 'Трубы электросварные прямошовные', gost: 'ГОСТ 10704-91', scope: 'труба электросварная' },
                { name: 'Трубы водогазопроводные бесшовные', gost: 'ГОСТ 3262-75', scope: 'ВГП труба водогазопроводная' },
                { name: 'Трубы профильные прямоугольные и квадратные', gost: 'ГОСТ 8639-82', scope: 'труба профильная 40x20 60x40 80x80 100x100' },
                { name: 'Лист стальной горячекатаный', gost: 'ГОСТ 19903-2015', scope: 'лист горячекатаный черный' },
                { name: 'Лист стальной холоднокатаный', gost: 'ГОСТ 19904-90', scope: 'лист холоднокатаный' },
                { name: 'Профнастил оцинкованный', gost: 'ГОСТ 30966-2012', scope: 'профнастил С8 С21 НС35 Н60' },
                { name: 'Сетка сварная', gost: 'ГОСТ 23279-2012', scope: 'сетка сварная' },
                { name: 'Катанка / проволока', gost: 'ГОСТ 3282-74', scope: 'проволока катанка' }
            ];

            function updateGost() {
                const q = ($('g-query').value || '').toLowerCase();
                const items = GOST.filter(x => !q || (x.name + ' ' + x.gost + ' ' + x.scope).toLowerCase().includes(q)).slice(0, 10);
                $('g-results').innerHTML = items.length
                    ? items.map(x => '<li><strong>' + x.name + '</strong> — ' + x.gost + '<br><span class="text-gray-500">' + x.scope + '</span></li>').join('')
                    : '<li>Ничего не найдено. Менеджер сверит действующую марку ГОСТ/ТУ и сертификат завода.</li>';
            }

            ['w-type', 'w-a', 'w-b', 'w-qty'].forEach(id => $(id).addEventListener('input', updateWeight));
            ['w-type'].forEach(id => $(id).addEventListener('change', updateWeight));
            ['f-length', 'f-width', 'f-step', 'f-d'].forEach(id => $(id).addEventListener('input', updateFoundation));
            $('g-query').addEventListener('input', updateGost);
            updateWeight(); updateFoundation(); updateGost();
        })();
    </script>
</body>

</html>
