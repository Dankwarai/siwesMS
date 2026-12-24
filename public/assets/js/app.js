/* S&I IT Partners - SIWES Training Management System
 * Global application behaviours.
 */
(function () {
    'use strict';

    var BASE_URL = window.SIWESMS ? window.SIWESMS.baseUrl : '';

    /* =====================================================================
     * Theme (light / dark)
     */
    var theme = localStorage.getItem('siwesms_theme') || 'light';
    function applyTheme() {
        document.documentElement.classList.toggle('dark', theme === 'dark');
        var icon = document.querySelector('#theme-toggle i');
        if (icon) icon.className = theme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
    }
    applyTheme();
    var themeBtn = document.getElementById('theme-toggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            theme = theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('siwesms_theme', theme);
            applyTheme();
        });
    }

    /* =====================================================================
     * Sidebar (mobile)
     */
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebar-overlay');
    function openSidebar() { if (sidebar) sidebar.classList.remove('-translate-x-full'); if (overlay) overlay.classList.remove('hidden'); }
    function closeSidebar() { if (sidebar) sidebar.classList.add('-translate-x-full'); if (overlay) overlay.classList.add('hidden'); }
    document.querySelectorAll('[data-open-sidebar]').forEach(function (b) { b.addEventListener('click', openSidebar); });
    document.querySelectorAll('[data-close-sidebar]').forEach(function (b) { b.addEventListener('click', closeSidebar); });
    if (overlay) overlay.addEventListener('click', closeSidebar);

    /* =====================================================================
     * Dropdown toggles (notifications / user)
     */
    function closeDropdowns(except) {
        ['notif-dropdown', 'user-dropdown'].forEach(function (id) {
            if (id !== except) { var el = document.getElementById(id); if (el) el.classList.add('hidden'); }
        });
        var results = document.getElementById('global-search-results');
        if (results) results.classList.add('hidden');
    }
    ['notif-toggle', 'user-dropdown-btn'].forEach(function (id) {
        var btn = document.getElementById(id);
        if (!btn) return;
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var targetId = id === 'notif-toggle' ? 'notif-dropdown' : 'user-dropdown';
            closeDropdowns(targetId);
            var el = document.getElementById(targetId);
            if (el) el.classList.toggle('hidden');
        });
    });
    document.addEventListener('click', function () { closeDropdowns(null); });

    /* =====================================================================
     * Flash messages -> SweetAlert2
     */
    // One at a time: SweetAlert2 replaces whatever is already open.
    var flashQueue = Array.prototype.slice.call(document.querySelectorAll('[data-flash]'));
    function showNextFlash() {
        if (!flashQueue.length) return;
        if (Swal.isVisible()) { setTimeout(showNextFlash, 300); return; }
        var el = flashQueue.shift();
        var type = el.getAttribute('data-flash');
        var message = el.getAttribute('data-message');
        if (!message) { showNextFlash(); return; }
        var config = { toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true };
        if (type === 'credentials') {
            // Shown only once, so keep it open until staff have copied it.
            config = { icon: 'success', confirmButtonText: 'OK', confirmButtonColor: '#027DC3', allowOutsideClick: false };
        } else if (type === 'success') config.icon = 'success'; else if (type === 'error') config.icon = 'error'; else { config.icon = 'info'; config.timer = 5000; }
        Swal.fire(Object.assign(config, { html: '<div class="text-left font-medium">' + escapeHtml(message) + '</div>' })).then(showNextFlash);
    }
    showNextFlash();

    /* =====================================================================
     * Confirm dialogs (forms with data-confirm)
     */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var message = form.getAttribute('data-confirm');
            var title = 'Are you sure?';
            var confirm = 'Yes, continue';
            if (message === 'logout') { message = 'You will be logged out of the system.'; title = 'Logout?'; confirm = 'Logout'; }
            e.preventDefault();
            Swal.fire({
                title: title,
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: confirm,
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#027DC3',
            }).then(function (result) {
                if (result.isConfirmed) { form.submit(); }
            });
        });
    });

    /* Attach confirm to dynamically-added forms */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.matches('form[data-confirm]') && !form.dataset.confirmed) {
            e.preventDefault();
            var message = form.getAttribute('data-confirm');
            var title = 'Are you sure?';
            var btn = 'Yes, continue';
            if (message === 'logout') { message = 'You will be logged out of the system.'; title = 'Logout?'; btn = 'Logout'; }
            Swal.fire({
                title: title, text: message, icon: 'warning', showCancelButton: true,
                confirmButtonText: btn, cancelButtonText: 'Cancel', confirmButtonColor: '#027DC3'
            }).then(function (r) {
                if (r.isConfirmed) { form.dataset.confirmed = '1'; form.submit(); }
            });
        }
    });

    /* =====================================================================
     * Tabs: [data-tabs] holds buttons with data-tab="x" and panels with id="tab-x"
     */
    document.querySelectorAll('[data-tabs]').forEach(function (box) {
        var tabs = box.querySelectorAll('[data-tab]');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                tabs.forEach(function (t) {
                    var on = t === tab;
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    t.classList.toggle('border-brand', on);
                    t.classList.toggle('text-brand', on);
                    t.classList.toggle('border-transparent', !on);
                    t.classList.toggle('text-slate-500', !on);
                    t.classList.toggle('hover:text-navy', !on);
                    document.getElementById('tab-' + t.dataset.tab).classList.toggle('hidden', !on);
                });
            });
        });
    });

    /* =====================================================================
     * Delete confirmations (buttons with data-delete-url)
     */
    document.querySelectorAll('[data-delete-url]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            var token = document.querySelector('meta[name="csrf-token"]');
            Swal.fire({
                title: el.getAttribute('data-delete-title') || 'Are you sure you want to delete this?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it',
                confirmButtonColor: '#ef4444',
                cancelButtonText: 'Cancel'
            }).then(function (r) {
                if (r.isConfirmed) {
                    var form = document.createElement('form');
                    form.method = 'POST';
                    form.action = e.target.closest('a').getAttribute('href');
                    var csrf = document.createElement('input');
                    csrf.type = 'hidden'; csrf.name = 'csrf_token';
                    csrf.value = window.SIWESMS.csrfToken || '';
                    form.appendChild(csrf);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });

    /* =====================================================================
     * Animated stat counters
     */
    function animateCounters() {
        document.querySelectorAll('[data-counter]').forEach(function (el) {
            var target = parseFloat(el.getAttribute('data-counter') || '0');
            var suffix = el.getAttribute('data-counter-suffix') || '';
            var decimals = el.getAttribute('data-counter-decimals') ? parseInt(el.getAttribute('data-counter-decimals')) : (target % 1 !== 0 ? 1 : 0);
            var duration = 900;
            var start = null;
            function step(ts) {
                if (!start) start = ts;
                var p = Math.min((ts - start) / duration, 1);
                var eased = 1 - Math.pow(1 - p, 3);
                var value = target * eased;
                el.textContent = value.toFixed(decimals) + suffix;
                if (p < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
        });
    }

    /* =====================================================================
     * Password visibility toggle
     */
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.closest('div').querySelector('input[type=password], input[type=text]');
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('i').className = show ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
        });
    });

    /* =====================================================================
     * Global search (debounced fetch)
     */
    var searchInput = document.getElementById('global-search-input');
    var searchResults = document.getElementById('global-search-results');
    if (searchInput && searchResults) {
        var timer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            var q = searchInput.value.trim();
            if (q.length < 2) { searchResults.classList.add('hidden'); return; }
            timer = setTimeout(function () {
                fetch(BASE_URL + '/search/api?q=' + encodeURIComponent(q))
                    .then(function (r) { return r.json(); })
                    .then(function (data) { renderSearchResults(data); })
                    .catch(function () { });
            }, 250);
        });
        function renderSearchResults(data) {
            if (!data || !data.length) {
                searchResults.innerHTML = '<p class="px-4 py-8 text-center text-sm text-slate-400">No results found.</p>';
                searchResults.classList.remove('hidden');
                return;
            }
            var html = '';
            data.slice(0, 8).forEach(function (item) {
                html += '<a href="' + item.url + '" class="flex items-center gap-3 border-b border-slate-50 px-4 py-2.5 hover:bg-slate-50">'
                    + '<i class="' + item.icon + ' w-5 text-center text-brand"></i>'
                    + '<span class="min-w-0">'
                    + '<span class="block truncate text-sm font-semibold text-navy">' + escapeHtml(item.label) + '</span>'
                    + '<span class="block text-xs text-slate-400">' + escapeHtml(item.sub) + '</span>'
                    + '</span></a>';
            });
            searchResults.innerHTML = html;
            searchResults.classList.remove('hidden');
        }
        document.addEventListener('click', function () { searchResults.classList.add('hidden'); });
        searchInput.addEventListener('focus', function () { if (searchInput.value.trim().length >= 2) searchResults.classList.remove('hidden'); });
    }

    /* =====================================================================
     * General utilities
     */
    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }
    window.escapeHtml = escapeHtml;

    window.SIWESMS = window.SIWESMS || {};
    window.SIWESMS.animateCounters = animateCounters;
    window.SIWESMS.escapeHtml = escapeHtml;
    window.SIWESMS.toast = function (type, message) {
        var config = { toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true };
        if (type === 'error') config.icon = 'error'; else config.icon = 'success';
        Swal.fire(Object.assign(config, { html: '<div class="text-left font-medium">' + escapeHtml(message) + '</div>' }));
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', animateCounters);
    } else {
        animateCounters();
    }
})();