/**
 * Ali Cut Peace — App Shell (Phase 3)
 * --------------------------------------------------------------------------
 * 1. Dark mode toggle (persisted in localStorage, pre-paint init in the layout)
 * 2. Command palette — Ctrl/Cmd + K
 *      • instant page/action search (server-filtered by permission)
 *      • live entity search (products, customers, suppliers, sales)
 *      • full keyboard control, debounced + abortable requests
 *
 * Zero dependencies, no build step.
 */
(function () {
    'use strict';

    var reduceMotion = !!(window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    /* ======================================================================
       1. THEME
       ====================================================================== */
    var root = document.documentElement;
    var THEME_KEY = 'acp-theme';

    function themeButtons() {
        return document.querySelectorAll('[data-acp-theme-toggle]');
    }

    function paintThemeButtons(theme) {
        Array.prototype.forEach.call(themeButtons(), function (btn) {
            var dark = theme === 'dark';
            btn.innerHTML = dark
                ? '<i class="bi bi-sun-fill"></i>'
                : '<i class="bi bi-moon-stars-fill"></i>';
            btn.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
            btn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
            btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
        });
    }

    function applyTheme(theme, persist) {
        if (theme !== 'dark') {
            theme = 'light';
        }

        if (theme === 'dark') {
            root.setAttribute('data-theme', 'dark');
        } else {
            root.removeAttribute('data-theme');
        }

        paintThemeButtons(theme);

        if (persist) {
            try {
                localStorage.setItem(THEME_KEY, theme);
            } catch (e) {
                /* private mode — ignore */
            }
        }
    }

    function currentTheme() {
        return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    applyTheme(currentTheme(), false);

    Array.prototype.forEach.call(themeButtons(), function (btn) {
        btn.addEventListener('click', function () {
            applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
        });
    });

    /* ======================================================================
       2. COMMAND PALETTE
       ====================================================================== */
    var palette = document.getElementById('acpPalette');
    if (!palette) {
        window.ACPTheme = { apply: applyTheme, current: currentTheme };
        return;
    }

    var input = document.getElementById('acpPaletteInput');
    var body = document.getElementById('acpPaletteResults');
    var dataNode = document.getElementById('acpPaletteData');
    var endpoint = palette.getAttribute('data-endpoint') || '';
    var staticGroups = [];

    try {
        staticGroups = JSON.parse((dataNode && dataNode.textContent) || '[]') || [];
    } catch (e) {
        staticGroups = [];
    }

    var renderedItems = [];
    var activeIndex = 0;
    var requestController = null;
    var debounceTimer = null;
    var lastLive = null;

    function isOpen() {
        return !palette.hidden;
    }

    function openPalette() {
        palette.hidden = false;
        document.body.classList.add('acp-palette-open');

        if (input) {
            input.value = '';
            input.focus();
            input.setSelectionRange(0, 0);
        }

        render('', null);
    }

    function closePalette() {
        if (palette.hidden) return;

        palette.hidden = true;
        document.body.classList.remove('acp-palette-open');

        if (requestController) {
            requestController.abort();
            requestController = null;
        }

        window.clearTimeout(debounceTimer);
        lastLive = null;
    }

    function score(item, query) {
        if (!query) return 1;

        var q = query.toLowerCase();
        var label = (item.label || '').toLowerCase();
        var group = (item.group || '').toLowerCase();
        var keywords = (item.keywords || '').toLowerCase();

        if (label === q) return 100;
        if (label.indexOf(q) === 0) return 80;
        if (group.indexOf(q) === 0) return 55;
        if (label.indexOf(q) !== -1) return 45;
        if (keywords.indexOf(q) !== -1) return 30;

        // every character of the query appears in order (fuzzy "ps" → "POS Sale")
        var haystack = label + ' ' + keywords;
        var pos = 0;
        for (var i = 0; i < q.length; i++) {
            pos = haystack.indexOf(q.charAt(i), pos);
            if (pos === -1) return 0;
            pos++;
        }

        return 12;
    }

    function filterStatic(query) {
        var result = [];

        staticGroups.forEach(function (group) {
            var hits = (group.items || [])
                .map(function (item) {
                    return { item: item, s: score(item, query) };
                })
                .filter(function (entry) { return entry.s > 0; })
                .sort(function (a, b) { return b.s - a.s; })
                .slice(0, query ? 8 : 20)
                .map(function (entry) {
                    return Object.assign({}, entry.item, { group: group.label });
                });

            if (hits.length) {
                result.push({ label: group.label, items: hits });
            }
        });

        return result;
    }

    function itemNode(item, index) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'acp-palette-item' + (index === activeIndex ? ' is-active' : '');
        btn.setAttribute('role', 'option');
        btn.setAttribute('aria-selected', index === activeIndex ? 'true' : 'false');
        btn.dataset.index = String(index);

        var icon = document.createElement('span');
        icon.className = 'acp-palette-icon';
        icon.innerHTML = '<i class="bi ' + (item.icon || 'bi-dot') + '"></i>';

        var text = document.createElement('span');
        text.className = 'acp-palette-text';

        var title = document.createElement('span');
        title.className = 'acp-palette-title';
        title.textContent = item.label || item.title || '';

        text.appendChild(title);

        var sub = item.subtitle || item.hint || '';
        if (sub) {
            var subEl = document.createElement('span');
            subEl.className = 'acp-palette-sub';
            subEl.textContent = sub;
            text.appendChild(subEl);
        }

        var enter = document.createElement('span');
        enter.className = 'acp-palette-enter';
        enter.innerHTML = '<i class="bi bi-arrow-return-left"></i>';

        btn.appendChild(icon);
        btn.appendChild(text);
        btn.appendChild(enter);

        btn.addEventListener('click', function () {
            if (item.url) {
                window.location.href = item.url;
            }
        });

        btn.addEventListener('mouseenter', function () {
            setActive(index, false);
        });

        return btn;
    }

    function render(query, liveGroups) {
        var groups = filterStatic(query);

        if (liveGroups && liveGroups.length) {
            groups = groups.concat(liveGroups);
        }

        body.innerHTML = '';
        renderedItems = [];
        activeIndex = 0;

        if (!groups.length) {
            var empty = document.createElement('div');
            empty.className = 'acp-palette-empty';
            empty.innerHTML = '<i class="bi bi-search"></i>' +
                'Koi nateeja nahi mila. Doosre lafz try karein.';
            body.appendChild(empty);
            return;
        }

        groups.forEach(function (group) {
            var heading = document.createElement('div');
            heading.className = 'acp-palette-group-title';
            heading.innerHTML = '<i class="bi ' + (group.icon || 'bi-collection') + '"></i> ' + group.label;
            body.appendChild(heading);

            group.items.forEach(function (item) {
                var index = renderedItems.length;
                renderedItems.push(item);
                body.appendChild(itemNode(item, index));
            });
        });

        setActive(0, true);
    }

    function setActive(index, scroll) {
        if (!renderedItems.length) return;

        activeIndex = Math.max(0, Math.min(index, renderedItems.length - 1));

        var nodes = body.querySelectorAll('.acp-palette-item');
        Array.prototype.forEach.call(nodes, function (node, i) {
            var on = i === activeIndex;
            node.classList.toggle('is-active', on);
            node.setAttribute('aria-selected', on ? 'true' : 'false');

            if (on && scroll) {
                node.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    function spinnerRow() {
        var row = document.createElement('div');
        row.className = 'acp-palette-group-title';
        row.innerHTML = '<span class="acp-palette-spinner"></span> Searching records…';
        body.appendChild(row);
    }

    function liveSearch(query) {
        if (!endpoint || query.length < 2) {
            lastLive = null;
            render(query, null);
            return;
        }

        if (requestController) {
            requestController.abort();
        }

        requestController = window.AbortController ? new AbortController() : null;

        // Keep local results visible while the request is in flight.
        render(query, lastLive);
        spinnerRow();

        var url = endpoint + (endpoint.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(query);

        fetch(url, {
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: requestController ? requestController.signal : undefined
        })
            .then(function (res) {
                if (!res.ok) throw new Error('search failed');
                return res.json();
            })
            .then(function (data) {
                if (input.value.trim() !== query) return;

                lastLive = (data && data.groups) || [];
                render(query, lastLive);
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                lastLive = null;
                render(query, null);
            });
    }

    if (input) {
        input.addEventListener('input', function () {
            var query = input.value.trim();

            window.clearTimeout(debounceTimer);
            lastLive = null;

            // Instant local feedback
            render(query, null);

            debounceTimer = window.setTimeout(function () {
                liveSearch(query);
            }, 220);
        });

        input.addEventListener('keydown', function (event) {
            switch (event.key) {
                case 'ArrowDown':
                    event.preventDefault();
                    setActive(activeIndex + 1, true);
                    break;

                case 'ArrowUp':
                    event.preventDefault();
                    setActive(activeIndex - 1, true);
                    break;

                case 'Enter':
                    event.preventDefault();
                    var item = renderedItems[activeIndex];
                    if (item && item.url) {
                        window.location.href = item.url;
                    }
                    break;

                case 'Escape':
                    event.preventDefault();
                    closePalette();
                    break;
            }
        });
    }

    Array.prototype.forEach.call(
        palette.querySelectorAll('[data-acp-palette-close]'),
        function (el) {
            el.addEventListener('click', closePalette);
        }
    );

    Array.prototype.forEach.call(
        document.querySelectorAll('[data-acp-palette-open]'),
        function (el) {
            el.addEventListener('click', function (event) {
                event.preventDefault();
                openPalette();
            });
        }
    );

    document.addEventListener('keydown', function (event) {
        var isK = (event.key || '').toLowerCase() === 'k';

        if (isK && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            if (isOpen()) {
                closePalette();
            } else {
                openPalette();
            }
            return;
        }

        if (event.key === 'Escape' && isOpen()) {
            closePalette();
        }
    });

    window.ACPTheme = { apply: applyTheme, current: currentTheme };
    window.ACPPalette = { open: openPalette, close: closePalette };
})();
