// Route table for the Kopi Anom SPA.
// Mirrors the Laravel web routes so URLs stay identical (good for SEO + QR links).

export const routes = [
    {
        path: '/',
        name: 'beranda',
        component: () => import('../views/HomeView.vue'),
        meta: { page: 'home' },
    },
    {
        path: '/batch',
        name: 'batch.lacak',
        component: () => import('../views/BatchView.vue'),
        meta: { page: 'batch' },
    },
    {
        path: '/batch/:slug',
        name: 'batch.show',
        component: () => import('../views/BatchView.vue'),
        meta: { page: 'batch' },
    },
    {
        path: '/login',
        name: 'login',
        component: () => import('../views/LoginView.vue'),
        meta: { page: 'login', guestOnly: true },
    },
    {
        path: '/register',
        name: 'register',
        component: () => import('../views/RegisterView.vue'),
        meta: { page: 'register', guestOnly: true },
    },
    {
        path: '/panel/products',
        name: 'panel.products.index',
        component: () => import('../views/PanelProductsView.vue'),
        meta: { page: 'panelProducts', requiresAuth: true, adminOnly: true },
    },
    {
        path: '/panel/batches',
        name: 'panel.batches.index',
        component: () => import('../views/PanelBatchesView.vue'),
        meta: { page: 'panelBatches', requiresAuth: true, adminOnly: true },
    },
    {
        path: '/panel/api-client',
        name: 'panel.api-client',
        component: () => import('../views/ApiClientView.vue'),
        meta: { page: 'apiClient', requiresAuth: true, adminOnly: true },
    },
    {
        path: '/swagger',
        name: 'swagger',
        component: () => import('../views/SwaggerView.vue'),
        meta: { page: 'swagger', requiresAuth: true, adminOnly: true },
    },
    {
        path: '/legacy-products',
        name: 'products.legacy',
        component: () => import('../views/LegacyProductsView.vue'),
        meta: { page: 'legacyProducts' },
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('../views/NotFoundView.vue'),
    },
];
