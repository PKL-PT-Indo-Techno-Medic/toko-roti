import Alpine from 'alpinejs';
import { registerBakeryStore } from './bakery-app';

window.Alpine = Alpine;
registerBakeryStore(Alpine);
Alpine.start();
