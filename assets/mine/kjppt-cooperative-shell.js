(function () {
    'use strict';

    var sidebar = document.getElementById('accordionSidebar');
    var topToggle = document.getElementById('sidebarToggleTop');
    var menuButton = document.getElementById('cooperativeMobileMenuButton');
    var backdrop = document.getElementById('cooperativeDrawerBackdrop');
    var mobileQuery = window.matchMedia('(max-width: 991.98px)');

    if (!sidebar) return;

    document.addEventListener('DOMContentLoaded', function () {
        var scrollContent = sidebar.querySelector('.ss-content');
        if (!scrollContent) return;

        scrollContent.setAttribute('tabindex', '0');
        scrollContent.setAttribute('role', 'region');
        scrollContent.setAttribute('aria-label', 'Menu navigasi Koperasi');
    });

    function setOpen(open) {
        var shouldOpen = mobileQuery.matches && open;

        sidebar.classList.toggle('mobile-open', shouldOpen);
        sidebar.classList.remove('toggled');
        document.body.classList.toggle('cooperative-drawer-open', shouldOpen);

        if (backdrop) backdrop.hidden = !shouldOpen;
        if (topToggle) topToggle.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        if (menuButton) menuButton.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');

        if (shouldOpen) {
            var scrollContent = sidebar.querySelector('.ss-content');
            if (scrollContent) scrollContent.scrollTop = 0;
            var firstLink = sidebar.querySelector('.ss-content a, .ss-content button') || sidebar.querySelector('a, button');
            if (firstLink) firstLink.focus();
        }
    }

    function toggle() {
        setOpen(!sidebar.classList.contains('mobile-open'));
    }

    function reset() {
        setOpen(false);
    }

    if (topToggle) {
        topToggle.addEventListener('click', function () {
            if (mobileQuery.matches) toggle();
        });
    }

    if (menuButton) menuButton.addEventListener('click', toggle);
    if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });

    sidebar.addEventListener('click', function (event) {
        if (mobileQuery.matches && event.target.closest('a')) setOpen(false);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
            setOpen(false);
            if (topToggle) topToggle.focus();
        }
    });

    if (mobileQuery.addEventListener) mobileQuery.addEventListener('change', reset);
    else if (mobileQuery.addListener) mobileQuery.addListener(reset);

    reset();
}());
