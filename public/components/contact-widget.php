<?php
// Самостоятельный виджет связи без внешних зависимостей.
?>
<div class="kavstal-contact-widget" data-color="#db0d15" data-size="medium" data-position="bottom-right"
    data-theme="auto" data-show-on="all" id="kavstalContactWidget">
    <button type="button" class="kavstal-contact-widget__toggle" id="kavstalContactWidgetToggle"
        aria-expanded="false" aria-controls="kavstalContactWidgetCards" aria-haspopup="dialog"
        aria-label="Открыть контакты для связи" title="Связаться">
        <span class="kavstal-contact-widget__icon-open" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
            </svg>
        </span>
        <span class="kavstal-contact-widget__icon-close" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 6 6 18M6 6l12 12"></path>
            </svg>
        </span>
        <span class="kavstal-contact-widget__sr">Связаться</span>
    </button>

    <div class="kavstal-contact-widget__cards" id="kavstalContactWidgetCards" role="dialog"
        aria-label="Контакты для связи" aria-hidden="true" inert hidden>
        <div class="kavstal-contact-widget__header">
            <span class="kavstal-contact-widget__header-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 17a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10Z"></path>
                    <path d="m22 7-10 6L2 7"></path>
                </svg>
            </span>
            <span class="kavstal-contact-widget__header-text">
                <strong>Связаться с нами</strong>
                <small>Выберите удобный канал</small>
            </span>
            <button type="button" class="kavstal-contact-widget__close" id="kavstalContactWidgetClose"
                aria-label="Закрыть контакты">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"></path></svg>
            </button>
        </div>
    </div>
</div>

