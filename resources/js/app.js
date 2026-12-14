import Alpine from 'alpinejs';

window.Alpine = Alpine;

const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

function applyTheme(dark) {
    document.documentElement.classList.toggle('dark', dark);
}

Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),

    toggle() {
        this.dark = ! this.dark;
        localStorage.setItem('theme', this.dark ? 'dark' : 'light');
        applyTheme(this.dark);
    },
});

mediaQuery.addEventListener('change', (event) => {
    if (! localStorage.getItem('theme')) {
        Alpine.store('theme').dark = event.matches;
        applyTheme(event.matches);
    }
});

Alpine.start();
