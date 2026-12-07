import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.store('theme', {
    current: localStorage.getItem('theme') || 'light',

    init() {
        this.apply();
    },

    apply() {
        document.documentElement.classList.toggle(
            'dark',
            this.current === 'dark'
        );
    },

    toggle() {
        this.current = this.current === 'dark' ? 'light' : 'dark';

        localStorage.setItem('theme', this.current);
        this.apply();
    },
});

Alpine.start();