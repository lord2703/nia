// Logo and welcome animation after a correct login (partials/login-welcome.blade.php, css/shared/login-welcome.css).
// Once it has played and the dashboard behind it is ready, the logo flies to its place in the sidebar while the
// dashboard comes in. A click or any key skips ahead. Only loaded on that one page; if this script never runs,
// the animation stays hidden and the page simply shows as normal.
(function () {
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var PLAY_MS = reducedMotion ? 700 : 1500;
    var READY_LIMIT_MS = 4000;
    var LEAVE_MS = reducedMotion ? 300 : 700;
    var ENTRANCE_MS = 1500;

    var root = document.documentElement;
    var left = false;
    root.classList.add('login-welcome-on');

    function endEntrance() {
        root.classList.remove('login-enter');
    }

    // Moves the big logo onto the small one in the sidebar. False on phones, where the sidebar is off screen.
    function flyLogo(mark) {
        var target = document.querySelector('.sidebar .logo-container') || document.querySelector('.sidebar-logo');
        if (!target || reducedMotion) return false;
        var to = target.getBoundingClientRect();
        if (to.right <= 0) return false;

        var from = mark.getBoundingClientRect();
        var dx = (to.left + to.width / 2) - (from.left + from.width / 2);
        var dy = (to.top + to.height / 2) - (from.top + from.height / 2);
        mark.style.transform = 'translate(' + dx + 'px, ' + dy + 'px) scale(' + (to.width / from.width) + ')';
        root.classList.add('login-logo-landing');
        return true;
    }

    function leave() {
        if (left) return;
        left = true;
        document.removeEventListener('keydown', leave);

        var splash = document.getElementById('loginWelcome');
        if (!splash) return;
        var mark = document.getElementById('loginWelcomeMark');
        // The opening animation holds its last frame, which pins the logo. It has to end, and the browser has to
        // register that (reading the size does it), before a move will animate instead of jumping.
        mark.style.animation = 'none';
        mark.getBoundingClientRect();

        var flying = flyLogo(mark);
        splash.classList.add('is-leaving', flying ? 'is-flying' : 'is-fading');
        root.classList.remove('login-welcome-on');
        root.classList.add('login-enter');
        setTimeout(endEntrance, ENTRANCE_MS);

        setTimeout(function () {
            root.classList.remove('login-logo-landing');
            splash.remove();
        }, LEAVE_MS);
    }

    var played = new Promise(function (resolve) { setTimeout(resolve, PLAY_MS); });
    var ready = new Promise(function (resolve) {
        window.addEventListener('load', resolve);
        setTimeout(resolve, READY_LIMIT_MS);
    });
    Promise.all([played, ready]).then(leave);

    document.addEventListener('keydown', leave);
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('#loginWelcome')) leave();
    });
    // Another page swapped in: the entrance belongs to the dashboard.
    document.addEventListener('page:loaded', endEntrance);
})();
