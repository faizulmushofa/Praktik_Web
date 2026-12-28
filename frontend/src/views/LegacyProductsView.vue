<script setup>
import { ref, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { useSeo } from '../composables/useSeo';

useSeo({
    title: 'Kopi Nusantara — Cerita Baik dari Setiap Seduhan',
    description: 'Kopi Nusantara menghadirkan biji kopi pilihan dari berbagai daerah Indonesia, diproses dengan penuh perhatian.',
    robots: 'noindex, follow',
});

// ---------------------------------------------------------------------------
// Port of public/js/script.js (legacy Kopi Nusantara landing page).
// Markup + classes mirror resources/views/product-page.php 1:1.
// ---------------------------------------------------------------------------
const products = ref([]);
const loadError = ref(false);
const loading = ref(true);
const menuOpen = ref(false);
const openDetails = ref({}); // detailId -> boolean

function refreshIcons() {
    if (window.lucide) {
        window.lucide.createIcons();
    }
}

function slugify(text) {
    return String(text || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function formatRupiah(number) {
    return 'Rp ' + Number(number).toLocaleString('id-ID');
}

async function loadProducts() {
    loading.value = true;
    loadError.value = false;

    try {
        const response = await fetch('/api/products', {
            headers: {
                Accept: 'application/json',
                ...(localStorage.getItem('kopi_anom_token')
                    ? { Authorization: `Bearer ${localStorage.getItem('kopi_anom_token')}` }
                    : {}),
            },
        });

        if (response.status === 401) {
            products.value = [];
            loadError.value = false;
            loading.value = false;
            authRequired.value = true;
            await nextTick();
            refreshIcons();
            return;
        }

        if (!response.ok) throw new Error(`HTTP error ${response.status}`);

        const list = await response.json();
        products.value = Array.isArray(list) ? list : [];
        if (products.value.length === 0) empty.value = true;
        else empty.value = false;
    } catch (error) {
        console.error('Gagal memuat produk dari API:', error);
        loadError.value = true;
    } finally {
        loading.value = false;
        await nextTick();
        refreshIcons();
    }
}

const authRequired = ref(false);
const empty = ref(false);

function toggleDetail(name) {
    const detailId = 'detail-' + slugify(name);
    openDetails.value[detailId] = !openDetails.value[detailId];
}

function toggleMenu() {
    menuOpen.value = !menuOpen.value;
    refreshIcons();
}

function closeMenu() {
    menuOpen.value = false;
    refreshIcons();
}

let lucideScript = null;

onMounted(async () => {
    // Legacy page loaded Lucide from unpkg (`lucide@latest`).
    lucideScript = document.createElement('script');
    lucideScript.src = 'https://unpkg.com/lucide@latest';
    lucideScript.onload = () => refreshIcons();
    document.body.appendChild(lucideScript);

    await loadProducts();
});

onBeforeUnmount(() => {
    lucideScript?.remove();
});
</script>

<template>
    <div class="legacy-kopi-nusantara bg-paper font-sans leading-[1.65] text-ink">
        <header
            class="flex min-h-[82px] items-center justify-between gap-7 border-b border-line bg-paper px-[clamp(22px,7vw,108px)] max-[760px]:flex-wrap max-[760px]:gap-3 max-[760px]:py-[14px]">

            <a href="#beranda" aria-label="Kopi Nusantara, beranda"
                class="inline-flex items-center gap-2.5 whitespace-nowrap text-[16px] tracking-[-0.04em] text-ink no-underline">
                <span aria-hidden="true" class="grid size-[37px] place-items-center rounded-full bg-[#ede4d7]">
                    <i data-lucide="coffee" class="size-4.5 text-coffee"></i>
                </span>
                <span>
                    Kopi <strong class="font-bold">Nusantara</strong>
                </span>
            </a>

            <button id="menu-toggle" type="button" :aria-expanded="String(menuOpen)" aria-controls="main-nav"
                aria-label="Menu navigasi"
                class="hidden max-[760px]:flex justify-center items-center size-9 rounded border border-line bg-[#fcfaf6] cursor-pointer text-ink"
                @click="toggleMenu">
                <i :data-lucide="menuOpen ? 'x' : 'menu'" class="size-5"></i>
            </button>

            <nav id="main-nav" aria-label="Navigasi utama"
                :class="[
                    'max-[760px]:order-3 max-[760px]:w-full max-[760px]:border-t max-[760px]:border-line max-[760px]:pt-3',
                    menuOpen ? '' : 'max-[760px]:hidden',
                ]">
                <ul class="flex list-none gap-[clamp(18px,3vw,42px)] max-[760px]:flex-col max-[760px]:gap-3">
                    <li>
                        <a href="#beranda" @click="closeMenu"
                            class="text-[13px] text-[#5f574e] no-underline transition-colors duration-200 hover:text-[#a1663c] max-[760px]:block max-[760px]:py-1">
                            Beranda
                        </a>
                    </li>
                    <li>
                        <a href="#tentang" @click="closeMenu"
                            class="text-[13px] text-[#5f574e] no-underline transition-colors duration-200 hover:text-[#a1663c] max-[760px]:block max-[760px]:py-1">
                            Tentang Kami
                        </a>
                    </li>
                    <li>
                        <a href="#produk" @click="closeMenu"
                            class="text-[13px] text-[#5f574e] no-underline transition-colors duration-200 hover:text-[#a1663c] max-[760px]:block max-[760px]:py-1">
                            Produk
                        </a>
                    </li>
                    <li>
                        <a href="#kontak" @click="closeMenu"
                            class="text-[13px] text-[#5f574e] no-underline transition-colors duration-200 hover:text-[#a1663c] max-[760px]:block max-[760px]:py-1">
                            Kontak
                        </a>
                    </li>
                </ul>
            </nav>

            <a href="#produk"
                class="inline-flex items-center justify-center gap-2 rounded-[3px] border border-coffee bg-coffee px-[19px] py-[13px] text-[12px] font-semibold tracking-[0.02em] text-white no-underline transition duration-200 hover:-translate-y-0.5 hover:bg-coffee-dark max-[760px]:hidden">
                Jelajahi Produk
                <i data-lucide="arrow-up-right" class="size-3.5"></i>
            </a>
        </header>

        <main>
            <section id="beranda"
                class="grid min-h-[570px] grid-cols-2 items-center gap-[8%] bg-cream px-[clamp(22px,10vw,150px)] pb-[76px] pt-[65px] max-[760px]:grid-cols-1 max-[760px]:gap-[38px] max-[760px]:pb-[55px] max-[760px]:pt-[58px]">

                <div class="max-w-[490px]">
                    <p class="mb-5 flex items-center gap-[9px] text-[10px] font-bold uppercase tracking-[0.16em] text-[#8c6848]">
                        <span class="h-px w-[19px] bg-[#a77950]"></span>
                        Dari kebun lokal, untuk semua
                    </p>

                    <h1
                        class="mb-5 max-w-[500px] font-serif text-[clamp(42px,5.2vw,69px)] font-medium leading-[1.12] tracking-[-0.045em] max-[390px]:text-[40px]">
                        Merayakan cerita
                        <em class="font-medium not-italic text-[#936a49]">di setiap</em>
                        seduhan.
                    </h1>

                    <p class="mb-[26px] max-w-[440px] text-[14px] leading-[1.85] text-muted">
                        Kami membawa kekayaan rasa kopi Indonesia ke dalam cangkir Anda—dengan biji pilihan, proses yang
                        bertanggung jawab, dan penghormatan pada para petani.
                    </p>

                    <div
                        class="flex flex-wrap items-center gap-6 max-[390px]:flex-col max-[390px]:items-start max-[390px]:gap-[15px]">
                        <a href="#produk"
                            class="inline-flex items-center justify-center gap-2 rounded-[3px] border border-coffee bg-coffee px-[19px] py-[13px] text-[12px] font-semibold tracking-[0.02em] text-white no-underline transition duration-200 hover:-translate-y-0.5 hover:bg-coffee-dark">
                            Temukan Kopi Kami
                            <i data-lucide="arrow-right" class="size-3.5"></i>
                        </a>

                        <a href="#tentang"
                            class="border-b border-[#c5b5a4] pb-[3px] text-[12px] font-semibold text-coffee no-underline transition-colors duration-200 hover:text-[#a1663c]">
                            Kenali perjalanan kami
                        </a>
                    </div>

                    <div class="mt-11 flex items-center gap-2.5 text-[10px] uppercase tracking-[0.08em] text-[#81786e]">
                        <i data-lucide="sparkle" class="size-3.5 text-[#a87b52]"></i>
                        <span>100% biji kopi pilihan Indonesia</span>
                    </div>
                </div>

                <div class="relative min-h-[390px] overflow-hidden bg-[#e6d6c1] max-[760px]:min-h-[340px]">
                    <img :src="'/image/kopi-nusantara.jpg'" alt="Foto secangkir kopi Nusantara"
                        class="block h-[390px] w-full object-cover max-[760px]:h-[340px]">
                    <span class="absolute bottom-[19px] text-[8px] font-bold tracking-[0.17em] text-[#795f49]">
                        DIRACIK DENGAN HATI · SEJAK 2018
                    </span>
                </div>
            </section>

            <section id="tentang"
                class="grid grid-cols-2 gap-[10%] px-[clamp(22px,10vw,150px)] pb-24 pt-[100px] max-[760px]:grid-cols-1 max-[760px]:gap-[23px] max-[760px]:pb-[65px] max-[760px]:pt-[68px]">
                <div>
                    <p class="mb-5 flex items-center gap-[9px] text-[10px] font-bold uppercase tracking-[0.16em] text-[#8c6848]">
                        Tentang Kopi Nusantara
                    </p>
                    <h2 class="font-serif text-[clamp(34px,4vw,48px)] font-medium leading-[1.2] tracking-[-0.045em]">
                        Lebih dari sekadar kopi.
                        <br>
                        <em class="font-medium not-italic text-[#936a49]">Sebuah hubungan.</em>
                    </h2>
                </div>

                <div class="max-w-[490px] self-end">
                    <p class="mb-[22px] text-[13px] leading-[1.9] text-muted">
                        Kopi Nusantara lahir dari kecintaan pada kopi Indonesia dan orang-orang di baliknya. Kami bekerja
                        bersama petani lokal untuk memilih biji terbaik, menjaga kualitas dari kebun hingga cangkir, dan
                        membagikan karakter unik setiap daerah.
                    </p>
                    <a href="#kontak"
                        class="inline-flex items-center gap-1.5 border-b border-[#c5b5a4] pb-[3px] text-[12px] font-semibold text-coffee no-underline transition-colors duration-200 hover:text-[#a1663c]">
                        Mari berkenalan <i data-lucide="arrow-right" class="size-3"></i>
                    </a>
                </div>
            </section>

            <section aria-label="Keunggulan Kopi Nusantara"
                class="grid grid-cols-3 gap-[38px] border-y border-line bg-[#fcfaf6] px-[clamp(22px,10vw,150px)] py-[38px] max-[760px]:grid-cols-1 max-[760px]:gap-[25px]">
                <div class="relative pl-[39px]">
                    <span class="absolute left-0 top-0.5 font-serif text-[14px] text-[#a37b59]">01</span>
                    <h3 class="mb-1.5 font-serif text-[18px] font-medium">Asal yang jelas</h3>
                    <p class="mb-0 max-w-[270px] text-[11px] leading-[1.7] text-muted">
                        Setiap biji punya cerita dan daerah asal yang kami kenal.
                    </p>
                </div>

                <div class="relative pl-[39px]">
                    <span class="absolute left-0 top-0.5 font-serif text-[14px] text-[#a37b59]">02</span>
                    <h3 class="mb-1.5 font-serif text-[18px] font-medium">Dipilih dengan teliti</h3>
                    <p class="mb-0 max-w-[270px] text-[11px] leading-[1.7] text-muted">
                        Kualitas rasa dijaga mulai dari panen hingga proses sangrai.
                    </p>
                </div>

                <div class="relative pl-[39px]">
                    <span class="absolute left-0 top-0.5 font-serif text-[14px] text-[#a37b59]">03</span>
                    <h3 class="mb-1.5 font-serif text-[18px] font-medium">Bertumbuh bersama</h3>
                    <p class="mb-0 max-w-[270px] text-[11px] leading-[1.7] text-muted">
                        Kemitraan yang saling mendukung dengan petani Indonesia.
                    </p>
                </div>
            </section>

            <section id="produk"
                class="px-[clamp(22px,10vw,150px)] pb-[105px] pt-[100px] max-[760px]:pb-[70px] max-[760px]:pt-[70px]">
                <div class="mb-9 flex items-end justify-between gap-[35px] max-[760px]:block">
                    <div>
                        <p class="mb-[13px] flex items-center gap-[9px] text-[10px] font-bold uppercase tracking-[0.16em] text-[#8c6848]">
                            Kenali karakter rasanya
                        </p>
                        <h2 class="m-0 font-serif text-[clamp(34px,4vw,48px)] font-medium leading-[1.2] tracking-[-0.045em]">
                            Biji pilihan,
                            <em class="font-medium not-italic text-[#936a49]">cerita berbeda.</em>
                        </h2>
                    </div>
                    <p class="mb-1 max-w-[320px] text-[12px] leading-[1.8] text-muted max-[760px]:mt-4">
                        Dari rasa yang berani hingga seduhan yang lembut, temukan karakter kopi yang paling dekat dengan Anda.
                    </p>
                </div>

                <div id="product-container" class="grid grid-cols-3 gap-4 max-[760px]:grid-cols-1">
                    <template v-if="loading">
                        <div class="col-span-3 flex flex-col items-center justify-center gap-3 rounded border border-line bg-[#fbf8f2] p-8 text-center text-muted">
                            <i data-lucide="loader" class="size-6 animate-spin text-[#936a49]"></i>
                            <p class="text-xs">Memuat daftar kopi...</p>
                        </div>
                    </template>

                    <template v-else-if="authRequired">
                        <div class="col-span-3 flex flex-col items-center justify-center gap-3 rounded border border-line bg-[#fbf8f2] p-8 text-center">
                            <i data-lucide="lock" class="size-8 text-[#936a49]"></i>
                            <div class="space-y-1">
                                <h4 class="font-serif text-lg font-medium text-ink">Autentikasi Diperlukan</h4>
                                <p class="text-xs text-muted">
                                    API produk dilindungi JWT. <a href="/login" class="font-semibold text-coffee underline">Masuk terlebih dahulu</a> untuk menampilkan katalog.
                                </p>
                            </div>
                        </div>
                    </template>

                    <template v-else-if="loadError">
                        <div class="col-span-3 flex flex-col items-center justify-center gap-3 rounded border border-line bg-[#fbf8f2] p-8 text-center">
                            <i data-lucide="alert-triangle" class="size-8 text-[#936a49]"></i>
                            <div class="space-y-1">
                                <h4 class="font-serif text-lg font-medium text-ink">Gagal Memuat Produk</h4>
                                <p class="text-xs text-muted">Terjadi kesalahan saat memanggil API backend.</p>
                            </div>
                        </div>
                    </template>

                    <template v-else-if="empty">
                        <div class="col-span-3 flex flex-col items-center justify-center gap-3 rounded border border-line bg-[#fbf8f2] p-8 text-center">
                            <i data-lucide="alert-triangle" class="size-8 text-[#936a49]"></i>
                            <div class="space-y-1">
                                <h4 class="font-serif text-lg font-medium text-ink">Produk Kosong</h4>
                                <p class="text-xs text-muted">Belum ada daftar kopi yang tersedia.</p>
                            </div>
                        </div>
                    </template>

                    <template v-else>
                        <article v-for="p in products" :key="p.id"
                            :class="['flex min-h-[280px] flex-col items-start border border-line p-6 max-[760px]:min-h-[230px]', p.bg || 'bg-[#f7f5ed]']">
                            <div class="mb-5 flex w-full items-center justify-between">
                                <img :src="p.image_url || p.image || '/image/kopi-nusantara.jpg'"
                                    :alt="`Foto kopi ${p.name}`"
                                    class="size-12 rounded-full object-cover">
                                <div class="text-right">
                                    <span class="block text-[9px] uppercase tracking-[0.12em] text-[#827568]">{{ p.category || 'Nusantara' }}</span>
                                    <span class="text-[12px] font-semibold text-coffee">{{ formatRupiah(p.price) }}</span>
                                </div>
                            </div>
                            <h3 class="mb-1 font-serif text-[24px] font-medium">{{ p.name }}</h3>
                            <p v-if="p.origin"
                                class="mb-2 text-[10px] font-medium uppercase tracking-[0.08em] text-[#8c6848]">
                                {{ p.origin }}
                            </p>
                            <p class="mb-[19px] max-w-[260px] text-[11px] leading-[1.75] text-muted">
                                {{ p.description || '' }}
                            </p>
                            <p :id="'detail-' + slugify(p.name)"
                                :class="['mb-4 text-[11px] leading-[1.75] text-muted', openDetails['detail-' + slugify(p.name)] ? '' : 'hidden']">
                                {{ p.detail || '' }}
                            </p>
                            <button type="button"
                                :aria-expanded="String(!!openDetails['detail-' + slugify(p.name)])"
                                :aria-controls="'detail-' + slugify(p.name)" data-toggle
                                class="mt-auto flex w-full cursor-pointer items-center justify-between border-t border-[rgba(92,72,52,0.18)] bg-transparent pt-3 text-left text-[10px] font-semibold text-coffee"
                                @click="toggleDetail(p.name)">
                                <span>Pelajari lebih lanjut</span>
                                <i data-lucide="arrow-up-right"
                                    :class="['size-3.5 transition-transform duration-200', openDetails['detail-' + slugify(p.name)] ? 'rotate-90' : '']"></i>
                            </button>
                        </article>
                    </template>
                </div>
            </section>

            <section id="kontak"
                class="flex items-center justify-between gap-6 bg-coffee-dark px-[clamp(22px,10vw,150px)] py-14 text-white max-[760px]:flex-col max-[760px]:items-start max-[760px]:py-[45px]">
                <div>
                    <p class="mb-3 flex items-center gap-[9px] text-[10px] font-bold uppercase tracking-[0.16em] text-[#d7b694]">
                        Ada cerita yang ingin dibagi?
                    </p>
                    <h2 class="font-serif text-[clamp(30px,4vw,43px)] font-medium leading-[1.2] tracking-[-0.045em]">
                        Secangkir kopi selalu
                        <br>
                        punya awal yang baik.
                    </h2>
                </div>
                <a href="mailto:halo@kopinusantara.id"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-[3px] border border-[#e3d2be] bg-transparent px-[19px] py-[13px] text-[12px] font-semibold tracking-[0.02em] text-[#fffaf3] no-underline transition duration-200 hover:bg-white/10">
                    Hubungi kami <i data-lucide="arrow-up-right" class="size-3.5"></i>
                </a>
            </section>
        </main>

        <footer
            class="flex items-center justify-between gap-5 px-[clamp(22px,7vw,108px)] py-6 text-[#83796e] max-[760px]:flex-wrap">
            <a href="#beranda"
                class="inline-flex items-center gap-2.5 whitespace-nowrap text-[16px] tracking-[-0.04em] text-ink no-underline">
                <span class="grid size-[37px] place-items-center rounded-full bg-[#ede4d7]" aria-hidden="true">
                    <i data-lucide="coffee" class="size-4.5 text-coffee"></i>
                </span>
                <span>
                    Kopi <strong class="font-bold">Nusantara</strong>
                </span>
            </a>
            <p class="text-[10px] max-[760px]:order-3 max-[760px]:w-full">
                Merayakan kopi Indonesia, satu cangkir pada satu waktu.
            </p>
            <span class="text-[10px]">© 2026 Kopi Nusantara</span>
        </footer>
    </div>
</template>

<style>
/* Static fallback for the legacy palette in case the @theme tokens are
   unavailable. `.font-sans`/`.font-serif` live in main.css @theme so this view
   doesn't override the main SPA typography globally. */
.legacy-kopi-nusantara {
    background-color: #fffefa;
    color: #272019;
    font-family: "DM Sans", Arial, sans-serif;
    line-height: 1.65;
}
</style>
