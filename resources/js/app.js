import Alpine from 'alpinejs';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

window.Alpine = Alpine;

Alpine.start();

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    new Lenis({ autoRaf: true });
}
