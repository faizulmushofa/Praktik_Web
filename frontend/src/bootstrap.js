// Global bootstrap state shared between the SSR shell and the SPA.
// The Laravel SEO shell injects window.__SPA_BOOTSTRAP__ = { page, data, apiBase }.

let state = {
    page: null,
    data: null,
    apiBase: '/api',
};

export function setBootstrap(payload) {
    state = {
        page: payload.page ?? null,
        data: payload.data ?? null,
        apiBase: payload.apiBase ?? '/api',
    };
}

export function getBootstrap() {
    return state;
}

export function getApiBase() {
    return state.apiBase || '/api';
}
