<script setup>
import { ref, computed, onMounted, onBeforeUnmount, nextTick, watch } from 'vue';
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

// ---- Sliding underline indicator -------------------------------------------
const navRef = ref(null);
const activeIndex = ref(0);
const indicatorStyle = ref({ width: '0px', transform: 'translateX(0px)' });
let manualLockUntil = 0;
let scrollTicking = false;

function syncInitialActiveIndex() {
    const idx = props.navLinks.findIndex((l) => Boolean(l.active));
    activeIndex.value = idx >= 0 ? idx : 0;
}

function updateIndicatorPosition() {
    const navEl = navRef.value;
    if (!navEl) return;
    const links = navEl.querySelectorAll('[data-nav-link]');
    const target = links[activeIndex.value] || links[0];
    if (!target) return;
    indicatorStyle.value = {
        width: `${target.offsetWidth}px`,
        transform: `translateX(${target.offsetLeft}px)`,
    };
}

function onNavLinkClick(idx) {
    manualLockUntil = Date.now() + 700;
    activeIndex.value = idx;
    updateIndicatorPosition();
}

function detectSectionFromScroll() {
    if (Date.now() < manualLockUntil || !props.navLinks.length) return;
    // Only auto-track scroll sections when on homepage (where #katalog / #seduh exist)
    const katalogEl = document.getElementById('katalog');
    const seduhEl = document.getElementById('seduh');
    if (!katalogEl && !seduhEl) return;

    const scrollPos = window.scrollY + 140;
    const seduhIdx = props.navLinks.findIndex((l) => String(l.href || '').includes('#seduh'));
    const katalogIdx = props.navLinks.findIndex((l) => String(l.href || '').includes('#katalog'));

    let nextIdx = 0;
    if (seduhEl && seduhIdx >= 0 && scrollPos >= seduhEl.offsetTop) {
        nextIdx = seduhIdx;
    } else if (katalogEl && katalogIdx >= 0 && scrollPos >= katalogEl.offsetTop) {
        nextIdx = katalogIdx;
    }

    if (nextIdx !== activeIndex.value) {
        activeIndex.value = nextIdx;
        updateIndicatorPosition();
    }
}

function onWindowScroll() {
    if (scrollTicking) return;
    scrollTicking = true;
    requestAnimationFrame(() => {
        detectSectionFromScroll();
        scrollTicking = false;
    });
}

watch(
    () => props.navLinks,
    async () => {
        syncInitialActiveIndex();
        await nextTick();
        updateIndicatorPosition();
    },
    { deep: true, immediate: true }
);

onMounted(() => {
    hydrate();
    syncInitialActiveIndex();
    requestAnimationFrame(() => updateIndicatorPosition());
    window.addEventListener('scroll', onWindowScroll, { passive: true });
    window.addEventListener('resize', updateIndicatorPosition);
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onWindowScroll);
    window.removeEventListener('resize', updateIndicatorPosition);
});
</script>

<template>
    <header class="sticky top-0 z-50 bg-[#F2F2F0]/95 backdrop-blur-sm border-b border-[#E5E5E3]">
        <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between gap-4">
            <a href="/" class="inline-flex items-center gap-2.5 group shrink-0 whitespace-nowrap">
                <span class="w-11 h-11 rounded-full bg-[#F7F5EC] border border-[#E5E5E3] flex items-center justify-center overflow-hidden transition-transform duration-200 group-hover:scale-105">
                    <img :src="'/images/logo.svg'" alt="Logo Kopi Anom" class="w-full h-full object-contain">
                </span>
                <span class="text-sm font-extrabold tracking-tight uppercase text-[#111111] whitespace-nowrap">
                    KOPI ANOM
                </span>
            </a>

            <nav ref="navRef" id="desktop-main-nav" class="relative hidden md:flex items-center gap-7" aria-label="Navigasi Utama">
                <a
                    v-for="(link, idx) in navLinks"
                    :key="link.label"
                    :href="link.href"
                    data-nav-link
                    @click="onNavLinkClick(idx)"
                    class="text-xs whitespace-nowrap shrink-0 pb-1.5 transition-colors"
                    :class="idx === activeIndex ? 'font-bold text-[#111111]' : 'font-medium text-[#5E5E5A] hover:text-[#111111]'"
                >
                    {{ link.label }}
                </a>
                <span
                    id="nav-active-indicator"
                    class="pointer-events-none absolute bottom-0 left-0 h-[2px] bg-[#111111] rounded-full transition-all duration-300 ease-out"
                    :style="indicatorStyle"
                    aria-hidden="true"
                ></span>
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
                v-for="(link, idx) in navLinks"
                :key="link.label"
                :href="link.href"
                data-mobile-nav-link
                @click="onNavLinkClick(idx); mobileOpen = false"
                class="block px-3 py-2 rounded-lg text-xs transition"
                :class="idx === activeIndex ? 'font-bold bg-white text-[#111111]' : 'font-medium text-[#5E5E5A] hover:bg-white hover:text-[#111111]'"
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
