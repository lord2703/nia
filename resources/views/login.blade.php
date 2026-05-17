<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login | NIA Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

<canvas id="particleCanvas"></canvas>
<div class="blob b1"></div>
<div class="blob b2"></div>

<div class="wrap">
    <div class="card">

        {{-- Brand --}}
        <div class="brand">
            <div class="logo-wrap">
                <div class="logo-ring"></div>
                <div class="logo-circle">
                    <img src="{{ asset('images/nia-logo.png') }}" alt="NIA"
                        onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'fas fa-water\' style=\'font-size:40px;color:#00c853;\'></i>'">
                </div>
            </div>
            <div class="brand-name">NIA PORTAL</div>
            <div class="brand-sub">National Irrigation Administration</div>
            <div class="brand-badge"><span class="pulse"></span> STAFF ACCESS PORTAL</div>
        </div>

        <div class="divider"></div>

        {{-- Form --}}
        <div class="sign-in-title">
            <h2>Staff Sign In</h2>
            <p>For Administrators &amp; Collectors only</p>
        </div>

        @if($errors->has('login'))
        <div class="err-box">
            <i class="fas fa-exclamation-circle"></i>
            {{ $errors->first('login') }}
            <button onclick="this.parentElement.remove()" type="button"><i class="fas fa-times"></i></button>
        </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" id="loginForm" novalidate>
            @csrf

            <div class="fld">
                <label><i class="fas fa-user"></i> USERNAME</label>
                <input type="text" name="username" required autocomplete="username"
                    placeholder="Enter your username" value="{{ old('username') }}">
            </div>

            <div class="fld">
                <label><i class="fas fa-lock"></i> PASSWORD</label>
                <div class="pw-wrap">
                    <input type="password" id="pw" name="password" required
                        autocomplete="current-password" placeholder="Enter your password">
                    <button type="button" id="pwBtn"><i class="fas fa-eye" id="pwIco"></i></button>
                </div>
            </div>

            <button type="submit" class="submit-btn" id="submitBtn">
                <span class="lbl"><i class="fas fa-sign-in-alt"></i> Sign In</span>
                <span class="ldg" style="display:none;"><i class="fas fa-spinner fa-spin"></i> Signing in…</span>
            </button>
        </form>

        <div class="footer-note">
            <i class="fas fa-shield-alt"></i>
            Access is restricted to authorized NIA staff only.
        </div>

    </div>
</div>

<style>
/* ── Reset ─────────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* ── Body / Background ─────────────────────────────────────── */
body {
    min-height: 100vh;
    font-family: 'Inter', 'Segoe UI', Tahoma, sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    overflow: hidden;
    background:
        linear-gradient(135deg,
            rgba(5, 28, 12, 0.88) 0%,
            rgba(8, 30, 48, 0.82) 55%,
            rgba(5, 15, 30, 0.88) 100%),
        url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=1920&q=80');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;
}

/* ── Canvas ─────────────────────────────────────────────────── */
#particleCanvas {
    position: fixed; inset: 0;
    width: 100%; height: 100%;
    pointer-events: none; z-index: 0;
}

