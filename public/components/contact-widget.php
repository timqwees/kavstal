<?php
// Самостоятельный виджет связи без внешних зависимостей.
?>
<div class="kavstal-contact-widget" data-color="#db0d15" data-size="medium" data-position="bottom-right"
    data-theme="auto" data-show-on="all" id="kavstalContactWidget">
    <button type="button" class="kavstal-contact-widget__toggle" id="kavstalContactWidgetToggle"
        aria-expanded="false" aria-controls="kavstalContactWidgetCards" aria-label="Открыть контакты для связи"
        title="Связаться">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
        </svg>
        <span class="kavstal-contact-widget__sr">Связаться</span>
    </button>

    <div class="kavstal-contact-widget__cards" id="kavstalContactWidgetCards" hidden></div>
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

    .kavstal-contact-widget {
        position: fixed;
        right: max(16px, env(safe-area-inset-right));
        bottom: max(16px, env(safe-area-inset-bottom));
        z-index: 2147483000;
        font-family: inherit;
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
        width: 58px;
        height: 58px;
        border: 0;
        border-radius: 999px;
        background: var(--kavstal-contact-color, #db0d15);
        color: #fff;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 12px 30px rgba(0, 0, 0, .22);
        transition: transform .15s ease, box-shadow .15s ease;
    }

    .kavstal-contact-widget[data-size="small"] .kavstal-contact-widget__toggle { width: 48px; height: 48px; }
    .kavstal-contact-widget[data-size="small"] .kavstal-contact-widget__toggle svg { width: 20px; height: 20px; }
    .kavstal-contact-widget[data-size="large"] .kavstal-contact-widget__toggle { width: 68px; height: 68px; }
    .kavstal-contact-widget[data-size="large"] .kavstal-contact-widget__toggle svg { width: 28px; height: 28px; }

    .kavstal-contact-widget__toggle:hover,
    .kavstal-contact-widget__toggle:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 16px 34px rgba(0, 0, 0, .28);
        outline: 3px solid rgba(219, 13, 21, .25);
        outline-offset: 3px;
    }

    .kavstal-contact-widget__cards {
        position: absolute;
        right: 0;
        bottom: 72px;
        width: min(330px, calc(100vw - 32px));
        display: grid;
        gap: 10px;
        max-height: calc(100vh - 120px);
        overflow: auto;
        padding: 2px;
    }

    .kavstal-contact-widget__cards[hidden] { display: none !important; }

    .kavstal-contact-widget__card {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 64px;
        padding: 12px 14px;
        border-radius: 16px;
        border: 1px solid rgba(17, 24, 39, .10);
        background: #fff;
        color: #111827;
        text-decoration: none;
        box-shadow: 0 14px 34px rgba(0, 0, 0, .14);
        transition: transform .12s ease, border-color .12s ease;
    }

    .kavstal-contact-widget__card:hover,
    .kavstal-contact-widget__card:focus-visible {
        transform: translateX(-2px);
        border-color: rgba(219, 13, 21, .45);
        outline: 0;
    }

    .kavstal-contact-widget__icon {
        width: 40px;
        height: 40px;
        flex: 0 0 40px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        background: var(--kavstal-contact-color, #db0d15);
    }

    .kavstal-contact-widget__icon svg { width: 20px; height: 20px; fill: currentColor; stroke: currentColor; }
    .kavstal-contact-widget__body { min-width: 0; display: flex; flex-direction: column; }
    .kavstal-contact-widget__title { font-weight: 700; font-size: 14px; line-height: 1.25; }
    .kavstal-contact-widget__subtitle { font-size: 12px; color: #6b7280; overflow-wrap: anywhere; margin-top: 3px; }

    .kavstal-contact-widget__card--telegram .kavstal-contact-widget__icon { background: #229ED9; }
    .kavstal-contact-widget__card--email .kavstal-contact-widget__icon { background: #111827; }
    .kavstal-contact-widget__card--whatsapp .kavstal-contact-widget__icon { background: #25D366; }
    .kavstal-contact-widget__card--phone .kavstal-contact-widget__icon { background: var(--kavstal-contact-color, #db0d15); }

    @media (prefers-color-scheme: dark) {
        .kavstal-contact-widget[data-theme="auto"] .kavstal-contact-widget__card { background: #111827; color: #f9fafb; border-color: rgba(255,255,255,.12); }
        .kavstal-contact-widget[data-theme="auto"] .kavstal-contact-widget__subtitle { color: #9ca3af; }
    }

    @media (max-width: 480px) {
        .kavstal-contact-widget { right: 12px; bottom: 12px; }
        .kavstal-contact-widget__cards { width: calc(100vw - 24px); bottom: 68px; }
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

        // Убираем прежний внешний виджет (Chatwoot/Woot/WAMM), чтобы он не перекрывал кнопку.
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
        config.forEach(function (item) { cards.appendChild(makeCard(item)); });

        function setOpen(open) {
            cards.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Закрыть контакты для связи' : 'Открыть контакты для связи');
        }

        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            setOpen(cards.hidden);
            if (!cards.hidden) {
                var first = cards.querySelector('a');
                if (first) first.focus({ preventScroll: true });
            } else {
                toggle.focus({ preventScroll: true });
            }
        });

        document.addEventListener('click', function (e) {
            if (!root.contains(e.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !cards.hidden) {
                setOpen(false);
                toggle.focus({ preventScroll: true });
            }
        });
    })();
</script>
