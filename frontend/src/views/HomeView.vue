<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { getBootstrap } from '../bootstrap';
import { PagesApi } from '../api';
import { useSeo } from '../composables/useSeo';
import { useBeranda } from '../composables/useBeranda';
import SiteHeader from '../components/SiteHeader.vue';
import SiteFooter from '../components/SiteFooter.vue';

const boot = getBootstrap();
const data = ref(boot.page === 'home' ? boot.data : null);

async function load() {
    try {
        const res = await PagesApi.home();
        // The API wraps the payload in `{ data: ... }`; the SSR bootstrap hands
        // us the inner object directly. Normalise both shapes.
        data.value = res?.data ?? res ?? null;
    } catch (e) {
        console.error('Gagal memuat beranda', e);
    }
}
if (!data.value) load();

const products = computed(() => data.value?.products || []);
const navLinks = computed(() => (data.value?.navLinks || []).map((l) => ({ ...l })));
const shippingCost = computed(() => data.value?.shippingCost ?? 10000);
const adminWhatsapp = computed(() => data.value?.adminWhatsapp || '');

const b = useBeranda({
    get products() { return products.value; },
    get shippingCost() { return shippingCost.value; },
    get adminWhatsapp() { return adminWhatsapp.value; },
});

useSeo({
    title: 'Kopi Anom — Kopi Petik Merah Lereng Malang & Lacak Batch QR',
    description:
        'Kopi Anom menghadirkan kopi petik ceri merah 100% dari lereng Malang dengan sangrai micro-batch segar, racikan custom blend, dan pelacakan QR tiap kemasan.',
    canonical: typeof window !== 'undefined' ? window.location.origin + '/' : '',
    ogImage: typeof window !== 'undefined' ? window.location.origin + '/images/hero.jpeg' : '/images/hero.jpeg',
    jsonLd: {
        '@context': 'https://schema.org',
        '@type': 'Organization',
        name: 'Kopi Anom',
        url: typeof window !== 'undefined' ? window.location.origin + '/' : '',
        description: 'Kopi petik ceri merah 100% lereng Malang dengan sangrai micro-batch dan pelacakan QR.',
    },
});

// ---- Scroll reveal (port of initScrollReveal) ------------------------------
let observer = null;
function initScrollReveal() {
    const revealTargets = document.querySelectorAll('[data-reveal], [data-reveal-line]');
    if (!revealTargets.length) return;
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        revealTargets.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const isMobile = window.innerWidth < 768;
    const observerOptions = {
        threshold: isMobile ? 0.05 : 0.1,
        rootMargin: isMobile ? '0px 0px -20px 0px' : '0px 0px -36px 0px',
    };
    observer = new IntersectionObserver((entries, obs) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                obs.unobserve(entry.target);
            }
        });
    }, observerOptions);
    requestAnimationFrame(() => {
        revealTargets.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.95) {
                el.classList.add('is-visible');
            } else {
                observer.observe(el);
            }
        });
    });
}

// ---- Recommendation highlights from "cara seduh" links ----------------------
let highlightTimer = null;
const highlightedSets = ref([]); // product card ids

function clearRecommendationHighlights() {
    highlightedSets.value = [];
}

function handleRitualClick(ritual) {
    const targetGrind = ritual.cta_grind;
    const targets = (ritual.recommended_targets || []).map((t) => String(t).trim().toLowerCase()).filter(Boolean);

    products.value.forEach((p) => b.syncProductGrindUI(p.id, targetGrind));
    b.syncBlendUI(b.blendArabica.value); // no-op grind sync; blend grind handled below
    blendGrindFromRitual(targetGrind);

    clearRecommendationHighlights();
    clearTimeout(highlightTimer);

    const highlighted = [];
    products.value.forEach((p) => {
        const cardId = String(p.id || '').toLowerCase();
        const matched = targets.some((t) => !t.startsWith('blend-') && (cardId === t || cardId.startsWith(`${t}-`)));
        if (matched) highlighted.push(p.id);
    });

    const blendTarget = targets.find((t) => t.startsWith('blend-'));
    if (blendTarget) {
        const ratio = Number(blendTarget.replace('blend-', ''));
        if (!Number.isNaN(ratio)) b.syncBlendUI(ratio);
        highlighted.push('__blend__');
    }
    highlightedSets.value = highlighted;

    const scrollTarget = highlighted.length
        ? document.querySelector(`[data-product-card="${highlighted[0]}"]`) ||
          document.querySelector('[data-blend-card]') ||
          document.getElementById('katalog')
        : document.getElementById('katalog');
    scrollTarget?.scrollIntoView({ behavior: 'smooth', block: 'center' });

    highlightTimer = setTimeout(clearRecommendationHighlights, 2000);
}

function blendGrindFromRitual(grind) {
    b.blendGrind.value = grind;
}

function isHighlighted(id) {
    return highlightedSets.value.includes(id);
}

// ---- Mobile menu is handled inside SiteHeader ------------------------------

onMounted(() => {
    // mimic document.documentElement.classList.add('anom-anim-ready')
    if (!window.matchMedia || !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.classList.add('anom-anim-ready');
    }
    requestAnimationFrame(() => initScrollReveal());
    loadSavedUserPrefill();
});

// When the payload arrives asynchronously (dev server / client navigation),
// the hero markup is rendered after mount, so the reveal observer must attach
// to the freshly rendered targets. Without this every [data-reveal] stays at
// opacity 0 and the page looks empty.
watch(data, (value) => {
    if (!value) return;
    requestAnimationFrame(() => initScrollReveal());
});

onBeforeUnmount(() => {
    if (observer) observer.disconnect();
    clearTimeout(highlightTimer);
});

// Shift customer prefill (user name/phone) like syncNavbarAuth
function loadSavedUserPrefill() {
    try {
        const token = localStorage.getItem('kopi_anom_token');
        const rawUser = localStorage.getItem('kopi_anom_user');
        const user = rawUser ? JSON.parse(rawUser) : null;
        if (token && user) {
            if (!b.customer.value.name.trim() && user.name) b.customer.value.name = user.name;
            if (!b.customer.value.phone.trim() && user.phone) b.customer.value.phone = user.phone;
        }
    } catch {
        /* ignore */
    }
}