<style>
    /* Отключаем предыдущие сторонние floating-виджеты связи. */
    .woot-widget-bubble,
    .woot-widget,
    .woot-widget-holder,
    .woot-widget-viewport,
    .woot-elements--right,
    .woot-elements--left,
    [class*="wamm"],
    [id*="wamm"] { display: none !important; }

    :root { --kavstal-contact-color: #db0d15; }

    .kavstal-contact-widget {
        --kavstal-panel-bg: #ffffff;
        --kavstal-panel-text: #111827;
        --kavstal-panel-muted: #6b7280;
        --kavstal-panel-border: rgba(17, 24, 39, .10);
        --kavstal-card-bg: #f8fafc;
        position: fixed;
        right: max(16px, env(safe-area-inset-right));
        bottom: max(16px, env(safe-area-inset-bottom));
        z-index: 2147483000;
        font-family: inherit;
        -webkit-font-smoothing: antialiased;
    }

    .kavstal-contact-widget__sr {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .kavstal-contact-widget__toggle {
        position: relative;
        width: 58px;
        height: 58px;
        border: 1px solid rgba(255, 255, 255, .20);
        border-radius: 999px;
        background: var(--kavstal-contact-color, #db0d15);
        background-image: linear-gradient(180deg, rgba(255,255,255,.14), rgba(255,255,255,0));
        color: #fff;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 28px rgba(17, 24, 39, .24), 0 2px 6px rgba(0,0,0,.18);
        transition: transform .22s cubic-bezier(.2,.8,.2,1), box-shadow .22s ease, background-color .22s ease;
        -webkit-tap-highlight-color: transparent;
    }

    .kavstal-contact-widget__toggle::after {
        content: "";
        position: absolute;
        inset: -5px;
        border-radius: inherit;
        border: 1px solid rgba(219, 13, 21, .24);
        opacity: 0;
        transform: scale(.92);
        transition: opacity .25s ease, transform .25s ease;
        pointer-events: none;
    }

    .kavstal-contact-widget__toggle:hover {
        transform: translateY(-3px) scale(1.035);
        box-shadow: 0 18px 38px rgba(17, 24, 39, .30), 0 3px 8px rgba(0,0,0,.20);
    }

    .kavstal-contact-widget__toggle:hover::after,
    .kavstal-contact-widget__toggle:focus-visible::after { opacity: 1; transform: scale(1); }

    .kavstal-contact-widget__toggle:focus-visible,
    .kavstal-contact-widget__card:focus-visible,
    .kavstal-contact-widget__close:focus-visible {
        outline: 3px solid rgba(219, 13, 21, .28);
        outline-offset: 3px;
    }

    .kavstal-contact-widget__icon-open,
    .kavstal-contact-widget__icon-close {
        position: absolute;
        inset: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: opacity .22s ease, transform .28s cubic-bezier(.2,.8,.2,1);
    }

    .kavstal-contact-widget__icon-open { opacity: 1; transform: rotate(0deg) scale(1); }
    .kavstal-contact-widget__icon-close { opacity: 0; transform: rotate(-45deg) scale(.65); }
    .kavstal-contact-widget.is-open .kavstal-contact-widget__icon-open { opacity: 0; transform: rotate(45deg) scale(.65); }
    .kavstal-contact-widget.is-open .kavstal-contact-widget__icon-close { opacity: 1; transform: rotate(0deg) scale(1); }

    .kavstal-contact-widget[data-size="small"] .kavstal-contact-widget__toggle { width: 48px; height: 48px; }
    .kavstal-contact-widget[data-size="small"] .kavstal-contact-widget__toggle svg { width: 20px; height: 20px; }
    .kavstal-contact-widget[data-size="large"] .kavstal-contact-widget__toggle { width: 68px; height: 68px; }
    .kavstal-contact-widget[data-size="large"] .kavstal-contact-widget__toggle svg { width: 28px; height: 28px; }

    .kavstal-contact-widget__cards {
        position: absolute;
        right: 0;
        bottom: calc(72px + env(safe-area-inset-bottom, 0px));
        width: min(360px, calc(100vw - 32px));
        max-height: min(520px, calc(100vh - 110px));
        overflow: auto;
        display: grid;
        gap: 8px;
        padding: 10px;
        border: 1px solid var(--kavstal-panel-border);
        border-radius: 22px;
        background: var(--kavstal-panel-bg);
        color: var(--kavstal-panel-text);
        box-shadow: 0 24px 60px rgba(17, 24, 39, .22), 0 4px 14px rgba(0,0,0,.10);
        transform-origin: right bottom;
        transform: translateY(14px) scale(.96);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity .24s ease, transform .32s cubic-bezier(.2,.8,.2,1), visibility .24s ease;
    }

    .kavstal-contact-widget__cards::-webkit-scrollbar { width: 8px; }
    .kavstal-contact-widget__cards::-webkit-scrollbar-thumb { background: rgba(107,114,128,.28); border-radius: 999px; }
    /* Keep animated visibility controlled by `.is-open`, while preserving `hidden`. */
    .kavstal-contact-widget__cards[hidden] { display: grid; }

    .kavstal-contact-widget.is-open .kavstal-contact-widget__cards {
        transform: translateY(0) scale(1);
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .kavstal-contact-widget__header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 8px 10px;
        margin-bottom: 2px;
        border-bottom: 1px solid var(--kavstal-panel-border);
    }

    .kavstal-contact-widget__header-icon {
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--kavstal-contact-color, #db0d15);
        background: rgba(219, 13, 21, .08);
    }

    .kavstal-contact-widget__header-text { min-width: 0; display: flex; flex-direction: column; gap: 2px; }
    .kavstal-contact-widget__header-text strong { font-size: 14px; line-height: 1.25; font-weight: 800; }
    .kavstal-contact-widget__header-text small { color: var(--kavstal-panel-muted); font-size: 12px; }

    .kavstal-contact-widget__close {
        width: 32px;
        height: 32px;
        margin-left: auto;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: var(--kavstal-panel-muted);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color .18s ease, color .18s ease, transform .18s ease;
    }
    .kavstal-contact-widget__close:hover { background: rgba(17,24,39,.06); color: var(--kavstal-panel-text); transform: rotate(90deg); }

    .kavstal-contact-widget__card {
        --i: 0;
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 62px;
        padding: 11px 12px;
        border-radius: 16px;
        border: 1px solid transparent;
        background: var(--kavstal-card-bg);
        color: var(--kavstal-panel-text);
        text-decoration: none;
        opacity: 0;
        transform: translateY(8px);
        transition:
            background-color .18s ease,
            border-color .18s ease,
            box-shadow .18s ease,
            transform .18s ease,
            opacity .22s ease,
            color .18s ease;
    }

    .kavstal-contact-widget.is-open .kavstal-contact-widget__card {
        opacity: 1;
        transform: translateY(0);
        transition-delay: calc(var(--i, 0) * 45ms + 60ms);
    }

    .kavstal-contact-widget__card:hover,
    .kavstal-contact-widget__card:focus-visible {
        transform: translateY(-1px);
        border-color: rgba(219, 13, 21, .34);
        background: #fff;
        box-shadow: 0 10px 24px rgba(17, 24, 39, .10);
        outline: 0;
    }

    .kavstal-contact-widget.is-open .kavstal-contact-widget__card:hover,
    .kavstal-contact-widget.is-open .kavstal-contact-widget__card:focus-visible { transform: translateY(-1px); transition-delay: 0s; }

    .kavstal-contact-widget__card::after {
        content: "›";
        margin-left: auto;
        color: var(--kavstal-panel-muted);
        font-size: 22px;
        line-height: 1;
        transform: translateX(-4px);
        opacity: .45;
        transition: transform .18s ease, opacity .18s ease, color .18s ease;
    }
    .kavstal-contact-widget__card:hover::after,
    .kavstal-contact-widget__card:focus-visible::after { transform: translateX(0); opacity: 1; color: var(--kavstal-contact-color, #db0d15); }

    .kavstal-contact-widget__icon {
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        background: var(--kavstal-contact-color, #db0d15);
        box-shadow: 0 6px 16px rgba(17,24,39,.14);
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .kavstal-contact-widget__card:hover .kavstal-contact-widget__icon { transform: scale(1.04); }

    .kavstal-contact-widget__icon svg { width: 20px; height: 20px; fill: currentColor; stroke: currentColor; }
    .kavstal-contact-widget__body { min-width: 0; display: flex; flex-direction: column; }
    .kavstal-contact-widget__title { font-weight: 750; font-size: 13.5px; line-height: 1.25; }
    .kavstal-contact-widget__subtitle { font-size: 12px; color: var(--kavstal-panel-muted); overflow-wrap: anywhere; margin-top: 3px; }

    .kavstal-contact-widget__card--telegram .kavstal-contact-widget__icon { background: #229ED9; }
    .kavstal-contact-widget__card--email .kavstal-contact-widget__icon { background: #111827; }
    .kavstal-contact-widget__card--whatsapp .kavstal-contact-widget__icon { background: #25D366; }
    .kavstal-contact-widget__card--phone .kavstal-contact-widget__icon { background: var(--kavstal-contact-color, #db0d15); }

    @media (prefers-color-scheme: dark) {
        .kavstal-contact-widget[data-theme="auto"] {
            --kavstal-panel-bg: #111827;
            --kavstal-panel-text: #f9fafb;
            --kavstal-panel-muted: #9ca3af;
            --kavstal-panel-border: rgba(255,255,255,.12);
            --kavstal-card-bg: rgba(255,255,255,.045);
        }
        .kavstal-contact-widget[data-theme="auto"] .kavstal-contact-widget__card:hover,
        .kavstal-contact-widget[data-theme="auto"] .kavstal-contact-widget__card:focus-visible { background: rgba(255,255,255,.07); }
        .kavstal-contact-widget[data-theme="auto"] .kavstal-contact-widget__card--email .kavstal-contact-widget__icon { background: #f9fafb; color: #111827; }
    }

    @media (max-width: 480px) {
        .kavstal-contact-widget { right: 12px; bottom: 12px; }
        .kavstal-contact-widget__cards { width: calc(100vw - 24px); bottom: 68px; padding: 8px; border-radius: 18px; }
        .kavstal-contact-widget__card { min-height: 60px; padding: 10px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .kavstal-contact-widget *,
        .kavstal-contact-widget *::before,
        .kavstal-contact-widget *::after { transition-duration: .001ms !important; animation-duration: .001ms !important; }
    }
</style>

<script>
    (function () {
        'use strict';

        // Конфигурация совместима с переданным WAMM-сниппетом, но исполняется собственным виджетом.
        if (!window.WAMM_W1_WidgetConfig) {
            window.WAMM_W1_WidgetConfig = [
                { type: 'WhatsApp', url: 'https://wa.me/', id: '+7 925 831 0974' },
                { type: 'Telegram', url: 'https://t.me/', id: 'kavstal' },
                { type: 'Email', url: 'mailto:', id: 'zakaz@kavstal.ru' },
                { type: 'Phone', url: 'tel:', id: '+7 (495) 989-24-20' }
            ];
        }

        var root = document.getElementById('kavstalContactWidget');
        if (!root) return;

        // Убираем прежний внешний виджет (legacy Woot/WAMM), чтобы он не перекрывал кнопку.
        var legacySelector = [
            '.woot-widget-bubble',
            '.woot-widget',
            '.woot-widget-holder',
            '.woot-widget-viewport',
            '.woot-elements--right',
            '.woot-elements--left',
            '[class*="wamm"]',
            '[id*="wamm"]',
            'script[src*="wamm.chat/widget/buttons"]'
        ].join(',');

        function hideLegacyWidgets(scope) {
            var ctx = scope || document;
            if (ctx.querySelectorAll) ctx.querySelectorAll(legacySelector).forEach(function (el) { el.remove(); });
            if (ctx.matches && ctx.matches(legacySelector)) ctx.remove();
        }

        hideLegacyWidgets(document);
        var legacyObserver = new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.matches && node.matches(legacySelector)) node.remove();
                    hideLegacyWidgets(node);
                });
            });
        });
        legacyObserver.observe(document.body || document.documentElement, { childList: true, subtree: true });

        var toggle = document.getElementById('kavstalContactWidgetToggle');
        var cards = document.getElementById('kavstalContactWidgetCards');
        if (!toggle || !cards) return;

        var accent = root.getAttribute('data-color') || '#db0d15';
        root.style.setProperty('--kavstal-contact-color', accent);

        var icons = {
            WhatsApp: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.5 15.2L2 22l4.9-1.4A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-2.9.8.8-2.8-.2-.3A8 8 0 1 1 12 20zm4.4-5.8c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.2-2.8c-.1-.2 0-.4.1-.5l.4-.5c.1-.2.1-.3 0-.5l-.7-1.7c-.2-.4-.4-.3-.5-.3h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 1.9s.8 2.2.9 2.4c.1.2 1.6 2.4 3.9 3.4 1.5.6 2.1.7 2.8.6.4-.1 1.4-.6 1.6-1.1.2-.5.2-1 .1-1.1 0-.1-.2-.2-.4-.3z"></path></svg>',
            Telegram: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.4 4.3 18.2 19.4c-.2 1.1-.9 1.4-1.8.9l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.4-5 9.1-8.2c.4-.4-.1-.6-.6-.2L5.7 12.3 1.3 10.9c-1-.3-1-1 .2-1.4L20.1 3.2c.8-.3 1.5.2 1.3 1.1z"></path></svg>',
            Email: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2zm8 7.1L4.2 6.5C4.4 6.2 4.7 6 5 6h14c.3 0 .6.2.8.5L12 11.1zM4 8.2V18h16V8.2l-7.4 5.6c-.4.3-.9.3-1.2 0L4 8.2z"></path></svg>',
            Phone: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.9 21 3 13.1 3 3c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"></path></svg>'
        };

        var titles = {
            WhatsApp: 'Написать в WhatsApp',
            Telegram: 'Написать в Telegram',
            Email: 'Написать на почту',
            Phone: 'Позвонить'
        };

        function digits(value) { return String(value || '').replace(/\D/g, ''); }

        function hrefFor(item) {
            var type = String(item.type || '');
            var id = String(item.id || '').trim();
            var base = String(item.url || '');
            if (type === 'WhatsApp') return base + digits(id);
            if (type === 'Telegram') return base + id.replace(/^@/, '');
            if (type === 'Email') return base + id;
            if (type === 'Phone') return base + id.replace(/[^+\d]/g, '');
            return id || base || '#';
        }

        function makeCard(item) {
            var type = String(item.type || 'Link');
            var id = String(item.id || '').trim();
            var a = document.createElement('a');
            var icon = document.createElement('span');
            var body = document.createElement('span');
            var title = document.createElement('span');
            var subtitle = document.createElement('span');

            a.className = 'kavstal-contact-widget__card kavstal-contact-widget__card--' + type.toLowerCase();
            a.href = hrefFor(item);
            if (type === 'WhatsApp' || type === 'Telegram') {
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
            }
            icon.className = 'kavstal-contact-widget__icon';
            icon.innerHTML = icons[type] || icons.Email;
            body.className = 'kavstal-contact-widget__body';
            title.className = 'kavstal-contact-widget__title';
            title.textContent = titles[type] || type;
            subtitle.className = 'kavstal-contact-widget__subtitle';
            subtitle.textContent = id;
            body.appendChild(title);
            body.appendChild(subtitle);
            a.appendChild(icon);
            a.appendChild(body);
            return a;
        }

        var config = Array.isArray(window.WAMM_W1_WidgetConfig) ? window.WAMM_W1_WidgetConfig : [];
        config.forEach(function (item, i) {
            var card = makeCard(item);
            card.style.setProperty('--i', i);
            cards.appendChild(card);
        });

        function setOpen(open) {
            root.classList.toggle('is-open', open);
            cards.hidden = !open;
            cards.setAttribute('aria-hidden', open ? 'false' : 'true');
            if ('inert' in cards) cards.inert = !open;
            else if (open) cards.removeAttribute('inert');
            else cards.setAttribute('inert', '');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Закрыть контакты для связи' : 'Открыть контакты для связи');
        }

        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = !root.classList.contains('is-open');
            setOpen(open);
            if (open) {
                var first = cards.querySelector('a');
                if (first) {
                    if (typeof requestAnimationFrame === 'function') {
                        requestAnimationFrame(function () {
                            requestAnimationFrame(function () {
                                if (root.classList.contains('is-open')) first.focus({ preventScroll: true });
                            });
                        });
                    } else {
                        first.focus({ preventScroll: true });
                    }
                }
            } else {
                toggle.focus({ preventScroll: true });
            }
        });

        var closeButton = document.getElementById('kavstalContactWidgetClose');
        if (closeButton) {
            closeButton.addEventListener('click', function (e) {
                e.stopPropagation();
                setOpen(false);
                toggle.focus({ preventScroll: true });
            });
        }

        document.addEventListener('click', function (e) {
            if (!root.contains(e.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && root.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus({ preventScroll: true });
            }
        });
    })();
</script>
