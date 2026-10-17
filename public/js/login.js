// Staff sign-in pages (resources/views/auth/layout.blade.php): login, forgot password, reset password.

// Show/hide toggle next to each password field.
document.querySelectorAll('.pw-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = btn.parentElement.querySelector('input');
        var icon = btn.querySelector('i');
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});

// Show a spinner on the button while the form is sent (shared/submit-once.js stops a second submit).
document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function () {
        var btn = form.querySelector('.submit-btn');
        if (!btn || !btn.querySelector('.ldg')) return;
        btn.querySelector('.lbl').style.display = 'none';
        btn.querySelector('.ldg').style.display = 'flex';
    });
});

// Floating particles drawn on #particleCanvas behind the card.
(function () {
    var canvas = document.getElementById('particleCanvas');
    if (!canvas) return;

    // Skip the animation for visitors who asked their device for less motion.
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var ctx = canvas.getContext('2d');
    var width;
    var height;
    var dots = [];

    function resize() {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
    }

    function Dot() {
        this.x = Math.random() * width;
        this.y = Math.random() * height;
        this.r = Math.random() * 1.5 + 0.3;
        this.vx = (Math.random() - 0.5) * 0.25;
        this.vy = (Math.random() - 0.5) * 0.25;
        this.a = Math.random() * 0.4 + 0.08;
    }

    function init() {
        resize();
        dots = [];
        for (var i = 0; i < 80; i++) {
            dots.push(new Dot());
        }
    }

    function draw() {
        ctx.clearRect(0, 0, width, height);
        dots.forEach(function (p) {
            p.x += p.vx;
            p.y += p.vy;
            if (p.x < 0) p.x = width;
            if (p.x > width) p.x = 0;
            if (p.y < 0) p.y = height;
            if (p.y > height) p.y = 0;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(0,230,118,' + p.a + ')';
            ctx.fill();
        });
        requestAnimationFrame(draw);
    }

    window.addEventListener('resize', init);
    init();
    draw();
})();
