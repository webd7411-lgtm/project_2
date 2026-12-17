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

    function classifyHeader(label) {
        const l = (label || '').toLowerCase();
        if (!l) return null;
        if (/\b(cash\s*in|credit|paid|received|wasooli|profit|income|deposit|in\s*\(\+\)|recovery)\b/i.test(l)) return 'in';
        if (/\b(cash\s*out|debit|due|unpaid|remaining|adaigi|expense|loss|damaged|short|out\s*\(-\)|payable)\b/i.test(l)) return 'out';
        if (/\b(grand\s*total|net\s*total|total\s*amount|closing|balance|sub\s*total|total)\b/i.test(l)) return 'total';
        if (/\b(discount|partial|pending|tax|alert|min\s*stock|transit)\b/i.test(l)) return 'warn';
        if (/\b(inv|invoice|voucher|bilty|grn|sku|barcode|ref|code|#)\b/i.test(l) || l === 'id') return 'id';
        if (/\b(qty|quantity|stock|items?|pieces?|pcs|thaan|meters?|yards?|suits?)\b/i.test(l)) return 'qty';
        return null;
    }

    function isZeroOrEmpty(text) {
        const cleaned = (text || '').replace(/[rs.,\s\-–—+()\/]/gi, '').trim();
        return cleaned === '' || /^0+$/.test(cleaned);
    }

    function detectRowTone(tr) {
        if (tr.classList.contains('table-danger')) return 'danger';
        if (tr.classList.contains('table-success')) return 'success';
        if (tr.classList.contains('table-warning')) return 'warning';
        if (tr.classList.contains('table-info')) return 'info';

        const badges = tr.querySelectorAll('.badge');
        for (let i = 0; i < badges.length; i++) {
            const cls = badges[i].className || '';
            const txt = (badges[i].textContent || '').toLowerCase();
            if (/\bbg-danger\b|badge-soft-danger/.test(cls) || /\b(unpaid|overdue|cancelled|out of stock|rejected)\b/.test(txt)) return 'danger';
            if (/\bbg-warning\b|badge-soft-warning/.test(cls) || /\b(partial|pending|low stock|in transit|draft)\b/.test(txt)) return 'warning';
            if (/\bbg-success\b|badge-soft-success/.test(cls) || /\b(paid|completed|received|active|in stock|cleared)\b/.test(txt)) return 'success';
        }
        return null;
    }

    function enhanceTable(table) {
        if (!table) return;
        if (table.classList.contains('print-table')) return;

        // Compact non-card tables (e.g. P&L financial summary statements)
        if (
            table.getAttribute('data-no-card-table') === 'true' ||
            table.classList.contains('no-responsive-cards') ||
            table.classList.contains('table-no-card')
        ) {
            table.classList.add('acp-compact-table');
            return;
        }

        // Cashbook register uses its own custom 2-column grid areas
        if (table.classList.contains('cashbook-register-table')) {
            const cbRows = table.querySelectorAll(':scope > tbody > tr:not(.cashbook-empty-row):not(.table-secondary)');
            cbRows.forEach(function (tr) {
                const cells = Array.from(tr.children);
                if (cells[6] && !isZeroOrEmpty(cells[6].textContent)) {
                    cells[6].classList.add('acp-cell-positive');
                    tr.classList.add('acp-row-success');
                }
                if (cells[7] && !isZeroOrEmpty(cells[7].textContent)) {
                    cells[7].classList.add('acp-cell-negative');
                    if (!tr.classList.contains('acp-row-success')) tr.classList.add('acp-row-danger');
                }
                if (cells[8]) cells[8].classList.add('acp-cell-total');
            });
            return;
        }

        const theadRow = table.querySelector(':scope > thead > tr:last-child');
        if (!theadRow) {
            // Key-value info table (e.g. sales/show, customers/show, suppliers/show, bilties/show)
            table.classList.add('acp-kv-table');
            return;
        }

        const headerCells = Array.from(theadRow.querySelectorAll('th, td'));
        const headers = headerCells.map(function (th) {
            return (th.textContent || '').replace(/\s+/g, ' ').trim();
        });

        if (headers.length === 0) return;
        table.classList.add('responsive-card-table');

        // Detect editable form line-item tables (Purchases, GRN, Products variants, Returns)
        const isFormTable = !!table.querySelector(':scope > tbody input:not([type="hidden"]):not([type="checkbox"]), :scope > tbody select');
        table.classList.toggle('acp-form-table', isFormTable);

        const headerTypes = headers.map(classifyHeader);
        headerCells.forEach(function (th, idx) {
            const t = headerTypes[idx];
            th.classList.remove('acp-col-in', 'acp-col-out', 'acp-col-total', 'acp-col-warn', 'acp-col-id', 'acp-col-qty');
            if (t) th.classList.add('acp-col-' + t);
        });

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

            // Apply semantic row status accent
            tr.classList.remove('acp-row-success', 'acp-row-danger', 'acp-row-warning', 'acp-row-info');
            const tone = detectRowTone(tr);
            if (tone) tr.classList.add('acp-row-' + tone);

            let colIdx = 0;
            let primaryAssigned = false;

            cells.forEach(function (cell) {
                const span = parseInt(cell.getAttribute('colspan') || '1', 10);
                const label = headers[colIdx] || '';
                const colType = headerTypes[colIdx] || null;
                cell.setAttribute('data-label', label);

                const lower = label.toLowerCase();
                const isAction = (
                    lower === 'action' ||
                    lower === 'actions' ||
                    lower === 'history' ||
                    cell.classList.contains('stock-action-col')
                );

                cell.classList.toggle(
                    'responsive-full-cell',
                    /\b(description|address|particulars?|narration|remarks?|reason|notes?|product|item)\b/i.test(lower)
                );

                if (isAction) {
                    cell.classList.add('responsive-actions-cell');
                }

                // Assign primary header styling on mobile card to first key identifier column
                cell.classList.remove('acp-card-primary');
                if (
                    !primaryAssigned &&
                    !isAction &&
                    lower !== '#' &&
                    lower !== 'sr' &&
                    lower !== 'sr.' &&
                    lower !== 's.no' &&
                    !cell.querySelector('input[type="checkbox"]')
                ) {
                    if (
                        /\b(name|product|customer|supplier|vendor|account|invoice|voucher|bilty|grn|title|warehouse|category|brand|user|role)\b/i.test(lower) ||
                        colIdx === 0 ||
                        colIdx === 1
                    ) {
                        cell.classList.add('acp-card-primary');
                        primaryAssigned = true;
                    }
                }

                // Semantic cell coloring (skip empty/zero for positive/negative so 0 doesn't look alarming)
                cell.classList.remove(
                    'acp-cell-positive',
                    'acp-cell-negative',
                    'acp-cell-total',
                    'acp-cell-warning',
                    'acp-cell-id',
                    'acp-cell-qty'
                );

                const rawText = (cell.textContent || '').trim();
                const hasFormControl = !!cell.querySelector('input, select, textarea');
                if (!hasFormControl && !isAction && colType) {
                    if (colType === 'in' && !isZeroOrEmpty(rawText)) {
                        cell.classList.add('acp-cell-positive');
                    } else if (colType === 'out' && !isZeroOrEmpty(rawText)) {
                        cell.classList.add('acp-cell-negative');
                    } else if (colType === 'total' && !isZeroOrEmpty(rawText)) {
                        cell.classList.add('acp-cell-total');
                    } else if (colType === 'warn' && !isZeroOrEmpty(rawText)) {
                        cell.classList.add('acp-cell-warning');
                    } else if (colType === 'id' && rawText !== '' && rawText !== '-') {
                        cell.classList.add('acp-cell-id');
                    } else if (colType === 'qty' && rawText !== '' && rawText !== '-') {
                        cell.classList.add('acp-cell-qty');
                    }
                }

                colIdx += isNaN(span) ? 1 : span;
            });

            // Fallback row tone from cash-in / cash-out cells when no status badge exists
            if (!tone) {
                const hasPos = !!tr.querySelector(':scope > td.acp-cell-positive');
                const hasNeg = !!tr.querySelector(':scope > td.acp-cell-negative');
                if (hasPos && !hasNeg) tr.classList.add('acp-row-success');
                else if (hasNeg && !hasPos) tr.classList.add('acp-row-danger');
            }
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
                    cell.classList.add('responsive-full-cell');
                } else {
                    cell.setAttribute('data-label', headers[colIdx] || '');
                    cell.classList.remove('responsive-full-cell');
                }
                colIdx += isNaN(span) ? 1 : span;
            });
        });
    }

    function enhanceAllTables(root) {
        const scope = root && root.querySelectorAll ? root : document;
        const tables = scope.querySelectorAll('table.table, table.datatable, table.table-custom');
        tables.forEach(enhanceTable);
    }

    function initMobilePosBar() {
        const cartSection = document.getElementById('posCartSection');
        const countEl = document.getElementById('cartItemCount');
        const totalEl = document.getElementById('grandTotal');
        if (!cartSection || !countEl || !totalEl) return;
        if (document.getElementById('acpMobilePosBar')) return;

        const bar = document.createElement('div');
        bar.id = 'acpMobilePosBar';
        bar.className = 'acp-mobile-pos-bar';
        bar.innerHTML =
            '<div class="acp-pos-bar-meta">' +
                '<span class="acp-pos-bar-count" id="acpPosBarCount">0 Items</span>' +
                '<span class="acp-pos-bar-total">Rs. <span id="acpPosBarTotal">0.00</span></span>' +
            '</div>' +
            '<button type="button" class="acp-pos-bar-btn" id="acpPosBarJump">' +
                '<i class="bi bi-cart-check-fill"></i><span>View Cart</span>' +
            '</button>';
        document.body.appendChild(bar);

        const barCount = document.getElementById('acpPosBarCount');
        const barTotal = document.getElementById('acpPosBarTotal');
        const jumpBtn = document.getElementById('acpPosBarJump');

        function syncBar() {
            if (barCount) barCount.textContent = (countEl.textContent || '0 Items').trim();
            if (barTotal) barTotal.textContent = (totalEl.textContent || '0.00').trim();
        }
        syncBar();

        const syncObserver = new MutationObserver(syncBar);
        syncObserver.observe(countEl, { childList: true, characterData: true, subtree: true });
        syncObserver.observe(totalEl, { childList: true, characterData: true, subtree: true });

        if (jumpBtn) {
            jumpBtn.addEventListener('click', function () {
                cartSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }

        if ('IntersectionObserver' in window) {
            const visObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    bar.classList.toggle('acp-hidden', entry.isIntersecting);
                });
            }, { threshold: 0.15 });
            visObserver.observe(cartSection);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        enhancePageHero();
        enhanceAllTables(document);
        initMobilePosBar();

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