/* ── Blobs ──────────────────────────────────────────────────── */
.blob {
    position: fixed; border-radius: 50%;
    filter: blur(90px); opacity: 0.14;
    pointer-events: none; z-index: 0;
    animation: blobMove 14s ease-in-out infinite alternate;
}
.b1 { width: 480px; height: 480px; background: #00c853; top: -140px; left: -140px; }
.b2 { width: 360px; height: 360px; background: #0d47a1; bottom: -100px; right: -100px; animation-delay: 5s; }
@keyframes blobMove {
    from { transform: scale(1) translate(0, 0); }
    to   { transform: scale(1.15) translate(20px, -16px); }
}

/* ── Wrap ───────────────────────────────────────────────────── */
.wrap {
    position: relative; z-index: 10;
    width: 100%;
    display: flex; align-items: center; justify-content: center;
}

/* ── Card ───────────────────────────────────────────────────── */
.card {
    width: 100%;
    max-width: 400px;
    padding: 40px 36px 32px;
    border-radius: 24px;
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(28px) saturate(1.6);
    -webkit-backdrop-filter: blur(28px) saturate(1.6);
    border: 1.5px solid rgba(255, 255, 255, 0.18);
    box-shadow:
        0 8px 48px rgba(0, 0, 0, 0.60),
        0 0 60px rgba(0, 200, 83, 0.08),
        inset 0 1px 0 rgba(255, 255, 255, 0.12);
    animation: rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
}
@keyframes rise {
    from { opacity: 0; transform: translateY(28px) scale(0.97); }
    to   { opacity: 1; transform: none; }
}

/* ── Brand ──────────────────────────────────────────────────── */
.brand {
    display: flex; flex-direction: column;
    align-items: center; gap: 7px;
    margin-bottom: 4px;
}
.logo-wrap {
    position: relative; width: 92px; height: 92px;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 2px;
}
.logo-ring {
    position: absolute; inset: -8px; border-radius: 50%;
    border: 2px dashed rgba(0, 230, 118, 0.40);
    animation: spin 22s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.logo-circle {
    width: 92px; height: 92px; border-radius: 50%;
    background: #fff;
    border: 3px solid rgba(0, 200, 83, 0.70);
    box-shadow: 0 0 0 7px rgba(0,200,83,0.09), 0 6px 32px rgba(0,200,83,0.30);
    display: flex; align-items: center; justify-content: center; overflow: hidden;
}
.logo-circle img { width: 68px; height: 68px; object-fit: contain; }

.brand-name {
    font-size: 21px; font-weight: 900; letter-spacing: 3px;
    background: linear-gradient(135deg, #69f0ae, #00c853);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text;
}
.brand-sub {
    font-size: 10px; font-weight: 600; letter-spacing: 1.8px;
    color: rgba(255,255,255,0.42); text-transform: uppercase;
    white-space: nowrap;
}
.brand-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: rgba(0,200,83,0.11);
    border: 1px solid rgba(0,200,83,0.28);
    border-radius: 20px; padding: 4px 13px;
    font-size: 9.5px; font-weight: 800; letter-spacing: 1.5px;
    color: #69f0ae; text-transform: uppercase;
}
.pulse {
    width: 6px; height: 6px; border-radius: 50%;
    background: #00e676; flex-shrink: 0;
    box-shadow: 0 0 0 0 rgba(0,230,118,0.6);
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%  { box-shadow: 0 0 0 0   rgba(0,230,118,0.6); }
    70% { box-shadow: 0 0 0 6px rgba(0,230,118,0); }
    100%{ box-shadow: 0 0 0 0   rgba(0,230,118,0); }
}

/* ── Divider ─────────────────────────────────────────────────── */
.divider {
    width: 100%; height: 1px;
    background: linear-gradient(90deg, transparent, rgba(0,200,83,0.25), transparent);
    margin: 18px 0;
}

/* ── Sign-in title ───────────────────────────────────────────── */
.sign-in-title {
    text-align: center;
    margin-bottom: 20px;
}
.sign-in-title h2 {
    font-size: 19px; font-weight: 800;
    color: #e8f5e9; margin-bottom: 4px;
}
.sign-in-title p {
    font-size: 12px; color: rgba(255,255,255,0.36); font-weight: 500;
}

/* ── Error box ───────────────────────────────────────────────── */
.err-box {
    display: flex; align-items: center; gap: 9px;
    background: rgba(231,76,60,0.14);
    border: 1px solid rgba(231,76,60,0.38);
    border-left: 3px solid #e74c3c;
    color: #ffd6d0; padding: 10px 12px;
    border-radius: 10px; font-size: 12.5px; font-weight: 600;
    margin-bottom: 16px;
    animation: shake 0.4s ease;
}
@keyframes shake {
    0%,100%{transform:none}
    25%,75%{transform:translateX(-5px)}
    50%{transform:translateX(5px)}
}
.err-box button {
    margin-left: auto; background: none; border: none;
    color: rgba(255,255,255,0.40); cursor: pointer; font-size: 13px; padding: 0 2px;
}

/* ── Fields ──────────────────────────────────────────────────── */
.fld {
    width: 100%;
    margin-bottom: 14px;
}
.fld label {
    display: block;
    font-size: 10.5px; font-weight: 700; letter-spacing: 0.6px;
    color: rgba(255,255,255,0.48); text-transform: uppercase;
    margin-bottom: 6px;
}
.fld label i { margin-right: 5px; color: rgba(0,200,83,0.65); }

/* Both the plain input and the pw-wrap fill 100% */
.fld input,
.fld .pw-wrap {
    width: 100%;
    display: block;
}
.fld input {
    padding: 11px 14px;
    background: rgba(255,255,255,0.06);
    border: 1.5px solid rgba(255,255,255,0.11);
    border-radius: 10px;
    color: #e8f5e9; font-size: 13.5px; font-family: inherit;
    outline: none;
    transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
}
.fld input::placeholder { color: rgba(255,255,255,0.22); }
.fld input:focus {
    border-color: rgba(0,200,83,0.55);
    background: rgba(0,200,83,0.05);
    box-shadow: 0 0 0 3px rgba(0,200,83,0.12);
}

/* Password wrapper — must be block + full width */
.pw-wrap {
    position: relative;
}
.pw-wrap input {
    width: 100%;
    padding-right: 42px; /* room for the eye icon */
}
.pw-wrap button {
    position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer;
    color: rgba(255,255,255,0.32); font-size: 14px; padding: 4px;
    transition: color 0.2s; line-height: 1;
}
.pw-wrap button:hover { color: rgba(0,200,83,0.80); }

/* ── Submit button ───────────────────────────────────────────── */
.submit-btn {
    display: block;          /* block so width:100% works */
    width: 100%;
    padding: 12px;
    margin-top: 6px;
    background: linear-gradient(135deg, #00c853, #00897b);
    border: none; border-radius: 10px;
    color: #fff; font-size: 14px; font-weight: 800;
    font-family: inherit; letter-spacing: 0.3px; cursor: pointer;
    box-shadow: 0 5px 20px rgba(0,200,83,0.35);
    transition: transform 0.2s, box-shadow 0.2s, opacity 0.2s;
}
.submit-btn:hover  { transform: translateY(-2px); box-shadow: 0 9px 28px rgba(0,200,83,0.45); }
.submit-btn:active { transform: scale(0.98); }
.submit-btn:disabled { opacity: 0.70; cursor: not-allowed; transform: none; }
.lbl, .ldg {
    display: flex; align-items: center;
    justify-content: center; gap: 8px;
}

/* ── Footer note ─────────────────────────────────────────────── */
.footer-note {
    display: flex; align-items: center; justify-content: center; gap: 6px;
    margin-top: 16px;
    font-size: 11px; color: rgba(255,255,255,0.22); font-weight: 500;
    text-align: center;
}
.footer-note i { color: rgba(0,200,83,0.40); font-size: 11px; }

/* ── Mobile ──────────────────────────────────────────────────── */
@media (max-width: 440px) {
    .card { padding: 32px 22px 26px; border-radius: 18px; }
    .brand-name { font-size: 18px; }
    .brand-sub { font-size: 9px; letter-spacing: 1.2px; }
}
</style>

<script>
// Password toggle
document.getElementById('pwBtn').addEventListener('click', function () {
    var inp  = document.getElementById('pw');
    var icon = document.getElementById('pwIco');
    var show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
});

// Loading state
document.getElementById('loginForm').addEventListener('submit', function () {
    var btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.querySelector('.lbl').style.display = 'none';
    btn.querySelector('.ldg').style.display = 'flex';
});

// Particles
(function () {
    var c = document.getElementById('particleCanvas');
    if (!c) return;
    var ctx = c.getContext('2d'), W, H, pts = [];
    function resize() { W = c.width = innerWidth; H = c.height = innerHeight; }
    function Dot() {
        this.x  = Math.random() * W; this.y  = Math.random() * H;
        this.r  = Math.random() * 1.5 + 0.3;
        this.vx = (Math.random() - .5) * .25; this.vy = (Math.random() - .5) * .25;
        this.a  = Math.random() * .4 + .08;
    }
    function init() { resize(); pts = []; for (var i=0;i<80;i++) pts.push(new Dot()); }
    function draw() {
        ctx.clearRect(0,0,W,H);
        pts.forEach(function(p){
            p.x+=p.vx; p.y+=p.vy;
            if(p.x<0)p.x=W; if(p.x>W)p.x=0;
            if(p.y<0)p.y=H; if(p.y>H)p.y=0;
            ctx.beginPath(); ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
            ctx.fillStyle='rgba(0,230,118,'+p.a+')'; ctx.fill();
        });
        requestAnimationFrame(draw);
    }
    window.addEventListener('resize', init);
    init(); draw();
})();
</script>
</body>
</html>