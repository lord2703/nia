{{-- Applies the light/dark choice saved by js/shared/shell.js before the page paints. --}}
<script>(function () { try { if (localStorage.getItem('darkMode') === 'enabled') document.documentElement.classList.add('dark-mode'); } catch (e) {} })();</script>
