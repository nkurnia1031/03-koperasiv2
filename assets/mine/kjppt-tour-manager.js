(function (window, document) {
    'use strict';

    function TourManager() {
        this.page = document.body ? document.body.getAttribute('data-tour-page') : '';
        this.catalog = window.KjpptTourCatalog || {};
        this.entry = this.catalog[this.page];
        this.role = document.body ? (document.body.getAttribute('data-tour-role') || 'user') : 'user';
        this.workspace = document.body ? (document.body.getAttribute('data-tour-workspace') || 'hrd') : 'hrd';
        this.version = document.body ? (document.body.getAttribute('data-tour-version') || '1') : '1';
    }

    TourManager.prototype.key = function (tourId) {
        return ['kjppt-tour', this.workspace, this.page, this.role, tourId, this.version].join(':');
    };

    TourManager.prototype.availableSteps = function (steps) {
        return (steps || []).filter(function (step) {
            return !step.element || document.querySelector(step.element);
        });
    };

    TourManager.prototype.start = function (tourId, force) {
        var variant = this.entry && this.entry.variants ? this.entry.variants[tourId] : null;
        if (!variant || !window.driver || !window.driver.js || typeof window.driver.js.driver !== 'function') {
            return false;
        }

        var steps = this.availableSteps(variant.steps);
        if (!steps.length) {
            return false;
        }
        var alreadyDone = false;
        try { alreadyDone = window.localStorage.getItem(this.key(tourId)) === 'done'; } catch (error) { alreadyDone = false; }
        if (!force && alreadyDone) {
            return false;
        }

        var self = this;
        var tour = window.driver.js.driver({
            animate: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            duration: 180,
            allowClose: true,
            overlayClickBehavior: 'close',
            showProgress: true,
            steps: steps,
            onDestroyed: function () {
                try { window.localStorage.setItem(self.key(tourId), 'done'); } catch (error) { /* storage optional */ }
            }
        });
        tour.drive();
        return true;
    };

    TourManager.prototype.mount = function () {
        if (!this.entry) {
            return;
        }

        var launcher = document.querySelector('[data-tour-launcher]');
        var menu = document.querySelector('[data-tour-menu]');
        if (!launcher || !menu) {
            return;
        }

        var self = this;
        Object.keys(this.entry.variants || {}).forEach(function (tourId) {
            var variant = self.entry.variants[tourId];
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'dropdown-item';
            item.textContent = variant.label || self.entry.title || 'Panduan';
            item.addEventListener('click', function () {
                menu.classList.remove('show');
                launcher.setAttribute('aria-expanded', 'false');
                self.start(tourId, true);
            });
            menu.appendChild(item);
        });
        launcher.addEventListener('click', function () {
            var open = !menu.classList.contains('show');
            menu.classList.toggle('show', open);
            launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-tour-container]')) {
                menu.classList.remove('show');
                launcher.setAttribute('aria-expanded', 'false');
            }
        });

        var firstTour = Object.keys(this.entry.variants || {})[0];
        window.setTimeout(function () { self.start(firstTour, false); }, 350);
    };

    window.KjpptTourManager = new TourManager();
    function boot() { window.KjpptTourManager.mount(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
}(window, document));
