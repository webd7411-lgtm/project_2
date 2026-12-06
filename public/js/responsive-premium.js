/**
 * Ali Cut Peace — Global Premium UI & Responsive Table-to-Card Enhancer
 * 1. Auto-upgrades every page's top heading bar into a sleek hero banner with icon & subtitle.
 * 2. Transforms every data table row into a clean card/box on tablet & mobile without hiding data.
 */
(function () {
    'use strict';

    function pickIconForTitle(text) {
        const t = (text || '').toLowerCase();
        if (t.includes('product')) return 'bi-box-seam-fill';
        if (t.includes('categor')) return 'bi-tags-fill';
        if (t.includes('brand')) return 'bi-award-fill';
        if (t.includes('customer')) return 'bi-people-fill';
        if (t.includes('supplier') || t.includes('vendor')) return 'bi-truck';
        if (t.includes('warehouse') || t.includes('godam')) return 'bi-building-fill';
        if (t.includes('transfer')) return 'bi-arrow-left-right';
        if (t.includes('adjustment')) return 'bi-sliders';
        if (t.includes('sale') || t.includes('pos')) return 'bi-cart-check-fill';
        if (t.includes('purchase') || t.includes('kharidari')) return 'bi-bag-plus-fill';
        if (t.includes('bilty') || t.includes('dispatch')) return 'bi-truck-front-fill';
        if (t.includes('grn') || t.includes('receiving')) return 'bi-box-arrow-in-down';
        if (t.includes('return')) return 'bi-arrow-return-left';
        if (t.includes('profit') || t.includes('loss')) return 'bi-cash-stack';
        if (t.includes('cashbook')) return 'bi-journal-bookmark-fill';
        if (t.includes('expense') || t.includes('kharch')) return 'bi-wallet2';
        if (t.includes('finance') || t.includes('account') || t.includes('payment') || t.includes('statement') || t.includes('ledger')) return 'bi-bank2';
        if (t.includes('stock')) return 'bi-boxes';
        if (t.includes('report') || t.includes('summary')) return 'bi-bar-chart-line-fill';
        if (t.includes('user')) return 'bi-person-badge-fill';
        if (t.includes('role') || t.includes('permission')) return 'bi-shield-lock-fill';
        if (t.includes('setting')) return 'bi-gear-fill';
        if (t.includes('barcode')) return 'bi-upc-scan';
        if (t.includes('dashboard')) return 'bi-grid-1x2-fill';
        return 'bi-stars';
    }

    function enhancePageHero() {
        const pageContent = document.querySelector('#content .page-content');
        if (!pageContent) return;

        // Skip POS screen (uses its own full-bleed layout) or pages that already have a hero
        if (pageContent.querySelector('.pos-container') || pageContent.querySelector('.acp-page-hero')) return;

        // Find the top header flex bar either directly in .page-content or inside its first .container/.container-fluid
        const rootContainer = pageContent.querySelector(':scope > .container-fluid, :scope > .container') || pageContent;
        const headerBar = rootContainer.querySelector(':scope > .d-flex.justify-content-between');
        if (!headerBar) return;

        const heading = headerBar.querySelector('h1, h2, h3, h4, h5');
        if (!heading) return;

        headerBar.classList.add('acp-page-hero');

        // If heading is not already wrapped in an icon-title structure
        if (!heading.closest('.acp-hero-title-wrap')) {
            const titleText = (heading.textContent || '').replace(/\s+/g, ' ').trim();
            const existingIcon = heading.querySelector('i.bi');
            const iconClass = existingIcon ? existingIcon.className.replace(/\btext-\S+/g, '').trim() : pickIconForTitle(titleText);

            if (existingIcon) {
                existingIcon.remove();
            }

            const wrap = document.createElement('div');
            wrap.className = 'acp-hero-title-wrap';

            const iconBox = document.createElement('span');
            iconBox.className = 'acp-hero-icon';
            iconBox.innerHTML = '<i class="' + (iconClass.includes('bi-') ? iconClass : 'bi ' + iconClass) + '"></i>';

            const textCol = document.createElement('div');
            textCol.className = 'min-w-0';

            heading.classList.add('acp-hero-heading');
            heading.classList.remove('mb-0', 'fw-bold');

            const parentOfHeading = heading.parentNode;
            const hasSubtitle = parentOfHeading !== headerBar && parentOfHeading.querySelector('small, p, .text-muted');

            if (hasSubtitle) {
                wrap.appendChild(iconBox);
                parentOfHeading.parentNode.insertBefore(wrap, parentOfHeading);
                wrap.appendChild(parentOfHeading);
            } else {
                const sub = document.createElement('div');
                sub.className = 'acp-hero-subtitle d-none d-sm-block';
                sub.textContent = 'Management & Analytics';

                wrap.appendChild(iconBox);
                textCol.appendChild(heading.cloneNode(true));
                textCol.appendChild(sub);
                wrap.appendChild(textCol);
                heading.replaceWith(wrap);
            }
        }
    }

    function enhanceTable(table) {
        if (!table || table.getAttribute('data-no-card-table') === 'true') return;
        if (table.classList.contains('no-responsive-cards') || table.classList.contains('print-table')) return;

        const theadRow = table.querySelector(':scope > thead > tr:last-child');
        if (!theadRow) return;

        const headers = Array.from(theadRow.querySelectorAll('th, td')).map(function (th) {
            return (th.textContent || '').replace(/\s+/g, ' ').trim();
        });

        if (headers.length === 0) return;
        table.classList.add('responsive-card-table');

        const tbodyRows = table.querySelectorAll(':scope > tbody > tr');
        tbodyRows.forEach(function (tr) {
            const cells = Array.from(tr.children).filter(function (el) {
                return el.tagName === 'TD' || el.tagName === 'TH';
            });

            if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                tr.classList.add('responsive-empty-row');
                cells[0].removeAttribute('data-label');
                return;
            }
            tr.classList.remove('responsive-empty-row');

            let colIdx = 0;
            cells.forEach(function (cell) {
                const span = parseInt(cell.getAttribute('colspan') || '1', 10);
                const label = headers[colIdx] || '';
                cell.setAttribute('data-label', label);

                const lower = label.toLowerCase();
                if (
                    lower === 'action' ||
                    lower === 'actions' ||
                    lower === 'history' ||
                    cell.classList.contains('stock-action-col')
                ) {
                    cell.classList.add('responsive-actions-cell');
                }
                colIdx += isNaN(span) ? 1 : span;
            });
        });

        const tfootRows = table.querySelectorAll(':scope > tfoot > tr');
        tfootRows.forEach(function (tr) {
            const cells = Array.from(tr.children).filter(function (el) {
                return el.tagName === 'TD' || el.tagName === 'TH';
            });
            let colIdx = 0;
            cells.forEach(function (cell) {
                const span = parseInt(cell.getAttribute('colspan') || '1', 10);
                if (span > 1) {
                    cell.setAttribute('data-label', 'Summary');
                } else {
                    cell.setAttribute('data-label', headers[colIdx] || '');
                }
                colIdx += isNaN(span) ? 1 : span;
            });
        });
    }

    function enhanceAllTables(root) {
        const scope = root && root.querySelectorAll ? root : document;
        const tables = scope.querySelectorAll('table.table');
        tables.forEach(enhanceTable);
    }

    document.addEventListener('DOMContentLoaded', function () {
        enhancePageHero();
        enhanceAllTables(document);

        let timer = null;
        const observer = new MutationObserver(function () {
            if (timer) clearTimeout(timer);
            timer = setTimeout(function () {
                enhanceAllTables(document);
            }, 60);
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    });

    window.printUrlInSameTab = function (url) {
        if (!url) return;
        let frame = document.getElementById('acpHiddenPrintFrame');
        if (!frame) {
            frame = document.createElement('iframe');
            frame.id = 'acpHiddenPrintFrame';
            frame.style.position = 'fixed';
            frame.style.right = '0';
            frame.style.bottom = '0';
            frame.style.width = '0';
            frame.style.height = '0';
            frame.style.border = '0';
            frame.style.visibility = 'hidden';
            document.body.appendChild(frame);
        }
        frame.onload = function () {
            try {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            } catch (e) {
                window.location.href = url;
            }
        };
        frame.src = url + (url.indexOf('?') === -1 ? '?iframe_print=1' : '&iframe_print=1');
    };

    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[data-print-inline="true"]');
        if (link && link.href) {
            e.preventDefault();
            window.printUrlInSameTab(link.href);
        }
    });

    window.enhanceResponsiveTables = enhanceAllTables;
})();
