document.addEventListener('DOMContentLoaded', function () {
    // Mobile Sidebar Drawer Toggle & Backdrop
    var sidebarCollapse = document.getElementById('sidebarCollapse');
    var sidebarClose = document.getElementById('sidebarClose');
    var sidebarBackdrop = document.getElementById('sidebarBackdrop');
    var sidebar = document.getElementById('sidebar');

    function openMobileSidebar() {
        if (sidebar) sidebar.classList.add('active');
        if (sidebarBackdrop) sidebarBackdrop.classList.add('active');
        document.body.classList.add('sidebar-open');
    }

    function closeMobileSidebar() {
        if (sidebar) sidebar.classList.remove('active');
        if (sidebarBackdrop) sidebarBackdrop.classList.remove('active');
        document.body.classList.remove('sidebar-open');
    }

    if (sidebarCollapse) {
        sidebarCollapse.addEventListener('click', function (e) {
            e.stopPropagation();
            if (sidebar && sidebar.classList.contains('active')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function (e) {
            e.preventDefault();
            closeMobileSidebar();
        });
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', function () {
            closeMobileSidebar();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeMobileSidebar();
            document.querySelectorAll('.top-navbar .dropdown-menu.show').forEach(function (menu) {
                menu.classList.remove('show');
            });
        }
    });

    // Top Navbar Dropdown Hover & Click Handler with Graceful Buffer
    var dropdownTimeouts = {};

    document.querySelectorAll('.top-navbar .dropdown, .top-navbar .nav-item.dropdown').forEach(function (dropdown, idx) {
        var menu = dropdown.querySelector('.dropdown-menu');
        var toggle = dropdown.querySelector('.dropdown-toggle');
        if (!menu || !toggle) return;

        var id = 'dd_' + idx;

        // Desktop Hover with generous buffer so menu never snaps shut while moving cursor
        dropdown.addEventListener('mouseenter', function () {
            if (window.innerWidth >= 992) {
                if (dropdownTimeouts[id]) {
                    clearTimeout(dropdownTimeouts[id]);
                    delete dropdownTimeouts[id];
                }
                // Close other open dropdowns
                document.querySelectorAll('.top-navbar .dropdown-menu.show').forEach(function (otherMenu) {
                    if (otherMenu !== menu) {
                        otherMenu.classList.remove('show');
                        var otherToggle = otherMenu.parentElement.querySelector('.dropdown-toggle');
                        if (otherToggle) otherToggle.setAttribute('aria-expanded', 'false');
                    }
                });
                menu.classList.add('show');
                toggle.setAttribute('aria-expanded', 'true');
            }
        });

        dropdown.addEventListener('mouseleave', function () {
            if (window.innerWidth >= 992) {
                dropdownTimeouts[id] = setTimeout(function () {
                    menu.classList.remove('show');
                    toggle.setAttribute('aria-expanded', 'false');
                }, 250); // 250ms buffer gives user ample time to reach any menu item
            }
        });

        // Click toggle support
        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var isOpen = menu.classList.contains('show');

            // Close other open menus
            document.querySelectorAll('.top-navbar .dropdown-menu.show').forEach(function (otherMenu) {
                if (otherMenu !== menu) {
                    otherMenu.classList.remove('show');
                    var otherToggle = otherMenu.parentElement.querySelector('.dropdown-toggle');
                    if (otherToggle) otherToggle.setAttribute('aria-expanded', 'false');
                }
            });

            if (isOpen) {
                menu.classList.remove('show');
                toggle.setAttribute('aria-expanded', 'false');
            } else {
                menu.classList.add('show');
                toggle.setAttribute('aria-expanded', 'true');
            }
        });
    });

    // Close top navbar dropdowns when clicking outside
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.top-navbar .dropdown') && !e.target.closest('.top-navbar .nav-item.dropdown')) {
            document.querySelectorAll('.top-navbar .dropdown-menu.show').forEach(function (menu) {
                menu.classList.remove('show');
                var prevToggle = menu.parentElement.querySelector('.dropdown-toggle');
                if (prevToggle) prevToggle.setAttribute('aria-expanded', 'false');
            });
        }
    });

    // Close mobile sidebar on navigating via links
    if (sidebar) {
        sidebar.querySelectorAll('a:not(.dropdown-toggle):not([href="#"])').forEach(function (link) {
            link.addEventListener('click', function () {
                closeMobileSidebar();
            });
        });
    }

    // Sidebar dropdown toggle
    document.querySelectorAll('.sidebar-dropdown > a').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            var parent = this.parentElement;
            var submenu = parent.querySelector('ul');
            if (submenu) {
                var expanded = this.getAttribute('aria-expanded') === 'true';
                this.setAttribute('aria-expanded', !expanded);
                if (submenu.style.display === 'block') {
                    submenu.style.display = 'none';
                } else {
                    submenu.style.display = 'block';
                }
            }
        });
    });

    // Confirm dialogs
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.getAttribute('data-confirm') || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // Form submit spinner
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = this.querySelector('[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';
            }
        });
    });

    // Responsive Table-to-Box data-label injector
    function initResponsiveTables() {
        document.querySelectorAll('table:not(.table-no-card)').forEach(function (table) {
            var thElements = table.querySelectorAll('thead th');
            if (thElements.length === 0) return;

            var headers = [];
            thElements.forEach(function (th) {
                var txt = th.textContent.trim().replace(/\s+/g, ' ');
                headers.push(txt);
            });

            table.querySelectorAll('tbody tr').forEach(function (tr) {
                var tdElements = tr.querySelectorAll('td');
                tdElements.forEach(function (td, idx) {
                    if (headers[idx] && !td.getAttribute('data-label')) {
                        td.setAttribute('data-label', headers[idx]);
                    }
                });
            });
        });
    }

    // Run table label injection immediately
    initResponsiveTables();

    // DataTables initialization
    if (window.$ && $.fn && $.fn.DataTable) {
        document.querySelectorAll('.datatable').forEach(function (table) {
            if (!$.fn.dataTable.isDataTable(table)) {
                var dt = $(table).DataTable({
                    pageLength: 25,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                    language: { search: 'Search:' },
                    autoWidth: false
                });

                dt.on('draw.dt', function () {
                    initResponsiveTables();
                });
            }
        });

        $(document).on('draw.dt', function () {
            initResponsiveTables();
        });
    }

    // Re-check table labels on resize
    window.addEventListener('resize', initResponsiveTables);

    // ========================================================================
    // 1. NUMBER COMMA FORMATTING SYSTEM (Auto-format 1000 → 1,000 everywhere)
    // ========================================================================

    // Format a number with commas
    function formatNumber(num) {
        if (num === '' || num === null || num === undefined) return '';
        var n = String(num).replace(/[^0-9.-]/g, '');
        var parts = n.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return parts.join('.');
    }

    // Remove commas from a formatted number string
    function unformatNumber(str) {
        if (str === '' || str === null || str === undefined) return '';
        return String(str).replace(/,/g, '');
    }

    // Auto-format number inputs on typing
    function initNumberInputs() {
        document.querySelectorAll('input[type="number"], input[data-number], input.auto-number, input[name*="price"], input[name*="amount"], input[name*="balance"], input[name*="total"], input[name*="discount"], input[name*="tax"], input[name*="paid"], input[name*="due"], input[name*="quantity"], input[name*="qty"], input[name*="opening_balance"], input[name*="credit_limit"], input[name*="weight"]').forEach(function (input) {
            // Skip if already initialized
            if (input.classList.contains('number-init')) return;
            input.classList.add('number-init');

            // On focus: remove commas for easy editing
            input.addEventListener('focus', function () {
                this.value = unformatNumber(this.value);
            });

            // On input: add commas while typing
            input.addEventListener('input', function () {
                var val = this.value;
                // Allow only numbers, dots, minus, commas
                var cleaned = val.replace(/[^0-9.,-]/g, '');
                // Format with commas but keep cursor position roughly
                this.value = formatNumber(cleaned);
            });

            // On blur: final clean format
            input.addEventListener('blur', function () {
                if (this.value !== '') {
                    var num = parseFloat(unformatNumber(this.value));
                    if (!isNaN(num)) {
                        this.value = formatNumber(num.toFixed(2));
                    }
                }
            });
        });
    }

    // Format all displayed numbers on page (spans, divs, tds with .auto-number or data-number)
    function initDisplayNumbers() {
        document.querySelectorAll('.auto-number, [data-number]').forEach(function (el) {
            if (el.classList.contains('number-formatted')) return;
            var text = el.textContent.trim();
            var num = parseFloat(unformatNumber(text));
            if (!isNaN(num) && text !== '' && text !== '-') {
                el.textContent = formatNumber(num.toFixed(2));
                el.classList.add('number-formatted');
            }
        });
    }

    // Strip commas from all number inputs before form submission
    function initFormCleanup() {
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                form.querySelectorAll('input[type="number"], input[data-number], input.auto-number, input[name*="price"], input[name*="amount"], input[name*="balance"], input[name*="total"], input[name*="discount"], input[name*="tax"], input[name*="paid"], input[name*="due"], input[name*="quantity"], input[name*="qty"], input[name*="opening_balance"], input[name*="credit_limit"], input[name*="weight"]').forEach(function (input) {
                    input.value = unformatNumber(input.value);
                });
            });
        });
    }

    // Initialize number formatting
    initNumberInputs();
    initDisplayNumbers();
    initFormCleanup();

    // Re-initialize on AJAX/Dynamic content loaded (DataTables draw, etc.)
    document.addEventListener('ajaxComplete', function () {
        initNumberInputs();
        initDisplayNumbers();
    });

    // ========================================================================
    // 2. HIGH-CLASS ANIMATIONS
    // ========================================================================

    // Page entrance animation
    var pageContent = document.getElementById('content') || document.querySelector('.page-content');
    if (pageContent) {
        pageContent.style.opacity = '0';
        pageContent.style.transform = 'translateY(20px)';
        pageContent.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        requestAnimationFrame(function () {
            pageContent.style.opacity = '1';
            pageContent.style.transform = 'translateY(0)';
        });
    }

    // Card hover lift effect (CSS handles most, JS adds active class on click)
    document.querySelectorAll('.card').forEach(function (card) {
        card.addEventListener('mouseenter', function () {
            this.style.transform = 'translateY(-4px)';
            this.style.boxShadow = 'var(--shadow-xl)';
            this.style.transition = 'var(--transition)';
        });
        card.addEventListener('mouseleave', function () {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '';
        });
    });

    // Toast notification system (auto-remove after 4 seconds)
    function showToast(message, type) {
        type = type || 'success';
        var colors = {
            success: 'bg-success text-white',
            error: 'bg-danger text-white',
            warning: 'bg-warning text-dark',
            info: 'bg-info text-dark'
        };
        var icons = {
            success: 'bi-check-circle',
            error: 'bi-exclamation-triangle',
            warning: 'bi-info-circle',
            info: 'bi-bell'
        };

        var toast = document.createElement('div');
        toast.className = 'toast align-items-center text-white border-0 shadow-lg position-fixed bottom-0 end-0 m-3';
        toast.style.zIndex = '9999';
        toast.style.minWidth = '300px';
        toast.style.animation = 'slideInUp 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
        toast.innerHTML = '<div class="d-flex"><div class="toast-body ' + colors[type] + ' py-3 px-4 rounded-3"><i class="bi ' + icons[type] + ' me-2"></i>' + message + '</div></div>';
        document.body.appendChild(toast);

        var bsToast = new bootstrap.Toast(toast, { autohide: true, delay: 4000 });
        bsToast.show();

        toast.addEventListener('hidden.bs.toast', function () { toast.remove(); });
    }

    // Expose showToast globally
    window.showToast = showToast;

    // Convert existing Bootstrap alerts to toasts optionally (keep as-is for now)
    // Skeleton loader toggle helper
    window.toggleSkeleton = function (selector, show) {
        document.querySelectorAll(selector).forEach(function (el) {
            if (show) {
                el.classList.add('skeleton');
                el.style.opacity = '0.6';
            } else {
                el.classList.remove('skeleton');
                el.style.opacity = '1';
            }
        });
    };
});
