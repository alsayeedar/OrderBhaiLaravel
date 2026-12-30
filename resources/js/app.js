import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('landingNavigation', () => ({
    open: false,
    scrolled: false,
    showTop: false,
    active: '',

    init() {
        this.updatePosition();
    },

    resize() {
        if (window.innerWidth >= 1024) this.open = false;
        this.updatePosition();
    },

    updatePosition() {
        this.scrolled = window.scrollY > 12;
        this.showTop = window.scrollY > 400;

        const sections = Array.from(document.querySelectorAll('#main section[id]'));
        const atBottom = Math.ceil(window.scrollY + window.innerHeight) >= document.documentElement.scrollHeight;
        const section = atBottom ? sections.at(-1) : sections.reverse().find(
            element => element.getBoundingClientRect().top <= 100
        );
        this.active = section?.id ?? '';
    },
}));

Alpine.start();
