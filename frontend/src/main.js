import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import { createHead } from '@unhead/vue/client';
import App from './App.vue';
import { routes } from './router';
import { setBootstrap } from './bootstrap';
import './assets/main.css';

// Hydrate from the server-rendered bootstrap payload injected by the SEO shell.
if (typeof window !== 'undefined' && window.__SPA_BOOTSTRAP__) {
    setBootstrap(window.__SPA_BOOTSTRAP__);
}

// Mirror the Blade inline script: enable reveal animations unless reduced motion.
if (typeof window !== 'undefined' && (!window.matchMedia || !window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
    document.documentElement.classList.add('anom-anim-ready');
}

const router = createRouter({
    history: createWebHistory('/'),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) return savedPosition;
        if (to.hash) {
            return { el: to.hash, behavior: 'smooth' };
        }
        return { top: 0 };
    },
});

const head = createHead();

const app = createApp(App);
app.use(router);
app.use(head);
app.mount('#app');
