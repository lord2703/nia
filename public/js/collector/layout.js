// public/js/collector/layout.js
// Sidebar + topbar chrome behavior shared by every collector page.
// Previously stuck inline in layouts/collector.blade.php.

document.getElementById('mobileMenuToggle')?.addEventListener('click', function () {
    document.getElementById('sidebar')?.classList.toggle('active');
});

document.getElementById('topbarUser')?.addEventListener('click', function (e) {
    e.stopPropagation();
    this.classList.toggle('open');
});
document.addEventListener('click', function () {
    document.getElementById('topbarUser')?.classList.remove('open');
});