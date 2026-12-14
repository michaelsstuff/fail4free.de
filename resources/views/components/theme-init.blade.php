<script data-cfasync="false">
    (function () {
        var stored = localStorage.getItem('theme');
        var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (stored === 'dark' || (! stored && prefersDark)) {
            document.documentElement.classList.add('dark');
        }
    })();
</script>
<style>
    html.dark, html.dark body {
        background-color: #020617;
        color: #f1f5f9;
        color-scheme: dark;
    }
</style>
