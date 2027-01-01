// Admin and collector layout chrome: phone sidebar, account menu and the light/dark switch.
(function () {
    // ── Sidebar on phones ──
    var sidebar = document.getElementById('sidebar');
    var menuBtn = document.getElementById('mobileMenuToggle');
    menuBtn?.addEventListener('click', function (e) {
        e.stopPropagation();
        sidebar?.classList.toggle('active');
    });

    // ── Account menu ──
    var user = document.getElementById('topbarUser');
    function setUserOpen(open) {
        user?.classList.toggle('open', open);
        user?.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    user?.addEventListener('click', function (e) {
        e.stopPropagation();
        setUserOpen(!user.classList.contains('open'));
    });
    user?.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setUserOpen(false);
    });

    document.addEventListener('click', function (e) {
        setUserOpen(false);
        if (sidebar && !sidebar.contains(e.target)) sidebar.classList.remove('active');
    });

    // ── Light / dark mode ──
    // Kept per browser in localStorage.darkMode ("enabled" / "disabled"); partials/theme-boot applies it before the
    // page paints.
    function isDark() {
        return document.documentElement.classList.contains('dark-mode');
    }

    function showTheme() {
        var dark = isDark();
        var btn = document.getElementById('themeToggle');
        if (btn) {
            btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
            btn.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
        }
    }

    function setTheme(dark) {
        if (dark !== isDark()) {
            document.documentElement.classList.toggle('dark-mode', dark);
            document.dispatchEvent(new CustomEvent('theme:changed', { detail: { dark: dark } }));
        }
        showTheme();
    }

    function saveTheme(dark) {
        try { localStorage.setItem('darkMode', dark ? 'enabled' : 'disabled'); } catch (e) { /* private window */ }
        setTheme(dark);
    }

    document.getElementById('themeToggle')?.addEventListener('click', function () {
        saveTheme(!isDark());
    });
    // Changed in another tab of the portal.
    window.addEventListener('storage', function (e) {
        if (e.key === 'darkMode') setTheme(e.newValue === 'enabled');
    });
    showTheme();
})();