// Escape closes invoice modal
function onKeydown(e) {
    if (e.key === 'Escape' && b.showInvoice.value) b.closeInvoice();
}
onMounted(() => document.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div v-if="data" class="min-h-screen bg-[#FBF9F5] text-[#181512]">
        <SiteHeader :nav-links="navLinks" />

        <main>
            <!-- ============ HERO ============ -->
            <section id="beranda" class="pt-10 pb-16 sm:pt-14 sm:pb-20 lg:py-20">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                        <div class="lg:col-span-6">
                            <h1
                                class="text-[36px] sm:text-[48px] lg:text-[52px] font-extrabold leading-[1.05] tracking-tight text-[#181512] uppercase"
                                data-reveal
                                style="--reveal-delay: 0ms;"
                            >
                                DARI KEBUN DESA.<br>
                                LANGSUNG KE<br>
                                CANGKIRMU.
                            </h1>

                            <p class="mt-5 text-sm sm:text-[15px] text-[#5C534A] leading-relaxed max-w-lg" data-reveal style="--reveal-delay: 80ms;">
                                Kami tidak menjual kopi massal. Kami menghadirkan kopi dari satu desa di Malang,
                                dipanen 100% petik merah dan dijemur teliti, lalu disangrai segar per batch. Scan
                                kodenya, lihat perjalanannya sampai ke cangkirmu.
                            </p>

                            <div class="mt-7 flex flex-wrap items-center gap-3" data-reveal style="--reveal-delay: 150ms;">
                                <a
                                    href="#katalog"
                                    class="inline-flex items-center gap-2 bg-[#181512] text-white text-xs sm:text-sm font-semibold px-5 sm:px-6 py-3 rounded-lg hover:bg-[#2E2824] transition"
                                >
                                    <span>Pilih Kopi &amp; Racik Sendiri</span>
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>
                                    </svg>
                                </a>

                                <a
                                    href="#standar-3-tahap"
                                    class="inline-flex items-center justify-center bg-white border border-[#E5DFD5] text-[#181512] text-xs sm:text-sm font-semibold px-5 sm:px-6 py-3 rounded-lg hover:bg-[#F3EFE8] transition"
                                >
                                    Lihat Bukti 3 Tahap
                                </a>
                            </div>

                            <div class="mt-7 flex flex-wrap items-center gap-x-5 gap-y-2.5 text-xs font-medium text-[#5C534A]" data-reveal style="--reveal-delay: 210ms;">
                                <span v-for="item in data.heroTrustItems" :key="item" class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-[#5C534A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 6 9 17l-5-5"/>
                                    </svg>
                                    <span>{{ item }}</span>
                                </span>
                            </div>
                        </div>

                        <div class="lg:col-span-6">
                            <div class="relative rounded-2xl overflow-hidden shadow-md bg-[#E8E2D8] aspect-[4/3]" data-reveal style="--reveal-delay: 140ms;">
                                <img
                                    :src="'/images/hero.jpeg'"
                                    alt="Biji kopi sangrai segar Kopi Anom dengan latar pegunungan Malang"
                                    width="1200"
                                    height="900"
                                    fetchpriority="high"
                                    decoding="async"
                                    referrerpolicy="no-referrer"
                                    onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22800%22 height=%22600%22 viewBox=%220 0 800 600%22%3E%3Crect width=%22800%22 height=%22600%22 fill=%22%23E8E2D8%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-weight=%22bold%22 font-size=%2228%22 fill=%22%23181512%22%3EKOPI ANOM - LERENG MALANG%3C/text%3E%3C/svg%3E';"
                                    class="w-full h-full object-cover"
                                    data-reveal-photo
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-transparent pointer-events-none"></div>
                                <div class="absolute bottom-4 left-4 right-4 sm:right-auto sm:max-w-xs bg-[#181512]/85 backdrop-blur-md text-white rounded-xl p-3.5 border border-white/15">
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-[#F2C94C]">
                                        BATCH #1 &bull; LERENG MALANG
                                    </p>
                                    <p class="mt-1 text-xs font-semibold leading-snug">
                                        100% Petik Merah &bull; Sangrai Segar Mingguan
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ============ THREE STAGES ============ -->
            <section id="standar-3-tahap" class="py-16 lg:py-24 relative">
                <div data-reveal-line class="absolute top-0 inset-x-0 h-px bg-[#EDE7DC]/80 pointer-events-none" aria-hidden="true"></div>
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <h2 class="text-2xl sm:text-3xl lg:text-[32px] font-extrabold text-[#181512] tracking-tight mb-12 lg:mb-16" data-reveal>
                        Tiga Tahap yang Membedakan Rasa di Cangkirmu
                    </h2>

                    <div class="space-y-14 lg:space-y-20">
                        <div v-for="stage in data.threeStages" :key="stage.number" class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                            <div class="lg:col-span-6" :class="stage.reverse ? 'lg:order-2' : 'lg:order-1'" data-reveal>
                                <div class="relative rounded-2xl overflow-hidden shadow-sm bg-[#E8E2D8] aspect-[16/10]">
                                    <img
                                        :src="stage.image"
                                        :alt="stage.image_alt"
                                        width="800"
                                        height="500"
                                        decoding="async"
                                        referrerpolicy="no-referrer"
                                        loading="lazy"
                                        :onerror="`this.onerror=null;this.src='data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22800%22 height=%22500%22 viewBox=%220 0 800 500%22%3E%3Crect width=%22800%22 height=%22500%22 fill=%22%23E8E2D8%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-weight=%22bold%22 font-size=%2222%22 fill=%22%23181512%22%3EKOPI ANOM TAHAP ${stage.number}%3C/text%3E%3C/svg%3E';`"
                                        class="w-full h-full object-cover"
                                        data-reveal-photo
                                    >
                                    <a
                                        v-if="stage.has_qr"
                                        href="/batch/anom-04-arg"
                                        class="absolute bottom-4 right-4 bg-white rounded-xl p-2.5 shadow-lg border border-[#E5DFD5] flex flex-col items-center hover:scale-105 transition-transform"
                                    >
                                        <svg class="w-11 h-11 text-[#181512]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M3 3h7v7H3V3zm2 2v3h3V5H5zm9-2h7v7h-7V3zm2 2v3h3V5h-3zM3 14h7v7H3v-7zm2 2v3h3v-3H5zm10-2h2v2h-2v-2zm-3 0h2v3h-2v-3zm5 2h4v2h-4v-2zm-5 3h3v2h-3v-2zm4 0h2v2h-2v-2zm3-5h2v2h-2v-2zm0 5h2v2h-2v-2z"/>
                                        </svg>
                                        <span class="mt-1 text-[8px] font-extrabold uppercase tracking-wider text-[#181512] text-center leading-tight">
                                            SCAN FOR<br>BATCH DETAIL
                                        </span>
                                    </a>
                                </div>
                            </div>

                            <div class="lg:col-span-6" :class="stage.reverse ? 'lg:order-1' : 'lg:order-2'" data-reveal style="--reveal-delay: 90ms;">
                                <div class="inline-block pb-2 relative">
                                    <span class="text-[11px] font-bold uppercase tracking-widest text-[#7A7067]">
                                        {{ stage.overline }}
                                    </span>
                                    <span data-reveal-line style="--reveal-delay: 140ms;" class="absolute left-0 right-0 bottom-0 h-px bg-[#E5DFD5]" aria-hidden="true"></span>
                                </div>

                                <p class="mt-4 text-sm sm:text-[15px] text-[#4A433C] leading-relaxed">
                                    {{ stage.description }}
                                </p>

                                <div class="mt-5 inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-[#F3EFE8] border border-[#E8E2D8] text-xs font-medium text-[#5C534A]">
                                    <svg class="w-3.5 h-3.5 text-[#1E6B52] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 6 9 17l-5-5"/>
                                    </svg>
                                    <span>{{ stage.badge }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ============ KATALOG ============ -->
            <section id="katalog" class="py-16 lg:py-24 relative bg-[#F7F6F2]">
                <div data-reveal-line class="absolute top-0 inset-x-0 h-px bg-[#EDE7DC]/80 pointer-events-none" aria-hidden="true"></div>
                <div id="katalog-racik" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="mb-8 sm:mb-10" data-reveal>
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#141413]">
                            KATALOG &amp; NOTA PESANAN LANGSUNG
                        </p>
                        <h2 class="mt-2 text-2xl sm:text-[32px] font-extrabold tracking-tight text-[#141413] leading-tight">
                            Pilih Varian Murni atau Racik Sendiri
                        </h2>
                        <p class="mt-2 text-xs sm:text-sm text-[#6B6A65] leading-relaxed">
                            Klik tambah pada kopi pilihanmu. Kamu bisa memesan lebih dari satu jenis kopi sekaligus dalam satu pengiriman .
                        </p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        <div class="lg:col-span-8 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <article
                                    v-for="(product, index) in data.products"
                                    :key="product.id"
                                    :data-product-card="product.id"
                                    class="bg-white rounded-2xl p-5 sm:p-6 border border-[#ECEAE4] shadow-[0_2px_12px_rgba(20,20,19,0.03)] flex flex-col justify-between transition-shadow duration-300 hover:shadow-[0_6px_24px_rgba(20,20,19,0.06)]"
                                    :class="isHighlighted(product.id) ? 'ring-2 ring-amber-500 ring-offset-4 shadow-xl' : ''"
                                    data-reveal
                                    :style="`--reveal-delay: ${index * 45}ms;`"
                                >
                                    <div v-if="isHighlighted(product.id)" class="mb-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-extrabold uppercase tracking-wider self-start">
                                        ★ Rekomendasi Cara Seduh
                                    </div>

                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0 flex-1">
                                            <span class="inline-block px-2.5 py-1 rounded-full bg-[#F1F0EC] text-[#5C5B57] text-[10px] font-bold uppercase tracking-wider">
                                                {{ product.badge }}
                                            </span>
                                            <h3 class="mt-2.5 text-base sm:text-[17px] font-bold text-[#141413] tracking-tight leading-snug">
                                                {{ product.name }}
                                            </h3>
                                            <p class="mt-1.5 text-xs text-[#6B6A65] leading-relaxed">
                                                {{ product.description }}
                                            </p>
                                        </div>

                                        <img
                                            :src="product.image"
                                            :alt="`Kemasan kopi ${product.name} — Kopi Anom`"
                                            width="240"
                                            height="240"
                                            decoding="async"
                                            referrerpolicy="no-referrer"
                                            loading="lazy"
                                            onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22240%22 height=%22240%22 viewBox=%220 0 240 240%22%3E%3Crect width=%22240%22 height=%22240%22 fill=%22%23F1F0EC%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-weight=%22bold%22 font-size=%2216%22 fill=%22%23141413%22%3EKOPI ANOM%3C/text%3E%3C/svg%3E';"
                                            class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl object-cover shrink-0 bg-[#F1F0EC] border border-[#ECEAE4]"
                                            data-reveal-photo
                                        >
                                    </div>

                                    <div class="mt-4 flex flex-wrap gap-1.5">
                                        <span v-for="note in product.notes" :key="note" class="px-2.5 py-1 rounded-full bg-[#F4F3EF] text-[#5C5B57] text-[11px] font-medium">
                                            {{ note }}
                                        </span>
                                    </div>

                                    <div class="mt-5">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#8E8C86]">
                                            PILIHAN GILINGAN
                                        </p>
                                        <div class="mt-2 grid grid-cols-3 gap-2">
                                            <button
                                                v-for="grind in data.grindOptions"
                                                :key="grind"
                                                type="button"
                                                data-grind-btn
                                                :data-product-id="product.id"
                                                :data-grind="grind"
                                                @click="b.syncProductGrindUI(product.id, grind)"
                                                class="py-2 px-2 rounded-lg border text-xs font-semibold text-center whitespace-nowrap transition-colors duration-200 cursor-pointer"
                                                :class="grind === (b.selectedGrinds.value[product.id] || product.default_grind)
                                                    ? 'bg-[#141413] text-white border-[#141413]'
                                                    : 'bg-white text-[#5C5B57] border-[#E5E4DF] hover:border-[#141413]/40 hover:text-[#141413]'"
                                            >
                                                {{ grind }}
                                            </button>
                                        </div>
                                    </div>

                                    <div class="mt-5 pt-2 flex items-center justify-between gap-3">
                                        <div class="text-sm font-extrabold text-[#141413]">
                                            Rp {{ Number(product.price).toLocaleString('id-ID') }}
                                            <span class="font-bold text-[#141413]">/ {{ product.weight }}</span>
                                        </div>

                                        <button
                                            type="button"
                                            :data-add-product="product.id"
                                            @click="b.addProduct(product.id)"
                                            class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-[#141413] text-white text-xs font-semibold whitespace-nowrap hover:bg-[#2B2B29] active:scale-[0.98] transition-all duration-200 cursor-pointer shrink-0"
                                        >
                                            + Tambah ke Nota
                                        </button>
                                    </div>
                                </article>
                            </div>

                            <!-- Blend card -->
                            <div
                                data-blend-card
                                class="rounded-2xl bg-[#141413] text-white p-6 sm:p-8 shadow-sm transition-all duration-300"
                                :class="isHighlighted('__blend__') ? 'ring-2 ring-amber-500 ring-offset-4 shadow-xl' : ''"
                                data-reveal
                                style="--reveal-delay: 90ms;"
                            >
                                <div v-if="isHighlighted('__blend__')" class="mb-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-extrabold uppercase tracking-wider self-start">
                                    ★ Rekomendasi Cara Seduh
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-8 items-center">
                                    <div class="md:col-span-6">
                                        <span class="inline-block px-2.5 py-1 rounded-full bg-[#242422] text-[#A8E6CF] text-[10px] font-bold uppercase tracking-wider border border-white/10">
                                            CUSTOM HOUSE BLEND
                                        </span>
                                        <h3 class="mt-3 text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                                            Racik Sendiri
                                        </h3>
                                        <p class="mt-1.5 text-xs text-[#B8B6B0] leading-relaxed">
                                            Atur keseimbangan wangi Arabica dan kekentalan Fine Robusta Malang sesuai seleramu.
                                        </p>

                                        <div class="mt-5">
                                            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider mb-2.5">
                                                <span class="inline-flex items-center gap-1.5 text-[#A8E6CF]">
                                                    <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                                                    <span>ARABICA <span id="blend-arabica-label" class="text-white font-extrabold">{{ b.blendArabica.value }}</span>%</span>
                                                </span>
                                                <span class="inline-flex items-center gap-1.5 text-[#F59E0B]">
                                                    <span>ROBUSTA <span id="blend-robusta-label" class="text-white font-extrabold">{{ b.blendRobusta.value }}</span>%</span>
                                                    <span class="w-2 h-2 rounded-full bg-[#F59E0B]"></span>
                                                </span>
                                            </div>

                                            <input
                                                id="blend-slider"
                                                type="range"
                                                min="10"
                                                max="90"
                                                step="10"
                                                :value="b.blendArabica.value"
                                                @input="b.syncBlendUI($event.target.value)"
                                                aria-label="Persentase Arabica berbanding Robusta"
                                                class="anom-range w-full cursor-pointer"
                                                :style="{ background: b.blendSliderBg.value }"
                                            >
                                        </div>

                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <button
                                                v-for="preset in data.blendPresets"
                                                :key="preset.arabica"
                                                type="button"
                                                :data-blend-preset="preset.arabica"
                                                @click="b.syncBlendUI(preset.arabica)"
                                                class="px-3.5 py-2 rounded-lg border text-xs font-semibold whitespace-nowrap transition-colors duration-200 cursor-pointer"
                                                :class="Number(preset.arabica) === b.blendArabica.value
                                                    ? 'bg-white text-[#141413] border-white'
                                                    : 'bg-[#20201E] text-[#D4D3CE] border-white/15 hover:border-white/40 hover:text-white'"
                                            >
                                                {{ preset.label }}
                                            </button>
                                        </div>
                                    </div>

                                    <div class="md:col-span-6">
                                        <div class="rounded-xl bg-[#1F1F1D] border border-white/10 p-5">
                                            <p class="text-[10px] font-bold uppercase tracking-widest text-[#8E8C86]">
                                                KARAKTER RASA RACIKAN
                                            </p>
                                            <p id="blend-flavor-title" class="mt-1.5 text-sm font-bold text-[#6EE7B7] transition-opacity duration-200">
                                                {{ b.blendFlavor.value.title }}
                                            </p>
                                            <p id="blend-flavor-desc" class="mt-1 text-xs text-[#B8B6B0] transition-opacity duration-200">
                                                {{ b.blendFlavor.value.desc }}
                                            </p>

                                            <p class="mt-4 text-[10px] font-bold uppercase tracking-widest text-[#8E8C86]">
                                                PILIHAN GILINGAN
                                            </p>
                                            <div class="mt-2 grid grid-cols-3 gap-2">
                                                <button
                                                    v-for="grind in data.grindOptions"
                                                    :key="grind"
                                                    type="button"
                                                    :data-blend-grind="grind"
                                                    @click="b.blendGrind.value = grind"
                                                    class="py-2 px-2 rounded-lg border text-xs font-semibold text-center whitespace-nowrap transition-colors duration-200 cursor-pointer"
                                                    :class="grind === b.blendGrind.value
                                                        ? 'bg-white text-[#141413] border-white'
                                                        : 'bg-[#282825] text-[#D4D3CE] border-white/15 hover:border-white/40'"
                                                >
                                                    {{ grind }}
                                                </button>
                                            </div>

                                            <div class="mt-5 pt-4 border-t border-white/10 flex items-center justify-between gap-3">
                                                <div>
                                                    <span id="blend-price-label" class="text-base font-extrabold text-white">{{ b.formatRupiah(b.blendPrice.value) }}</span>
                                                    <span class="text-xs text-[#8E8C86]"> / 200g</span>
                                                </div>

                                                <button
                                                    type="button"
                                                    id="add-custom-blend-btn"
                                                    @click="b.addCustomBlend()"
                                                    class="px-4 py-2.5 rounded-lg bg-white text-[#141413] text-xs font-bold whitespace-nowrap hover:bg-[#F1F0EC] active:scale-[0.98] transition-all duration-200 cursor-pointer"
                                                >
                                                    + Tambah Racikan ke Nota
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============ NOTA + SHIPPING ASIDE ============ -->
                        <aside aria-label="Nota Pesanan dan Pengiriman" class="lg:col-span-4 lg:sticky lg:top-24 space-y-5">
                            <div class="bg-white rounded-2xl p-6 border border-[#ECEAE4] shadow-[0_2px_12px_rgba(20,20,19,0.03)]" data-reveal style="--reveal-delay: 60ms;">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-base font-extrabold text-[#141413] leading-snug">
                                        Nota Pesanan<br>Kopi Anom
                                    </h3>
                                    <span id="nota-item-badge" class="px-2.5 py-1 rounded-full bg-[#F4F3EF] text-[#141413] text-[11px] font-bold shrink-0">
                                        {{ b.totalQty.value }} Item
                                    </span>
                                </div>

                                <div v-show="b.totalQty.value === 0" id="nota-empty-state" class="mt-5 py-6 px-4 rounded-xl border border-dashed border-[#DEDCD5] bg-[#FAF9F6] text-center">
                                    <div class="w-10 h-10 mx-auto rounded-full bg-[#F1F0EC] text-[#5C5B57] flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
                                        </svg>
                                    </div>
                                    <p class="mt-3 text-xs font-bold text-[#141413]">Nota Pesanan Masih Kosong</p>
                                    <p class="mt-1 text-[11px] text-[#6B6A65] leading-relaxed">
                                        Pilih varian kopi murni atau atur racikan sendirimu di kolom sebelah kiri untuk mengisi nota pesanan.
                                    </p>
                                </div>

                                <div v-show="b.totalQty.value > 0" id="nota-active-content">
                                    <div id="nota-items-list" class="mt-4 max-h-52 overflow-y-auto pr-1 space-y-3 divide-y divide-[#F1F0EC]">
                                        <div
                                            v-for="(item, idx) in b.cart.value"
                                            :key="item.key"
                                            class="pt-3 first:pt-0 flex items-start justify-between gap-2.5"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <p class="text-xs font-bold text-[#141413] truncate">{{ item.name }}</p>
                                                <p class="text-[11px] text-[#7A7872] mt-0.5">{{ item.grind }} &bull; {{ item.weight }}</p>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <div class="inline-flex items-center rounded-md border border-[#E5E4DF] bg-[#F7F6F2]">
                                                    <button type="button" :data-qty-dec="idx" aria-label="Kurangi jumlah" @click="b.decQty(idx)" class="w-5 h-5 flex items-center justify-center text-xs font-bold text-[#141413] hover:bg-[#ECEAE4] rounded-l-md cursor-pointer">-</button>
                                                    <span class="px-1.5 text-[11px] font-bold text-[#141413]">{{ item.qty }}</span>
                                                    <button type="button" :data-qty-inc="idx" aria-label="Tambah jumlah" @click="b.incQty(idx)" class="w-5 h-5 flex items-center justify-center text-xs font-bold text-[#141413] hover:bg-[#ECEAE4] rounded-r-md cursor-pointer">+</button>
                                                </div>
                                                <span class="text-xs font-bold text-[#141413] min-w-[68px] text-right">{{ b.formatRupiah(item.price * item.qty) }}</span>
                                                <button type="button" :data-remove-idx="idx" aria-label="Hapus item" @click="b.removeItem(idx)" class="w-5 h-5 rounded flex items-center justify-center text-[#9E9C96] hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer">&times;</button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-4 pt-3.5 border-t border-[#ECEAE4]">
                                        <form class="flex items-center gap-1.5" @submit.prevent="b.applyVoucher()">
                                            <input
                                                id="nota-voucher-input"
                                                type="text"
                                                v-model="b.voucherCodeInput.value"
                                                :disabled="b.voucherLoading.value"
                                                placeholder="Punya kode redeem?"
                                                aria-label="Kode redeem voucher"
                                                class="min-w-0 flex-1 px-3 py-2 rounded-lg border border-[#E5E4DF] bg-[#FAF9F6] text-xs uppercase text-[#141413] placeholder:normal-case placeholder:text-[#A3A19B] focus:outline-none focus:border-[#141413] transition-colors"
                                            >
                                            <button
                                                type="submit"
                                                id="nota-voucher-apply-btn"
                                                :disabled="b.voucherLoading.value"
                                                class="px-3 py-2 rounded-lg bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition-colors shrink-0 cursor-pointer disabled:opacity-50"
                                            >
                                                {{ b.voucherLoading.value ? '...' : 'Pakai' }}
                                            </button>
                                        </form>
                                        <div v-if="b.appliedVoucher.value" class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-emerald-700 font-semibold">
                                            <span class="truncate">{{ b.voucherSuccess.value }}</span>
                                            <button
                                                type="button"
                                                @click="b.removeVoucher()"
                                                class="text-[#6B6A65] hover:text-red-600 underline shrink-0 cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                        <p v-else-if="b.voucherError.value" id="nota-voucher-error" class="mt-1.5 text-[11px] font-medium text-red-600">
                                            {{ b.voucherError.value }}
                                        </p>
                                    </div>

                                    <div class="mt-4 pt-4 border-t border-[#ECEAE4] space-y-2 text-xs">
                                        <div class="flex items-center justify-between text-[#6B6A65]">
                                            <span>Subtotal</span>
                                            <span id="nota-subtotal" class="font-semibold text-[#141413]">{{ b.formatRupiah(b.subtotal.value) }}</span>
                                        </div>
                                        <div class="flex items-center justify-between text-[#6B6A65]">
                                            <span id="nota-shipping-label">{{ b.shippingLabel.value }}</span>
                                            <span id="nota-shipping" class="font-semibold text-[#141413]">{{ b.formatRupiah(b.shippingCost.value) }}</span>
                                        </div>
                                        <div v-if="b.discountAmount.value > 0" class="flex items-center justify-between text-emerald-700">
                                            <span>Diskon ({{ b.appliedVoucher.value?.code }})</span>
                                            <span id="nota-discount" class="font-semibold">-{{ b.formatRupiah(b.discountAmount.value) }}</span>
                                        </div>
                                    </div>

                                    <div class="mt-4 pt-4 border-t border-[#ECEAE4] flex items-center justify-between">
                                        <span class="text-sm font-extrabold text-[#141413]">Total</span>
                                        <span id="nota-total" class="text-base font-extrabold text-[#141413]">{{ b.formatRupiah(b.grandTotal.value) }}</span>
                                    </div>

                                    <div id="nota-etd" class="mt-4 py-2.5 px-3.5 rounded-xl bg-[#F4F3EF] text-center text-[11px] font-medium text-[#5C5B57]">
                                        {{ b.shippingEtd.value }}
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white rounded-2xl p-6 border border-[#ECEAE4] shadow-[0_2px_12px_rgba(20,20,19,0.03)]" data-reveal style="--reveal-delay: 120ms;">
                                <h3 class="text-base font-extrabold text-[#141413]">
                                    Pengiriman Langsung
                                </h3>

                                <form id="shipping-form" class="mt-4 space-y-3.5" novalidate @submit.prevent="b.checkout()">
                                    <div>
                                        <label for="nama-penerima" class="block text-[11px] font-semibold text-[#5C5B57] mb-1.5">
                                            Nama Penerima
                                        </label>
                                        <input
                                            id="nama-penerima"
                                            type="text"
                                            v-model="b.customer.value.name"
                                            @input="b.saveCustomer()"
                                            required
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#E5E4DF] bg-white text-xs text-[#141413] placeholder:text-[#A3A19B] focus:outline-none focus:border-[#141413] transition-colors"
                                            placeholder="Nama lengkap penerima"
                                        >
                                    </div>

                                    <div class="relative">
                                        <label for="destination-search" class="block text-[11px] font-semibold text-[#5C5B57] mb-1.5">
                                            Kota / Kecamatan Tujuan (Cek Ongkir)
                                        </label>
                                        <input
                                            id="destination-search"
                                            type="text"
                                            autocomplete="off"
                                            :value="b.destinationSearch.value"
                                            @input="b.onDestinationInput($event.target.value)"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#E5E4DF] bg-white text-xs text-[#141413] placeholder:text-[#A3A19B] focus:outline-none focus:border-[#141413] transition-colors"
                                            placeholder="Ketik nama kota/kecamatan (min. 2 huruf)"
                                        >
                                        <input id="destination-id" type="hidden" :value="b.destinationId.value">
                                        <div
                                            v-show="b.showDestinationResults.value"
                                            id="destination-results"
                                            class="absolute z-20 left-0 right-0 mt-1 max-h-48 overflow-y-auto rounded-lg border border-[#E5E4DF] bg-white shadow-lg divide-y divide-[#F1F0EC]"
                                        >
                                            <template v-if="b.destinationResults.value.length === 0">
                                                <div class="px-3 py-2 text-[11px] text-[#7A7872]">Lokasi tidak ditemukan.</div>
                                            </template>
                                            <template v-else>
                                                <button
                                                    v-for="loc in b.destinationResults.value"
                                                    :key="loc.id"
                                                    type="button"
                                                    :data-dest-id="loc.id"
                                                    :data-dest-label="loc.label"
                                                    :data-dest-zip="loc.zip_code || ''"
                                                    @click="b.pickDestination(loc)"
                                                    class="w-full text-left px-3 py-2 text-[11px] text-[#141413] hover:bg-[#F7F6F2] transition-colors cursor-pointer"
                                                >
                                                    {{ loc.label }}
                                                </button>
                                            </template>
                                        </div>
                                        <p id="shipping-status-text" class="mt-1 text-[10px] text-[#7A7872]">
                                            {{ b.shippingStatusText.value }}
                                        </p>
                                    </div>

                                    <div>
                                        <label for="shipping-service-select" class="block text-[11px] font-semibold text-[#5C5B57] mb-1.5">
                                            Pilih Kurir &amp; Layanan
                                        </label>
                                        <select
                                            id="shipping-service-select"
                                            :disabled="b.shippingServices.value.length === 0"
                                            :value="b.shippingServiceIndex.value"
                                            @change="b.onServiceChange($event.target.value)"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#E5E4DF] bg-white text-xs text-[#141413] focus:outline-none focus:border-[#141413] transition-colors disabled:bg-[#F7F6F2] disabled:text-[#8E8C86]"
                                        >
                                            <template v-if="b.shippingServices.value.length === 0">
                                                <option value="">Default Malang — {{ b.formatRupiah(b.shippingCost.value) }}</option>
                                            </template>
                                            <template v-else>
                                                <option
                                                    v-for="(rate, idx) in b.shippingServices.value"
                                                    :key="idx"
                                                    :value="idx"
                                                >
                                                    {{ (rate.code || '').toUpperCase() }} {{ rate.service }} — {{ b.formatRupiah(rate.cost) }}{{ rate.etd ? ` (${rate.etd})` : '' }}
                                                </option>
                                            </template>
                                        </select>
                                    </div>

                                    <div>
                                        <label for="alamat-lengkap" class="block text-[11px] font-semibold text-[#5C5B57] mb-1.5">
                                            Alamat Lengkap
                                        </label>
                                        <input
                                            id="alamat-lengkap"
                                            type="text"
                                            v-model="b.customer.value.address"
                                            @input="b.saveCustomer()"
                                            required
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#E5E4DF] bg-white text-xs text-[#141413] placeholder:text-[#A3A19B] focus:outline-none focus:border-[#141413] transition-colors"
                                            placeholder="Jalan, Kecamatan, Kota"
                                        >
                                    </div>

                                    <div>
                                        <label for="kode-pos" class="block text-[11px] font-semibold text-[#5C5B57] mb-1.5">
                                            Kode Pos
                                        </label>
                                        <input
                                            id="kode-pos"
                                            type="text"
                                            v-model="b.customer.value.postalCode"
                                            @input="b.saveCustomer()"
                                            required
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#E5E4DF] bg-white text-xs text-[#141413] placeholder:text-[#A3A19B] focus:outline-none focus:border-[#141413] transition-colors"
                                            placeholder="Contoh: 65111"
                                        >
                                    </div>

                                    <div>
                                        <label for="nomor-telepon" class="block text-[11px] font-semibold text-[#5C5B57] mb-1.5">
                                            Nomor Telepon
                                        </label>
                                        <input
                                            id="nomor-telepon"
                                            type="tel"
                                            v-model="b.customer.value.phone"
                                            @input="b.saveCustomer()"
                                            required
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#E5E4DF] bg-white text-xs text-[#141413] placeholder:text-[#A3A19B] focus:outline-none focus:border-[#141413] transition-colors"
                                            placeholder="0812 xxxx xxxx"
                                        >
                                    </div>

                                    <p v-show="b.formError.value" id="form-error-msg" class="text-[11px] font-semibold text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{{ b.formError.value }}</p>

                                    <button
                                        type="submit"
                                        id="checkout-btn"
                                        class="mt-2 w-full py-3 px-4 rounded-lg bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] active:scale-[0.99] transition-all duration-200 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        Lanjutkan Pembayaran
                                    </button>
                                </form>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

            <!-- ============ CARA SEDUH ============ -->
            <section id="seduh" class="py-16 lg:py-24 relative">
                <div data-reveal-line class="absolute top-0 inset-x-0 h-px bg-[#EDE7DC]/80 pointer-events-none" aria-hidden="true"></div>
                <div id="cara-seduh" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div data-reveal>
                        <span class="inline-block px-3 py-1 rounded-full bg-[#EFEBE3] text-[#7A7067] text-[10px] font-bold uppercase tracking-wider">
                            DARI ROASTERY KE CANGKIRMU
                        </span>
                        <h2 class="mt-3 text-2xl sm:text-3xl lg:text-[32px] font-extrabold text-[#181512] tracking-tight">
                            Tiga Ritual Seduh di Rumah: Tanpa Alat Mahal pun Tetap Nikmat
                        </h2>
                        <p class="mt-2 text-xs sm:text-sm text-[#625A52]">
                            Biji petik merah yang disangrai segar selalu jujur di cangkir. Pilih gaya ngopi harianmu dan lihat panduan gilingan yang paling pas.
                        </p>
                    </div>

                    <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-6">
                        <article
                            v-for="(ritual, index) in data.brewingRituals"
                            :key="index"
                            class="flex flex-col rounded-2xl p-6"
                            :class="ritual.dark ? 'bg-[#191E22] text-white shadow-lg' : 'bg-white border border-[#E8E2D8] text-[#181512] shadow-sm'"
                            data-reveal
                            :style="`--reveal-delay: ${index * 70}ms;`"
                        >
                            <span v-if="ritual.badge_top" class="inline-block self-start px-2.5 py-0.5 rounded-full bg-[#F2C94C] text-[#181512] text-[9px] font-extrabold uppercase tracking-wider mb-2">
                                {{ ritual.badge_top }}
                            </span>

                            <span class="text-[10px] font-bold uppercase tracking-wider" :class="ritual.dark ? 'text-[#8B949E]' : 'text-[#8C8278]'">
                                {{ ritual.saran }}
                            </span>

                            <div class="mt-3 rounded-xl overflow-hidden aspect-[16/10]" :class="ritual.dark ? 'bg-[#22292E]' : 'bg-[#EFEBE3]'">
                                <img
                                    :src="ritual.image"
                                    :alt="ritual.image_alt"
                                    width="600"
                                    height="375"
                                    decoding="async"
                                    referrerpolicy="no-referrer"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22600%22 height=%22380%22 viewBox=%220 0 600 380%22%3E%3Crect width=%22600%22 height=%22380%22 fill=%22%23EFEBE3%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-weight=%22bold%22 font-size=%2218%22 fill=%22%23181512%22%3EPANDUAN SEDUH KOPI ANOM%3C/text%3E%3C/svg%3E';"
                                    class="w-full h-full object-cover"
                                    data-reveal-photo
                                >
                            </div>

                            <h3 class="mt-4 text-lg font-extrabold tracking-tight" :class="ritual.dark ? 'text-white' : 'text-[#181512]'">
                                {{ ritual.title }}
                            </h3>

                            <p class="mt-2 text-xs leading-relaxed" :class="ritual.dark ? 'text-[#A3ABB2]' : 'text-[#5C534A]'">
                                {{ ritual.description }}
                            </p>

                            <div class="mt-5 p-3.5 rounded-xl text-[11px]" :class="ritual.dark ? 'bg-[#22292E] border border-[#303940]' : 'bg-[#FAF8F4] border border-[#ECE7DF]'">
                                <p class="font-bold" :class="ritual.dark ? 'text-white' : 'text-[#181512]'">
                                    Pasangan Terbaik:
                                </p>
                                <p class="mt-0.5" :class="ritual.dark ? 'text-[#C9D1D9]' : 'text-[#5C534A]'">
                                    {{ ritual.best_pair }}
                                </p>
                            </div>

                            <a
                                href="#katalog"
                                :data-ritual-grind="ritual.cta_grind"
                                :data-ritual-targets="(ritual.recommended_targets || []).join(',')"
                                @click.prevent="handleRitualClick(ritual)"
                                class="mt-auto pt-5 inline-flex items-center text-xs font-bold transition"
                                :class="ritual.dark ? 'text-[#4ADE80] hover:text-[#6EE7B7]' : 'text-[#181512] hover:underline'"
                            >
                                {{ ritual.cta }}
                            </a>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <SiteFooter :admin-whatsapp="adminWhatsapp" />

        <!-- ============ INVOICE MODAL ============ -->
        <div
            v-show="b.showInvoice.value"
            id="invoice-modal"
            class="fixed inset-0 z-50 items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
            :class="b.showInvoice.value ? 'flex' : 'hidden'"
            role="dialog"
            aria-modal="true"
            aria-labelledby="invoice-modal-title"
            @click.self="b.closeInvoice()"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white border border-[#ECEAE4] p-6 sm:p-7 shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-4 pb-4 border-b border-[#ECEAE4]">
                    <div>
                        <span id="invoice-number-badge" class="inline-block px-2.5 py-0.5 rounded-full bg-[#F1F0EC] text-[#141413] text-[10px] font-extrabold uppercase tracking-wider">
                            INVOICE #{{ b.invoice.value.code }}
                        </span>
                        <h3 id="invoice-modal-title" class="mt-1.5 text-lg font-extrabold text-[#141413]">
                            Ringkasan Nota &amp; Pembayaran QRIS
                        </h3>
                    </div>
                    <button
                        type="button"
                        id="close-invoice-modal"
                        aria-label="Tutup modal pembayaran"
                        @click="b.closeInvoice()"
                        class="w-8 h-8 rounded-lg border border-[#E5E4DF] bg-[#F7F6F2] text-[#5C5B57] hover:text-[#141413] flex items-center justify-center transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="mt-4 p-3.5 rounded-xl bg-[#F7F6F2] border border-[#ECEAE4] text-xs space-y-1">
                    <p class="font-bold text-[#141413]" id="invoice-customer-name">{{ b.invoice.value.name }}</p>
                    <p class="text-[#6B6A65]"><span id="invoice-customer-address">{{ b.invoice.value.address }}</span> (Kode Pos: <span id="invoice-customer-postal">{{ b.invoice.value.postalCode }}</span>)</p>
                    <p class="text-[#6B6A65]" id="invoice-customer-phone">{{ b.invoice.value.phone }}</p>
                </div>

                <div id="invoice-items-summary" class="mt-4 space-y-2 text-xs max-h-40 overflow-y-auto pr-1">
                    <div
                        v-for="(item, i) in b.invoice.value.items"
                        :key="i"
                        class="flex items-start justify-between gap-3 py-1.5 border-b border-[#F1F0EC] last:border-0"
                    >
                        <div>
                            <p class="font-bold text-[#141413]">{{ item.qty }}&times; {{ item.name }}</p>
                            <p class="text-[11px] text-[#6B6A65]">{{ item.grind }} &bull; {{ item.weight }}</p>
                        </div>
                        <span class="font-bold text-[#141413]">{{ b.formatRupiah(item.price * item.qty) }}</span>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-[#ECEAE4] space-y-1.5 text-xs">
                    <div class="flex justify-between text-[#6B6A65]">
                        <span>Subtotal</span>
                        <span id="invoice-subtotal" class="font-semibold text-[#141413]">{{ b.formatRupiah(b.invoice.value.subtotal) }}</span>
                    </div>
                    <div class="flex justify-between text-[#6B6A65]">
                        <span id="invoice-shipping-label">{{ b.invoice.value.shippingLabel }}</span>
                        <span id="invoice-shipping-cost" class="font-semibold text-[#141413]">{{ b.formatRupiah(b.invoice.value.shippingCost) }}</span>
                    </div>
                    <div v-if="b.invoice.value.discountAmount > 0" class="flex justify-between text-emerald-700">
                        <span>Diskon Voucher ({{ b.invoice.value.voucherCode }})</span>
                        <span id="invoice-discount" class="font-semibold">-{{ b.formatRupiah(b.invoice.value.discountAmount) }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-[#ECEAE4] text-sm font-extrabold text-[#141413]">
                        <span>Total Pembayaran</span>
                        <span id="invoice-grand-total">{{ b.formatRupiah(b.invoice.value.grandTotal) }}</span>
                    </div>
                </div>

                <div class="mt-5 p-4 rounded-xl border border-[#ECEAE4] bg-[#FAF9F6] flex flex-col sm:flex-row items-center gap-4">
                    <div class="p-2.5 bg-white rounded-xl border border-[#E5E4DF] shrink-0">
                        <svg class="w-24 h-24 text-[#141413]" viewBox="0 0 24 24" fill="currentColor" aria-label="QRIS Kopi Anom">
                            <path d="M3 3h7v7H3V3zm2 2v3h3V5H5zm9-2h7v7h-7V3zm2 2v3h3V5h-3zM3 14h7v7H3v-7zm2 2v3h3v-3H5zm10-2h2v2h-2v-2zm-3 0h2v3h-2v-3zm5 2h4v2h-4v-2zm-5 3h3v2h-3v-2zm4 0h2v2h-2v-2zm3-5h2v2h-2v-2zm0 5h2v2h-2v-2z"/>
                        </svg>
                    </div>
                    <div class="text-center sm:text-left">
                        <span class="inline-block px-2 py-0.5 rounded bg-[#141413] text-white text-[10px] font-extrabold tracking-wider">QRIS KOPI ANOM</span>
                        <p class="mt-1.5 text-xs font-bold text-[#141413]">Scan untuk bayar via GoPay, OVO, Dana, atau M-Banking</p>
                        <p class="mt-1 text-[11px] text-[#6B6A65]">Setelah transfer, klik tombol di bawah agar tim roastery langsung memproses sangrai &amp; pengiriman.</p>
                    </div>
                </div>

                <div class="mt-5 flex flex-col sm:flex-row gap-2.5">
                    <a
                        id="whatsapp-confirm-link"
                        :href="b.invoice.value.whatsappHref"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex-1 inline-flex items-center justify-center gap-2 py-3 px-4 rounded-lg bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition"
                    >
                        <span>Kirim Pesanan ke WhatsApp Admin</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="max-w-7xl mx-auto px-6 py-24 text-center text-sm text-[#6B6A65]">
        Memuat katalog…
    </div>
</template>
