<script setup>
import { ref, computed, onMounted } from 'vue';
import { useAuth } from '../composables/useAuth';

const props = defineProps({
    // [{ label, href, active }]
    navLinks: { type: Array, default: () => [] },
});

const { state, hydrate, logout } = useAuth();
const mobileOpen = ref(false);

const isLoggedIn = computed(() => Boolean(state.token));
const isAdmin = computed(() => state.user?.role === 'admin');
const displayName = computed(() => state.user?.name || state.user?.email || 'Akun Aktif');

function doLogout() {
    logout();
    mobileOpen.value = false;
}

onMounted(() => hydrate());
</script>

<template>
    <header class="sticky top-0 z-50 bg-[#F2F2F0]/95 backdrop-blur-sm border-b border-[#E5E5E3]">
        <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between gap-4">
            <a href="/" class="inline-flex items-center gap-2.5 group shrink-0 whitespace-nowrap">
                <span class="w-8 h-8 rounded-full bg-[#1E1A17] flex items-center justify-center overflow-hidden transition-transform duration-200 group-hover:scale-105">
                    <svg class="w-full h-full p-0.5" viewBox="0 0 400 400" fill="none" role="img" aria-label="Logo Nemu Kopi">
                        <g fill="none" stroke="#F7F5EC" stroke-width="10" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M229.5 32.6 A170 170 0 1 1 170.5 32.6" />
                            <path d="M217.9 143.2 A74 74 0 0 1 268.6 187.3" />
                            <path d="M182.1 143.2 A74 74 0 0 0 131.4 187.3" />
                            <path d="M226.1 110.2 A108 108 0 0 1 300.1 174.5" />
                            <path d="M173.9 110.2 A108 108 0 0 0 99.9 174.5" />
                            <path d="M232.9 83.0 A136 136 0 0 1 326.1 164.1" />
                            <path d="M167.1 83.0 A136 136 0 0 0 73.9 164.1" />
                            <path d="M200 140 C184 122 216 106 200 88 C184 70 216 56 200 40" />
                            <ellipse cx="200" cy="232" rx="42" ry="52" fill="#C8324F" stroke="none" />
                            <circle cx="200" cy="194" r="4.5" fill="#F7F5EC" stroke="none" />
                            <path d="M177 218 Q179 202 190 195" stroke="#1E1A17" stroke-width="4.2" />
                            <g>
                                <path d="M200 328 C205 280 260 228 330 222 C322 285 265 330 200 328 Z" fill="#1E1A17" />
                                <path d="M212 302 C235 275 265 255 298 245" />
                            </g>
                            <g transform="translate(400,0) scale(-1,1)">
                                <path d="M200 328 C205 280 260 228 330 222 C322 285 265 330 200 328 Z" fill="#1E1A17" />
                                <path d="M212 302 C235 275 265 255 298 245" />
                            </g>
                        </g>
                    </svg>
                </span>
                <span class="text-sm font-extrabold tracking-tight uppercase text-[#111111] whitespace-nowrap">
                    KOPI ANOM
                </span>
            </a>

            <nav class="hidden md:flex items-center gap-7" aria-label="Navigasi Utama">
                <a
                    v-for="link in navLinks"
                    :key="link.label"
                    :href="link.href"
                    class="text-xs whitespace-nowrap shrink-0 pb-1 transition-colors"
                    :class="link.active ? 'font-bold text-[#111111] border-b-2 border-[#111111]' : 'font-medium text-[#5E5E5A] hover:text-[#111111] border-b-2 border-transparent'"
                >
                    {{ link.label }}
                </a>
            </nav>

            <div class="flex items-center gap-2.5 shrink-0">
                <a
                    href="#katalog"
                    class="inline-flex items-center gap-1.5 bg-[#111111] text-white text-xs font-semibold px-4 sm:px-5 py-2.5 rounded-full hover:bg-[#2A2A28] transition whitespace-nowrap shrink-0"
                >
                    <span>Pesan Sekarang</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                    </svg>
                </a>

                <a
                    v-if="!isLoggedIn"
                    id="nav-auth-login"
                    href="/login"
                    class="hidden sm:inline-flex items-center gap-1.5 border border-[#D8D5CE] bg-white text-[#111111] text-xs font-semibold px-4 py-2.5 rounded-full hover:border-[#111111] hover:bg-[#F7F6F2] transition whitespace-nowrap shrink-0"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/>
                    </svg>
                    <span>Masuk</span>
                </a>

                <div
                    v-if="isLoggedIn"
                    id="nav-auth-user"
                    class="hidden sm:inline-flex items-center gap-2 border border-[#D8D5CE] bg-white text-[#111111] text-xs font-semibold pl-3.5 pr-1.5 py-1.5 rounded-full shrink-0"
                >
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <span id="nav-auth-name" class="max-w-[120px] truncate font-bold">{{ displayName }}</span>
                    <a
                        v-if="isAdmin"
                        id="nav-admin-link"
                        href="/panel/products"
                        class="px-2.5 py-1 rounded-full bg-[#141413] text-white hover:bg-[#2B2B29] text-[11px] font-bold transition"
                    >
                        Panel Admin
                    </a>
                    <button
                        type="button"
                        id="nav-auth-logout"
                        @click="doLogout"
                        class="px-2.5 py-1 rounded-full bg-[#F2F2F0] hover:bg-red-50 hover:text-red-700 text-[11px] font-bold transition cursor-pointer"
                    >
                        Keluar
                    </button>
                </div>

                <button
                    type="button"
                    id="mobile-menu-toggle"
                    :aria-expanded="mobileOpen ? 'true' : 'false'"
                    aria-label="Buka menu navigasi"
                    @click="mobileOpen = !mobileOpen"
                    class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-[#E5E5E3] bg-white text-[#111111] hover:bg-[#F7F7F5] transition cursor-pointer"
                >
                    <svg v-if="!mobileOpen" id="mobile-icon-open" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>
                    </svg>
                    <svg v-else id="mobile-icon-close" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <div v-show="mobileOpen" id="mobile-menu-panel" class="md:hidden border-t border-[#E5E5E3] bg-[#F2F2F0] px-6 py-3 space-y-1">
            <a
                v-for="link in navLinks"
                :key="link.label"
                :href="link.href"
                data-mobile-nav-link
                @click="mobileOpen = false"
                class="block px-3 py-2 rounded-lg text-xs transition"
                :class="link.active ? 'font-bold bg-white text-[#111111]' : 'font-medium text-[#5E5E5A] hover:bg-white hover:text-[#111111]'"
            >
                {{ link.label }}
            </a>
            <a
                v-if="!isLoggedIn"
                id="mobile-auth-login"
                href="/login"
                data-mobile-nav-link
                @click="mobileOpen = false"
                class="block px-3 py-2 rounded-lg text-xs font-bold text-[#111111] bg-white border border-[#E5E5E3] hover:bg-[#FAF9F6] transition"
            >
                Masuk / Daftar
            </a>
            <div
                v-if="isLoggedIn"
                id="mobile-auth-user"
                class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs bg-white border border-[#E5E5E3]"
            >
                <span id="mobile-auth-name" class="font-bold text-[#111111] truncate">{{ displayName }}</span>
                <div class="flex items-center gap-1.5 shrink-0">
                    <a
                        v-if="isAdmin"
                        id="mobile-admin-link"
                        href="/panel/products"
                        class="px-2.5 py-1 rounded-md bg-[#141413] text-white font-bold text-[11px]"
                    >
                        Panel Admin
                    </a>
                    <button
                        type="button"
                        id="mobile-auth-logout"
                        @click="doLogout"
                        class="px-2.5 py-1 rounded-md bg-red-50 text-red-700 font-bold text-[11px] cursor-pointer"
                    >
                        Keluar
                    </button>
                </div>
            </div>
        </div>
    </header>
</template>
