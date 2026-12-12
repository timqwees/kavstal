<?php
/**
 * Верхняя баннерная вывеска (над шапкой сайта).
 *
 * Подключается внутри #kav-fixed-header, поэтому шапка и её отступ-спейсер
 * автоматически учитывают высоту баннера. Содержимое и стиль меняются в
 * top-banner-config.php — сам компонент трогать не нужно.
 */
$banner = [
    'enabled' => true,
    'id' => 'default',
    'image' => '',
    'text' => '',
    'text_color' => '#ffffff',
    'link' => '',
    'alt' => '',
    'background' => '#c8102e',
    'height' => 44,
    'height_mobile' => 38,
    'dismissible' => true,
];

$bannerConfigFile = __DIR__ . '/top-banner-config.php';
if (is_file($bannerConfigFile)) {
    $custom = require $bannerConfigFile;
    if (is_array($custom)) {
        $banner = array_merge($banner, $custom);
    }
}

if (empty($banner['enabled']) || (empty($banner['image']) && empty($banner['text']))) {
    return;
}

$bannerId = preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) $banner['id']);
$bannerAlt = trim((string) $banner['alt']);
$bannerText = trim((string) ($banner['text'] ?? ''));
if ($bannerAlt === '' && $bannerText !== '') {
    $bannerAlt = $bannerText;
}
$bannerLink = trim((string) $banner['link']);
$bannerHeight = max(24, (int) $banner['height']);
$bannerHeightMobile = max(24, (int) $banner['height_mobile']);
$bannerImage = trim((string) $banner['image']);
$bannerImageCss = $bannerImage !== '' ? "url('" . htmlspecialchars($bannerImage, ENT_QUOTES) . "')" : 'none';
$bannerTextColor = (string) ($banner['text_color'] ?? '#ffffff');
$bannerBg = (string) $banner['background'];
$bannerDismissible = !empty($banner['dismissible']);
?>
<style id="kav-top-banner-style">
    .kav-top-banner {
        position: relative;
        height: <?= $bannerHeightMobile ?>px;
        background-color: <?= htmlspecialchars($bannerBg, ENT_QUOTES) ?>;
        background-image: <?= $bannerImageCss ?>;
        background-position: center center;
        background-size: cover;
        background-repeat: no-repeat;
        overflow: hidden;
    }

    @media (min-width: 768px) {
        .kav-top-banner {
            height: <?= $bannerHeight ?>px;
        }
    }

    .kav-top-banner__inner {
        position: relative;
        max-width: 80rem;
        height: 100%;
        margin: 0 auto;
        padding: 0 3rem;
    }

    .kav-top-banner__link {
        position: absolute;
        inset: 0;
        z-index: 1;
    }

    .kav-top-banner__sr {
        position: absolute;
        width: 1px;
        height: 1px;
        margin: -1px;
        padding: 0;
        overflow: hidden;
        clip: rect(0 0 0 0);
        white-space: nowrap;
        border: 0;
    }

    .kav-top-banner__text {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: <?= htmlspecialchars($bannerTextColor, ENT_QUOTES) ?>;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.2;
        text-align: center;
        padding-right: 2rem;
        pointer-events: none;
    }

    @media (min-width: 768px) {
        .kav-top-banner__text {
            font-size: 16px;
        }
    }

    .kav-top-banner__close {
        position: absolute;
        top: 50%;
        right: 0.75rem;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        padding: 0;
        border: 0;
        border-radius: 9999px;
        color: #fff;
        background: rgba(0, 0, 0, 0.18);
        cursor: pointer;
        transform: translateY(-50%);
        transition: background-color 0.15s ease;
    }

    .kav-top-banner__close:hover {
        background: rgba(0, 0, 0, 0.35);
    }

    .kav-top-banner__close:focus-visible {
        outline: 2px solid #fff;
        outline-offset: 2px;
    }

    .kav-top-banner__close svg {
        width: 14px;
        height: 14px;
        display: block;
    }

    @media (max-width: 767px) {
        .kav-top-banner__inner {
            padding: 0 2.5rem;
        }

        .kav-top-banner__close {
            right: 0.35rem;
            width: 24px;
            height: 24px;
        }
    }
</style>
<div class="kav-top-banner" id="kav-top-banner" role="region" aria-label="<?= htmlspecialchars($bannerAlt !== '' ? $bannerAlt : 'Баннер', ENT_QUOTES) ?>" data-banner-id="<?= htmlspecialchars($bannerId, ENT_QUOTES) ?>">
    <div class="kav-top-banner__inner">
        <?php if ($bannerLink !== ''): ?>
            <a class="kav-top-banner__link" href="<?= htmlspecialchars($bannerLink, ENT_QUOTES) ?>" aria-label="<?= htmlspecialchars($bannerAlt !== '' ? $bannerAlt : 'Подробнее', ENT_QUOTES) ?>"></a>
        <?php endif; ?>
        <?php if ($bannerAlt !== '' && $bannerText === ''): ?>
            <span class="kav-top-banner__sr"><?= htmlspecialchars($bannerAlt, ENT_QUOTES) ?></span>
        <?php endif; ?>
        <?php if ($bannerText !== '' && $bannerImage === ''): ?>
            <div class="kav-top-banner__text"><?= htmlspecialchars($bannerText, ENT_QUOTES) ?></div>
        <?php endif; ?>
        <?php if ($bannerDismissible): ?>
            <button type="button" class="kav-top-banner__close" aria-label="Закрыть баннер" data-kav-banner-close>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>
        <?php endif; ?>
    </div>
</div>
<script>
    (function () {
        var banner = document.getElementById('kav-top-banner');
        if (!banner) return;

        var key = 'kav-banner-dismissed:' + banner.getAttribute('data-banner-id');
        var storage = null;
        try { storage = window.localStorage; } catch (e) { }

        function refreshHeaderSpacer() {
            var header = document.getElementById('kav-fixed-header');
            if (!header) return;
            var height = Math.ceil(header.getBoundingClientRect().height);
            document.querySelectorAll('.kav-header-spacer, .kav-market-header-spacer').forEach(function (spacer) {
                spacer.style.height = height + 'px';
            });
        }

        function hideBanner() {
            banner.style.display = 'none';
            refreshHeaderSpacer();
        }

        if (storage && storage.getItem(key) === '1') {
            hideBanner();
            return;
        }

        var closeBtn = banner.querySelector('[data-kav-banner-close]');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                if (storage) {
                    try { storage.setItem(key, '1'); } catch (e) { }
                }
                hideBanner();
            });
        }
    })();
</script>
