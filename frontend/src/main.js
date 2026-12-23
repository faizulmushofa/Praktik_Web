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

router.beforeEach((to) => {
    let token = null;
    let user = null;
    try {
        token = localStorage.getItem('kopi_anom_token');
        const rawUser = localStorage.getItem('kopi_anom_user');
        user = rawUser ? JSON.parse(rawUser) : null;
    } catch {
        token = null;
        user = null;
    }

    if (to.meta?.requiresAuth) {
        if (!token) {
            return { name: 'login' };
        }
        if (to.meta?.adminOnly && user?.role !== 'admin') {
            return { name: 'beranda' };
        }
    }

    if (to.meta?.guestOnly && token) {
        return user?.role === 'admin' ? { name: 'panel.products.index' } : { name: 'beranda' };
    }

    return true;
});

const head = createHead();

const app = createApp(App);
app.use(router);
app.use(head);
app.mount('#app');
