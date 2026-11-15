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
});
