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
