import { reactive } from 'vue';
import { AuthApi, getToken, setToken } from '../api';

// Lightweight global auth store (no external state lib needed).
const state = reactive({
    token: getToken(),
    user: null,
    ready: false,
});

export function useAuth() {
    async function hydrate() {
        if (state.ready) return;
        if (state.token) {
            try {
                const res = await AuthApi.me();
                state.user = res.user ?? null;
            } catch {
                // Token invalid/expired — clear it.
                setToken(null);
                state.token = null;
                state.user = null;
            }
        }
        state.ready = true;
    }

    async function login(payload) {
        const res = await AuthApi.login(payload);
        if (res.access_token) {
            setToken(res.access_token);
            state.token = res.access_token;
            state.user = res.user ?? null;
        }
        return res;
    }

    async function register(payload) {
        const res = await AuthApi.register(payload);
        if (res.access_token) {
            setToken(res.access_token);
            state.token = res.access_token;
            state.user = res.user ?? null;
        }
        return res;
    }

    function logout() {
        setToken(null);
        state.token = null;
        state.user = null;
    }

    return { state, hydrate, login, register, logout };
}
