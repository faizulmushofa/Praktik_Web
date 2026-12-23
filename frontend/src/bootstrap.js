// Global bootstrap state shared between the SSR shell and the SPA.
// The Laravel SEO shell injects window.__SPA_BOOTSTRAP__ = { page, data, apiBase }.

const defaultApiBase = import.meta.env.VITE_API_BASE_URL || '/api';

let state = {
    page: null,
    data: null,
    apiBase: defaultApiBase,
};

export function setBootstrap(payload) {
    state = {
        page: payload.page ?? null,
        data: payload.data ?? null,
        apiBase: payload.apiBase ?? defaultApiBase,
    };
}

export function getBootstrap() {
    return state;
}

export function getApiBase() {
    return state.apiBase || defaultApiBase;
}
