import axios from 'axios';
import { getApiBase } from '../bootstrap';

const TOKEN_KEY = 'kopi_anom_token';

export function getToken() {
    try {
        return localStorage.getItem(TOKEN_KEY);
    } catch {
        return null;
    }
}

export function setToken(token) {
    try {
        if (token) {
            localStorage.setItem(TOKEN_KEY, token);
        } else {
            localStorage.removeItem(TOKEN_KEY);
        }
    } catch {
        /* ignore storage errors */
    }
}

const api = axios.create({
    headers: {
        Accept: 'application/json',
    },
});

// Resolve the API base dynamically (set from the SSR bootstrap or defaults to /api).
api.interceptors.request.use((config) => {
    if (!config.baseURL) {
        config.baseURL = getApiBase();
    }
    const token = getToken();
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

export default api;

// --- Endpoint helpers -------------------------------------------------------

export const PagesApi = {
    home: () => api.get('/pages/home').then((r) => r.data),
    batches: () => api.get('/pages/batches').then((r) => r.data),
    batch: (slug) => api.get(`/pages/batches/${encodeURIComponent(slug)}`).then((r) => r.data),
};

export const ProductsApi = {
    list: () => api.get('/products').then((r) => r.data),
    show: (id) => api.get(`/products/${id}`).then((r) => r.data),
    create: (payload) => api.post('/products', payload).then((r) => r.data),
    update: (id, payload) => api.put(`/products/${id}`, payload).then((r) => r.data),
    remove: (id) => api.delete(`/products/${id}`).then((r) => r.data),
};

export const BatchesApi = {
    list: (params = {}) => api.get('/batches', { params }).then((r) => r.data),
    show: (kode) => api.get(`/batches/${encodeURIComponent(kode)}`).then((r) => r.data),
    create: (payload, config = {}) => api.post('/batches', payload, config).then((r) => r.data),
    update: (kode, payload, config = {}) => api.post(`/batches/${encodeURIComponent(kode)}`, payload, config).then((r) => r.data),
    remove: (kode) => api.delete(`/batches/${encodeURIComponent(kode)}`).then((r) => r.data),
    generateQr: (batchId, quantity) => api.post(`/batches/${encodeURIComponent(batchId)}/qr/generate`, { quantity }).then((r) => r.data),
};

export const AuthApi = {
    login: (payload) => api.post('/login', payload).then((r) => r.data),
    register: (payload) => api.post('/register', payload).then((r) => r.data),
    me: () => api.get('/me').then((r) => r.data),
};

export const ShippingApi = {
    destinations: (query) => api.get('/shipping/destinations', { params: { search: query } }).then((r) => r.data),
    cost: (payload) => api.post('/shipping/cost', payload).then((r) => r.data),
};

export const OrdersApi = {
    store: (payload) => api.post('/orders', payload).then((r) => r.data),
};
