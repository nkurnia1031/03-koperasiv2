(function () {
    'use strict';

    function initializeHrisShell() {
        var body = document.body;
        if (!body || !body.classList.contains('hris-workspace')) {
            return;
        }

        var sidebar = document.getElementById('accordionSidebar');
        var topToggle = document.getElementById('sidebarToggleTop');
        var menuButton = document.getElementById('hrisMobileMenuButton');
        var backdrop = document.getElementById('hrisDrawerBackdrop');
        var mobileQuery = window.matchMedia('(max-width: 991.98px)');
        var lastTrigger = null;

        if (!sidebar || !topToggle || !menuButton || !backdrop) {
            return;
        }

        var sidebarScrollContent = sidebar.querySelector('.ss-content');
        if (sidebarScrollContent) {
            sidebarScrollContent.setAttribute('tabindex', '0');
            sidebarScrollContent.setAttribute('role', 'region');
            sidebarScrollContent.setAttribute('aria-label', 'Daftar menu HRIS');
        }

        function setSidebarAccessibility(expanded) {
            var isHidden = mobileQuery.matches && !expanded;
            sidebar.setAttribute('aria-hidden', isHidden ? 'true' : 'false');
            if (isHidden) {
                sidebar.setAttribute('inert', '');
            } else {
                sidebar.removeAttribute('inert');
            }
        }

        function setExpanded(expanded) {
            topToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            menuButton.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            setSidebarAccessibility(expanded);
            backdrop.hidden = !expanded;
        }

        function setDrawer(open, trigger, restoreFocus) {
            if (!mobileQuery.matches) {
                setExpanded(false);
                return;
            }

            if (open) {
                lastTrigger = trigger || document.activeElement;
            }

            body.classList.toggle('hris-drawer-open', open);
            setExpanded(open);

            if (open) {
                if (sidebarScrollContent) sidebarScrollContent.scrollTop = 0;
                var firstLink = sidebar.querySelector('.hris-sidebar-menu .ss-content a[href], .hris-sidebar-menu .ss-content button:not([disabled])')
                    || sidebar.querySelector('a[href], button:not([disabled])');
                if (firstLink) {
                    // Keep the menu list at its start while its brand header remains fixed.
                    window.setTimeout(function () {
                        try {
                            firstLink.focus({ preventScroll: true });
                        } catch (error) {
                            firstLink.focus();
                            if (sidebarScrollContent) sidebarScrollContent.scrollTop = 0;
                            else sidebar.scrollTop = 0;
                        }
                        if (sidebarScrollContent) sidebarScrollContent.scrollTop = 0;
                        else sidebar.scrollTop = 0;
                    }, 0);
                }
            } else if (restoreFocus && lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        }

        topToggle.addEventListener('click', function () {
            if (mobileQuery.matches) {
                setDrawer(!body.classList.contains('hris-drawer-open'), topToggle, false);
            }
        });

        menuButton.addEventListener('click', function () {
            setDrawer(!body.classList.contains('hris-drawer-open'), menuButton, false);
        });

        backdrop.addEventListener('click', function () { setDrawer(false, null, true); });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && body.classList.contains('hris-drawer-open')) {
                setDrawer(false, null, true);
            }
        });

        sidebar.addEventListener('click', function (event) {
            if (mobileQuery.matches && event.target.closest('a[href]')) {
                setDrawer(false, null, false);
            }
        });

        function synchronizeViewport() {
            body.classList.remove('hris-drawer-open');
            backdrop.hidden = true;
            setExpanded(false);
        }

        if (typeof mobileQuery.addEventListener === 'function') {
            mobileQuery.addEventListener('change', synchronizeViewport);
        } else if (typeof mobileQuery.addListener === 'function') {
            mobileQuery.addListener(synchronizeViewport);
        }

        synchronizeViewport();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeHrisShell);
    } else {
        initializeHrisShell();
    }
})();
