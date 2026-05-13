// public/js/login.js

(function () {

    // ── Particle canvas ───────────────────────────────────────
    var canvas  = document.getElementById('particleCanvas');
    if (!canvas) return;

    var ctx     = canvas.getContext('2d');
    var particles = [];
    var W, H;

    function resize() {
        W = canvas.width  = window.innerWidth;
        H = canvas.height = window.innerHeight;
    }

    function randomBetween(a, b) {
        return a + Math.random() * (b - a);
    }

    function createParticle() {
        return {
            x     : randomBetween(0, W),
            y     : randomBetween(0, H),
            r     : randomBetween(1, 3),
            dx    : randomBetween(-0.4, 0.4),
            dy    : randomBetween(-0.6, -0.2),
            alpha : randomBetween(0.2, 0.7),
        };
    }

    function initParticles() {
        particles = [];
        var count = Math.floor((W * H) / 12000);
        for (var i = 0; i < count; i++) {
            particles.push(createParticle());
        }
    }

    function drawParticles() {
        ctx.clearRect(0, 0, W, H);
        particles.forEach(function (p) {
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(255,255,255,' + p.alpha + ')';
            ctx.fill();
        });
    }

    function updateParticles() {
        particles.forEach(function (p) {
            p.x += p.dx;
            p.y += p.dy;
            // wrap around
            if (p.y < -5) { p.y = H + 5; p.x = randomBetween(0, W); }
            if (p.x < -5) { p.x = W + 5; }
            if (p.x > W + 5) { p.x = -5; }
        });
    }

    function loop() {
        drawParticles();
        updateParticles();
        requestAnimationFrame(loop);
    }

    resize();
    initParticles();
    loop();

    window.addEventListener('resize', function () {
        resize();
        initParticles();
    });

})();