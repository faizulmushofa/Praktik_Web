<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import { useRoute } from 'vue-router';
import { getBootstrap } from '../bootstrap';
import { PagesApi } from '../api';
import { useSeo } from '../composables/useSeo';
import { useAuth } from '../composables/useAuth';

const route = useRoute();
const boot = getBootstrap();
const { state: authState, hydrate: hydrateAuth, logout: authLogout } = useAuth();

// ---------------------------------------------------------------------------
// Page data (bootstrap on first paint, refetch on client navigation)
// ---------------------------------------------------------------------------
const data = ref(boot.page === 'batch' ? boot.data : null);
const loading = ref(false);
const notFound = ref(false);

async function load(slug) {
    loading.value = true;
    notFound.value = false;
    try {
        const res = slug ? await PagesApi.batch(slug) : await PagesApi.batches();
        // The API wraps the payload in `{ data: ... }`; the SSR bootstrap hands
        // us the inner object directly. Normalise both shapes.
        data.value = res?.data ?? res ?? null;
    } catch (e) {
        if (e?.response?.status === 404) {
            notFound.value = true;
            data.value = null;
        } else {
            console.error('Gagal memuat batch', e);
        }
    } finally {
        loading.value = false;
    }
}

if (!data.value) load(route.params.slug);

watch(
    () => route.params.slug,
    (slug) => load(slug)
);

// ---------------------------------------------------------------------------
// Reactive page state (port of the batch.blade.php inline script)
// ---------------------------------------------------------------------------
const batchesData = computed(() => data.value?.batches || {});
const adminWhatsapp = computed(() => data.value?.adminWhatsapp || '');
const shippingCost = computed(() => data.value?.shippingCost ?? 10000);
const navLinks = computed(() => data.value?.navLinks || []);
const quickPickBatches = computed(() => data.value?.quickPickBatches || {});
const activeListBatches = computed(() => data.value?.activeListBatches || {});
const archiveListBatches = computed(() => data.value?.archiveListBatches || {});

const activeCode = ref(data.value?.activeCode || 'ANOM-04-ARG');
const currentTab = ref('paspor');
const searchInput = ref(data.value?.activeCode || '');
const searchError = ref('');

const currentBatch = computed(() => batchesData.value[activeCode.value] || data.value?.initialBatch || null);

// ---- Radar chart ----------------------------------------------------------
const AXES_ORDER = ['Aroma', 'Acidity', 'Sweetness', 'Body', 'Clean Finish'];
const radarCx = 160;
const radarCy = 148;
const radarRadius = 84;

function getRadarPoint(index, ratio) {
    const angle = -Math.PI / 2 + (index * 2 * Math.PI) / AXES_ORDER.length;
    return {
        x: radarCx + Math.cos(angle) * radarRadius * ratio,
        y: radarCy + Math.sin(angle) * radarRadius * ratio,
    };
}

const radarGrid = computed(() => {
    const polys = [];
    for (let level = 1; level <= 5; level++) {
        const ratio = level / 5;
        const pts = [];
        for (let i = 0; i < AXES_ORDER.length; i++) {
            const p = getRadarPoint(i, ratio);
            pts.push(`${p.x.toFixed(1)},${p.y.toFixed(1)}`);
        }
        polys.push(pts.join(' '));
    }
    return polys;
});

const radarAxes = computed(() =>
    AXES_ORDER.map((_, i) => {
        const outer = getRadarPoint(i, 1);
        return {
            x1: radarCx,
            y1: radarCy,
            x2: outer.x.toFixed(1),
            y2: outer.y.toFixed(1),
        };
    })
);

const radarLabels = computed(() => {
    const scores = currentBatch.value?.scores || {};
    return AXES_ORDER.map((axisName, i) => {
        const labelPos = getRadarPoint(i, 1.28);
        return {
            name: axisName,
            value: Number(scores[axisName] ?? 0).toFixed(1),
            x: labelPos.x.toFixed(1),
            y: labelPos.y.toFixed(1),
        };
    });
});

const radarPolygonPoints = computed(() => {
    const scores = currentBatch.value?.scores || {};
    return AXES_ORDER.map((axisName, i) => {
        const rawVal = Math.max(0, Math.min(5, Number(scores[axisName] ?? 0)));
        const p = getRadarPoint(i, rawVal / 5);
        return `${p.x.toFixed(1)},${p.y.toFixed(1)}`;
    }).join(' ');
});

const radarPoints = computed(() => {
    const scores = currentBatch.value?.scores || {};
    return AXES_ORDER.map((axisName, i) => {
        const rawVal = Math.max(0, Math.min(5, Number(scores[axisName] ?? 0)));
        const p = getRadarPoint(i, rawVal / 5);
        return {
            cx: p.x.toFixed(1),
            cy: p.y.toFixed(1),
        };
    });
});

const radarBars = computed(() => {
    const scores = currentBatch.value?.scores || {};
    return ['Body', 'Acidity'].map((metric) => {
        const score = Number(scores[metric] ?? 0);
        return {
            metric,
            widthPct: Math.round((score / 5) * 100),
            scoreText: score.toFixed(1),
        };
    });
});

// ---- Tab switching --------------------------------------------------------
function switchTab(target) {
    currentTab.value = target;
}

// ---- Search / quick switch -------------------------------------------------
function loadBatchPassport(code) {
    const normalized = String(code || '').trim().toUpperCase();
    const batch = batchesData.value[normalized];
    if (!batch) {
        searchError.value = `Kode batch "${normalized || '-'}" tidak ditemukan. Coba: ANOM-04-ARG, ANOM-04-RBS, ANOM-03-EXC, atau ANOM-03-ARG.`;
        return false;
    }
    searchError.value = '';
    activeCode.value = normalized;
    searchInput.value = normalized;

    if (typeof window !== 'undefined') {
        const slugPath = `/batch/${encodeURIComponent(normalized.toLowerCase())}`;
        window.history.replaceState({}, '', slugPath);
        document.title = `${batch.title} (${normalized}) — Paspor Batch | Kopi Anom`;
        const canonicalEl = document.getElementById('canonical-link');
        if (canonicalEl) {
            canonicalEl.setAttribute('href', `${window.location.origin}${slugPath}`);
        }
    }
    return true;
}

function submitSearch() {
    if (loadBatchPassport(searchInput.value)) {
        switchTab('paspor');
    }
}

function resetSearch() {
    loadBatchPassport('ANOM-04-ARG');
    switchTab('paspor');
}

function quickPick(code) {
    loadBatchPassport(code);
    switchTab('paspor');
}

function openPassport(code) {
    if (loadBatchPassport(code)) {
        switchTab('paspor');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

// ---- WhatsApp review link -------------------------------------------------
const waReviewHref = computed(() => {
    const b = currentBatch.value;
    if (!b) return '#';
    const text = `Halo Tim Roastery Kopi Anom, saya ingin mengirim ulasan untuk Batch ${b.kode} (${b.title}).`;
    return `https://wa.me/${adminWhatsapp.value}?text=${encodeURIComponent(text)}`;
});

// ---- Mobile menu -----------------------------------------------------------
const mobileMenuOpen = ref(false);

// ---------------------------------------------------------------------------
// Cart / order modal / invoice (port of the Blade JS)
// ---------------------------------------------------------------------------
const CART_STORAGE_KEY = 'kopi_anom_cart_v1';
const CUSTOMER_STORAGE_KEY = 'kopi_anom_customer_v1';

const formatRupiah = (amount) => 'Rp ' + Number(amount).toLocaleString('id-ID');

function loadSavedCart() {
    try {
        const raw = localStorage.getItem(CART_STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed)
            ? parsed.filter((item) => item && item.key && item.name && Number(item.qty) > 0 && Number(item.price) >= 0)
            : [];
    } catch {
        return [];
    }
}

const cart = ref(loadSavedCart());
const selectedModalBatchCode = ref(activeCode.value || 'ANOM-04-ARG');
const modalSelectedGrind = ref('Halus');
const modalSelectedQty = ref(1);

const orderModalOpen = ref(false);
const invoiceModalOpen = ref(false);

const modalBatch = computed(
    () => batchesData.value[selectedModalBatchCode.value] || batchesData.value['ANOM-04-ARG'] || null
);

function batchPrice(batch) {
    if (!batch) return 85000;
    return (
        batch.price ||
        (batch.kode.includes('RBS')
            ? 65000
            : batch.kode.includes('WNE')
              ? 115000
              : batch.kode.includes('EXC')
                ? 90000
                : 85000)
    );
}

const modalBatchPrice = computed(() => formatRupiah(batchPrice(modalBatch.value)));
const modalMaxStock = computed(() => modalBatch.value?.stock_remaining || 10);
const modalPreorderVisible = computed(() => {
    const b = modalBatch.value;
    if (!b) return false;
    return b.status_type === 'fermenting' || b.kode === 'ANOM-03-WNE';
});
const modalPreorderText = computed(
    () =>
        modalBatch.value?.preorder_notice ||
        'Jadwal Kirim Pre-Order: 12 Nov 2026 (Segera setelah proses fermentasi & sangrai selesai)'
);

const cartTotalQty = computed(() => cart.value.reduce((sum, item) => sum + item.qty, 0));
const cartSubtotal = computed(() => cart.value.reduce((sum, item) => sum + item.price * item.qty, 0));
const cartGrandTotal = computed(() => (cartTotalQty.value > 0 ? cartSubtotal.value + shippingCost.value : 0));
const cartGrandTotalWithShipping = computed(() => cartSubtotal.value + shippingCost.value);

function saveCart() {
    try {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart.value));
    } catch {
        /* ignore */
    }
}

function modalQtyMinus() {
    if (modalSelectedQty.value > 1) modalSelectedQty.value--;
}

function modalQtyPlus() {
    if (modalSelectedQty.value < modalMaxStock.value) modalSelectedQty.value++;
}

function cartDec(idx) {
    const item = cart.value[idx];
    if (!item) return;
    if (item.qty > 1) item.qty--;
    else cart.value.splice(idx, 1);
    cart.value = [...cart.value];
    saveCart();
}

function cartInc(idx) {
    const item = cart.value[idx];
    if (!item) return;
    item.qty++;
    cart.value = [...cart.value];
    saveCart();
}

function cartRemove(idx) {
    cart.value.splice(idx, 1);
    cart.value = [...cart.value];
    saveCart();
}

function openBatchOrderModal(batchCode) {
    formError.value = '';
    selectedModalBatchCode.value = batchCode || activeCode.value || 'ANOM-04-ARG';
    if (!batchesData.value[selectedModalBatchCode.value]) {
        selectedModalBatchCode.value = 'ANOM-04-ARG';
    }
    if (!modalBatch.value) return;

    modalSelectedQty.value = 1;
    modalSelectedGrind.value = 'Halus';
    loadSavedCustomer();
    orderModalOpen.value = true;
}

function closeBatchOrderModal() {
    orderModalOpen.value = false;
}

function addSelectedBatchToCart() {
    const batch = modalBatch.value;
    if (!batch) return;
    const price = batchPrice(batch);
    const key = `${batch.kode}__${modalSelectedGrind.value}`;
    const existing = cart.value.find((i) => i.key === key);
    if (existing) {
        existing.qty += modalSelectedQty.value;
    } else {
        cart.value.push({
            key,
            batch_code: batch.kode,
            name: `${batch.short_title || batch.title} [${batch.kode}]`,
            grind: modalSelectedGrind.value,
            weight: '200g',
            price,
            qty: modalSelectedQty.value,
        });
    }
    cart.value = [...cart.value];
    saveCart();
}

function saveAndBrowse() {
    addSelectedBatchToCart();
    closeBatchOrderModal();
}

// ---- Customer form --------------------------------------------------------
const customer = ref({ name: '', phone: '', address: '', postalCode: '' });
const formError = ref('');

function loadSavedCustomer() {
    try {
        const raw = localStorage.getItem(CUSTOMER_STORAGE_KEY);
        if (!raw) return;
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed === 'object') {
            if (parsed.name) customer.value.name = parsed.name;
            if (parsed.phone) customer.value.phone = parsed.phone;
            if (parsed.address) customer.value.address = parsed.address;
            if (parsed.postalCode) customer.value.postalCode = parsed.postalCode;
        }
    } catch {
        /* ignore */
    }
}

function saveCustomer() {
    try {
        localStorage.setItem(
            CUSTOMER_STORAGE_KEY,
            JSON.stringify({
                name: customer.value.name || '',
                phone: customer.value.phone || '',
                address: customer.value.address || '',
                postalCode: customer.value.postalCode || '',
            })
        );
    } catch {
        /* ignore */
    }
}

// ---- Invoice --------------------------------------------------------------
const invoice = ref({
    number: '',
    name: '',
    address: '',
    postalCode: '',
    phone: '',
    items: [],
    subtotal: 0,
    grandTotal: 0,
    whatsappHref: '#',
});

async function confirmAndPay() {
    if (cart.value.length === 0) {
        addSelectedBatchToCart();
    }

    const name = (customer.value.name || '').trim();
    const phone = (customer.value.phone || '').trim();
    const address = (customer.value.address || '').trim();
    const postal = (customer.value.postalCode || '').trim();

    if (!name || !phone || !address || !postal) {
        formError.value = 'Harap lengkapi Nama Penerima, Nomor WhatsApp, Alamat Pengiriman, dan Kode Pos.';
        return;
    }

    formError.value = '';
    saveCustomer();

    let serverInvoiceNo = null;
    try {
        const response = await fetch('/api/orders', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({
                customer_name: name,
                customer_phone: phone,
                customer_address: address,
                customer_postal_code: postal,
                source: 'batch',
                items: cart.value.map((item) => ({
                    name: item.name,
                    grind: item.grind || null,
                    weight: item.weight || '200g',
                    price: Number(item.price),
                    qty: Number(item.qty),
                    batch_code: item.batch_code || null,
                })),
            }),
        });

        if (response.status === 422) {
            const errData = await response.json();
            const firstError = errData?.errors ? Object.values(errData.errors).flat()[0] : null;
            formError.value = firstError || errData?.message || 'Data pesanan tidak valid.';
            return;
        }

        if (response.ok) {
            const result = await response.json();
            serverInvoiceNo = result?.data?.invoice_number || null;
        }
    } catch {
        /* ignore network error */
    }

    closeBatchOrderModal();
    openInvoiceModal(serverInvoiceNo);
}

function openInvoiceModal(serverInvoiceNo = null) {
    const subtotal = cartSubtotal.value;
    const grandTotal = cartGrandTotal.value;

    const name = (customer.value.name || '').trim();
    const phone = (customer.value.phone || '').trim();
    const address = (customer.value.address || '').trim();
    const postal = (customer.value.postalCode || '').trim();

    const invoiceNo = serverInvoiceNo || '#ANM-B' + Math.floor(1000 + Math.random() * 9000);

    const itemsText = cart.value
        .map((i) => `- ${i.name} (${i.grind}) x${i.qty} = ${formatRupiah(i.price * i.qty)}`)
        .join('\n');

    const waMessage = `Halo Tim Roastery Kopi Anom, saya ingin konfirmasi pesanan dari Halaman Lacak Batch:\n\nNo. Invoice: ${invoiceNo}\nNama: ${name}\nNo. WhatsApp: ${phone}\nAlamat: ${address} (Kode Pos: ${postal || '-'})\n\nDaftar Pesanan:\n${itemsText}\n\nSubtotal: ${formatRupiah(subtotal)}\nOngkir (Malang): ${formatRupiah(shippingCost.value)}\nTotal Pembayaran: ${formatRupiah(grandTotal)}\n\nMohon diproses untuk jadwal pengiriman. Terima kasih!`;

    invoice.value = {
        number: invoiceNo,
        name,
        address,
        postalCode: postal || '-',
        phone,
        items: cart.value.map((i) => ({ ...i })),
        subtotal,
        grandTotal,
        whatsappHref: `https://wa.me/${adminWhatsapp.value}?text=${encodeURIComponent(waMessage)}`,
    };

    invoiceModalOpen.value = true;
}

function closeInvoiceModal() {
    invoiceModalOpen.value = false;
}

// ---- Navbar auth (mirrors the Blade syncBatchNavbarAuth) ------------------
const isLoggedIn = computed(() => Boolean(authState.token));
const isAdmin = computed(() => authState.user?.role === 'admin');
const displayName = computed(() => authState.user?.name || authState.user?.email || 'Akun Aktif');

function handleBatchLogout() {
    try {
        localStorage.removeItem('kopi_anom_token');
        localStorage.removeItem('kopi_anom_user');
        document.cookie = 'kopi_anom_token=; path=/; max-age=0; SameSite=Lax';
    } catch {
        /* ignore */
    }
    authLogout();
    mobileMenuOpen.value = false;
}

// ---- SEO ------------------------------------------------------------------
const isSlugPage = computed(() => Boolean(route.params.slug));

const pageTitle = computed(() => {
    const b = currentBatch.value;
    if (isSlugPage.value && b) {
        return `${b.title} (${activeCode.value}) — Paspor Batch | Kopi Anom`;
    }
    return 'Sistem Lacak Batch & Paspor Kopi — Kopi Anom';
});

const pageDescription = computed(() => {
    const b = currentBatch.value;
    if (isSlugPage.value && b) {
        return `${b.subtitle} Lokasi: ${b.lokasi}, Varietas: ${b.varietas}.`.slice(0, 155);
    }
    return 'Lacak asal kebun, kadar air, tanggal sangrai micro-batch, dan profil rasa setiap kemasan Kopi Anom melalui kode QR paspor batch.';
});

useSeo({
    title: pageTitle.value,
    description: pageDescription.value,
    canonical:
        typeof window !== 'undefined'
            ? window.location.origin + (isSlugPage.value ? `/batch/${activeCode.value.toLowerCase()}` : '/batch')
            : '',
    ogImage: currentBatch.value?.thumbnail || '',
});

// ---- Lifecycle ------------------------------------------------------------
onMounted(() => {
    hydrateAuth();
    loadSavedCustomer();

    // Honour ?kode= query like the Blade script.
    if (typeof window !== 'undefined') {
        const params = new URLSearchParams(window.location.search);
        const paramCode = params.get('kode');
        if (paramCode && batchesData.value[paramCode.trim().toUpperCase()]) {
            activeCode.value = paramCode.trim().toUpperCase();
            searchInput.value = activeCode.value;
        }
    }

    // Prefill customer name/phone from the logged-in user.
    if (authState.token && authState.user) {
        if (!customer.value.name.trim() && authState.user.name) customer.value.name = authState.user.name;
        if (!customer.value.phone.trim() && authState.user.phone) customer.value.phone = authState.user.phone;
    }

    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
});

function onKeydown(e) {
    if (e.key === 'Escape') {
        if (orderModalOpen.value) closeBatchOrderModal();
        if (invoiceModalOpen.value) closeInvoiceModal();
    }
}

// Keep selected modal batch in sync with the passport shown.
watch(activeCode, (code) => {
    if (!orderModalOpen.value) selectedModalBatchCode.value = code || 'ANOM-04-ARG';
});

// Sync auth user prefill when the auth state resolves.
watch(
    () => authState.user,
    (user) => {
        if (authState.token && user) {
            if (!customer.value.name.trim() && user.name) customer.value.name = user.name;
            if (!customer.value.phone.trim() && user.phone) customer.value.phone = user.phone;
        }
    }
);
</script>

<template>
    <div v-if="data && currentBatch" class="bg-[#F2F2F0] text-[#111111] min-h-screen flex flex-col">
        <!-- ===================== HEADER ===================== -->
        <header class="sticky top-0 z-50 bg-[#F2F2F0]/95 backdrop-blur-sm border-b border-[#E5E5E3]">
            <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between gap-4">
                <a href="/" class="inline-flex items-center gap-2.5 group shrink-0 whitespace-nowrap">
                    <span class="w-7 h-7 rounded-full bg-[#111111] text-white flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-4.97-4.03-9-9-9Z" />
                            <path d="M12 3c-1.5 3.5-1.5 14.5 0 18" />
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
                        :class="
                            link.active
                                ? 'font-bold text-[#111111] border-b-2 border-[#111111]'
                                : 'font-medium text-[#5E5E5A] hover:text-[#111111] border-b-2 border-transparent'
                        "
                    >
                        {{ link.label }}
                    </a>
                </nav>

                <div class="flex items-center gap-2.5 shrink-0">
                    <button
                        type="button"
                        id="header-order-batch-btn"
                        class="inline-flex items-center gap-1.5 bg-[#111111] text-white text-xs font-semibold px-4 sm:px-5 py-2.5 rounded-full hover:bg-[#2A2A28] transition whitespace-nowrap shrink-0 cursor-pointer"
                        @click="openBatchOrderModal(activeCode)"
                    >
                        <span id="header-order-batch-text">Pesan Batch Ini</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
                        </svg>
                    </button>

                    <a
                        v-if="!isLoggedIn"
                        id="batch-auth-login"
                        href="/login"
                        class="hidden sm:inline-flex items-center gap-1.5 border border-[#D8D5CE] bg-white text-[#111111] text-xs font-semibold px-4 py-2.5 rounded-full hover:border-[#111111] hover:bg-[#F7F6F2] transition whitespace-nowrap shrink-0"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" /><polyline points="10 17 15 12 10 7" /><line x1="15" x2="3" y1="12" y2="12" />
                        </svg>
                        <span>Masuk</span>
                    </a>

                    <div
                        v-if="isLoggedIn"
                        id="batch-auth-user"
                        class="hidden sm:inline-flex items-center gap-2 border border-[#D8D5CE] bg-white text-[#111111] text-xs font-semibold pl-3.5 pr-1.5 py-1.5 rounded-full shrink-0"
                    >
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span id="batch-auth-name" class="max-w-[120px] truncate font-bold">{{ displayName }}</span>
                        <a
                            v-if="isAdmin"
                            id="batch-admin-link"
                            href="/panel/products"
                            class="px-2.5 py-1 rounded-full bg-[#141413] text-white hover:bg-[#2B2B29] text-[11px] font-bold transition"
                        >
                            Panel Admin
                        </a>
                        <button
                            type="button"
                            id="batch-auth-logout"
                            class="px-2.5 py-1 rounded-full bg-[#F2F2F0] hover:bg-red-50 hover:text-red-700 text-[11px] font-bold transition cursor-pointer"
                            @click="handleBatchLogout"
                        >
                            Keluar
                        </button>
                    </div>

                    <button
                        type="button"
                        id="batch-mobile-menu-toggle"
                        :aria-expanded="mobileMenuOpen ? 'true' : 'false'"
                        aria-label="Buka menu navigasi"
                        class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-[#E5E5E3] bg-white text-[#111111] hover:bg-[#F7F7F5] transition cursor-pointer"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <svg v-if="!mobileMenuOpen" id="batch-icon-open" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="4" x2="20" y1="12" y2="12" /><line x1="4" x2="20" y1="6" y2="6" /><line x1="4" x2="20" y1="18" y2="18" />
                        </svg>
                        <svg v-else id="batch-icon-close" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18" /><path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-show="mobileMenuOpen" id="batch-mobile-menu-panel" class="md:hidden border-t border-[#E5E5E3] bg-[#F2F2F0] px-6 py-3 space-y-1">
                <a
                    v-for="link in navLinks"
                    :key="link.label"
                    :href="link.href"
                    class="block px-3 py-2 rounded-lg text-xs transition"
                    :class="
                        link.active
                            ? 'font-bold bg-white text-[#111111]'
                            : 'font-medium text-[#5E5E5A] hover:bg-white hover:text-[#111111]'
                    "
                    @click="mobileMenuOpen = false"
                >
                    {{ link.label }}
                </a>
                <a
                    v-if="!isLoggedIn"
                    id="batch-mobile-auth-login"
                    href="/login"
                    class="block px-3 py-2 rounded-lg text-xs font-bold text-[#111111] bg-white border border-[#E5E5E3] hover:bg-[#FAF9F6] transition"
                >
                    Masuk / Daftar
                </a>
                <div
                    v-if="isLoggedIn"
                    id="batch-mobile-auth-user"
                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs bg-white border border-[#E5E5E3]"
                >
                    <span id="batch-mobile-auth-name" class="font-bold text-[#111111] truncate">{{ displayName }}</span>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a
                            v-if="isAdmin"
                            id="batch-mobile-admin-link"
                            href="/panel/products"
                            class="px-2.5 py-1 rounded-md bg-[#141413] text-white font-bold text-[11px]"
                        >
                            Panel Admin
                        </a>
                        <button
                            type="button"
                            id="batch-mobile-auth-logout"
                            class="px-2.5 py-1 rounded-md bg-red-50 text-red-700 font-bold text-[11px] cursor-pointer"
                            @click="handleBatchLogout"
                        >
                            Keluar
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- ===================== SEARCH + TABS ===================== -->
        <section aria-label="Kontrol Pencarian dan Tab Lacak Batch" class="bg-white border-b border-[#E5E5E3]">
            <div class="max-w-7xl mx-auto px-6">
                <div class="py-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
                    <div class="flex items-center gap-6 sm:gap-8 overflow-x-auto">
                        <button
                            type="button"
                            data-tab-target="paspor"
                            class="py-2 text-xs sm:text-[13px] transition cursor-pointer whitespace-nowrap"
                            :class="
                                currentTab === 'paspor'
                                    ? 'font-bold border-b-2 border-[#111111] text-[#111111]'
                                    : 'font-semibold border-b-2 border-transparent text-[#6E6E6A] hover:text-[#111111]'
                            "
                            @click="switchTab('paspor')"
                        >
                            Paspor Batch
                        </button>
                        <button
                            type="button"
                            data-tab-target="daftar"
                            class="py-2 text-xs sm:text-[13px] transition cursor-pointer whitespace-nowrap"
                            :class="
                                currentTab === 'daftar'
                                    ? 'font-bold border-b-2 border-[#111111] text-[#111111]'
                                    : 'font-semibold border-b-2 border-transparent text-[#6E6E6A] hover:text-[#111111]'
                            "
                            @click="switchTab('daftar')"
                        >
                            Daftar Semua Batch
                        </button>
                    </div>

                    <form id="batch-search-form" class="flex items-center gap-2 w-full lg:w-auto" novalidate @submit.prevent="submitSearch">
                        <div class="relative flex-1 lg:w-64">
                            <input
                                id="batch-search-input"
                                name="kode"
                                type="text"
                                v-model="searchInput"
                                placeholder="ANOM-04-ARG"
                                aria-label="Masukkan kode batch"
                                class="w-full px-3.5 py-2 rounded-lg border border-[#E5E5E3] bg-[#F8F8F6] text-xs font-semibold uppercase tracking-wide text-[#111111] placeholder:text-[#8E8E8A] focus:outline-none focus:border-[#111111] focus:bg-white transition"
                            />
                        </div>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-lg bg-[#111111] text-white text-xs font-bold hover:bg-[#2A2A28] transition cursor-pointer shrink-0"
                        >
                            Lacak
                        </button>
                    </form>
                </div>

                <div v-show="searchError" id="batch-search-error" class="pb-3">
                    <div class="px-3.5 py-2 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700 flex flex-wrap items-center justify-between gap-2">
                        <span id="batch-search-error-text">{{ searchError }}</span>
                        <button type="button" id="batch-search-reset" class="font-bold underline hover:text-red-900 cursor-pointer" @click="resetSearch">
                            Lihat ANOM-04-ARG
                        </button>
                    </div>
                </div>
            </div>

            <div v-show="currentTab === 'paspor'" id="quick-switcher-bar" class="bg-[#EAEAE7] border-t border-[#E5E5E3]">
                <div class="max-w-7xl mx-auto px-6 py-3 flex flex-wrap items-center gap-2.5">
                    <span class="text-[11px] font-semibold text-[#5E5E5A] mr-1">Cek Cepat:</span>
                    <button
                        v-for="qp in quickPickBatches"
                        :key="qp.kode"
                        type="button"
                        :data-quick-batch="qp.kode"
                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer"
                        :class="
                            qp.kode === activeCode
                                ? 'bg-[#111111] text-white border-[#111111]'
                                : 'bg-white text-[#111111] border-[#E5E5E3] hover:border-[#111111]'
                        "
                        @click="quickPick(qp.kode)"
                    >
                        <span
                            class="w-1.5 h-1.5 rounded-full"
                            :class="qp.kode === activeCode ? 'bg-[#16A34A]' : 'bg-[#6E6E6A]'"
                            data-quick-dot
                        ></span>
                        <span>{{ qp.tab_label }}</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- ===================== MAIN ===================== -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
            <!-- ---------- TAB: PASPOR ---------- -->
            <section id="tab-panel-paspor" class="space-y-10" :class="currentTab === 'paspor' ? '' : 'hidden'">
                <!-- Passport card -->
                <div class="bg-white rounded-2xl border border-[#E5E5E3] p-5 sm:p-7 shadow-[0_2px_10px_rgba(17,17,17,0.03)]">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-stretch">
                        <div class="lg:col-span-3">
                            <div class="relative h-56 lg:h-full min-h-[210px] rounded-xl overflow-hidden bg-[#ECEAE4] border border-[#E5E5E3]">
                                <img
                                    id="passport-thumbnail"
                                    :src="currentBatch.thumbnail"
                                    :alt="`Foto kemasan ${currentBatch.title} (${currentBatch.kode})`"
                                    width="400"
                                    height="400"
                                    fetchpriority="high"
                                    decoding="async"
                                    referrerpolicy="no-referrer"
                                    onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22400%22 height=%22400%22 viewBox=%220 0 400 400%22%3E%3Crect width=%22400%22 height=%22400%22 fill=%22%23EAE8E3%22/%3E%3Ctext x=%2250%25%22 y=%2248%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-weight=%22bold%22 font-size=%2222%22 fill=%22%23111111%22%3EKOPI ANOM%3C/text%3E%3Ctext x=%2250%25%22 y=%2256%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2214%22 fill=%22%23666662%22%3EBatch Passport%3C/text%3E%3C/svg%3E';"
                                    class="w-full h-full object-cover"
                                />
                                <div
                                    id="passport-verified-seal"
                                    class="absolute bottom-3 right-3 w-11 h-11 rounded-full text-white flex flex-col items-center justify-center shadow-md border-2 border-white"
                                    :class="currentBatch.is_archived ? 'bg-[#525250]' : 'bg-[#16A34A]'"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 6 9 17l-5-5" />
                                    </svg>
                                    <span class="text-[7px] font-extrabold tracking-wider uppercase leading-none mt-0.5">
                                        {{ currentBatch.is_archived ? 'ARSIP' : 'VERIFIED' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5 flex flex-col justify-center">
                            <div>
                                <span
                                    id="passport-badge"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider"
                                    :class="
                                        currentBatch.is_archived
                                            ? 'bg-[#F0F0EE] text-[#555553] border border-[#E5E5E3]'
                                            : 'bg-[#F0FDF4] text-[#16A34A] border border-[#BBF7D0]'
                                    "
                                >
                                    {{ currentBatch.badge_text }}
                                </span>
                            </div>

                            <h1 id="passport-title" class="mt-3.5 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111111] leading-tight">
                                {{ currentBatch.title }}
                            </h1>

                            <p id="passport-subtitle" class="mt-2.5 text-xs sm:text-sm text-[#5E5E5A] leading-relaxed">
                                {{ currentBatch.subtitle }}
                            </p>

                            <div class="mt-5 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F7F7F5] border border-[#E5E5E3] text-xs font-semibold text-[#111111]">
                                    <svg class="w-3.5 h-3.5 text-[#DC2626]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                        <circle cx="12" cy="10" r="3" />
                                    </svg>
                                    <span id="passport-lokasi">{{ currentBatch.lokasi }}</span>
                                </span>
                                <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#F7F7F5] border border-[#E5E5E3] text-xs font-semibold text-[#111111]">
                                    Lot: <span id="passport-lot" class="ml-1 font-bold">{{ currentBatch.kode }}</span>
                                </span>
                                <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#F7F7F5] border border-[#E5E5E3] text-xs font-semibold text-[#111111]">
                                    Varietas: <span id="passport-varietas" class="ml-1 font-bold">{{ currentBatch.varietas }}</span>
                                </span>
                            </div>
                        </div>

                        <div class="lg:col-span-4 lg:border-l lg:border-[#ECECE8] lg:pl-7 grid grid-cols-2 gap-3 content-center">
                            <div class="p-3.5 rounded-xl bg-[#F8F8F6] border border-[#E5E5E3]">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E6A]">ASAL KEBUN</p>
                                <p id="metric-asal" class="mt-1.5 text-sm font-extrabold text-[#111111] tabular-nums">{{ currentBatch.asal_kebun }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-[#F8F8F6] border border-[#E5E5E3]">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E6A]">KADAR AIR</p>
                                <p id="metric-air" class="mt-1.5 text-sm font-extrabold text-[#16A34A] tabular-nums">{{ currentBatch.kadar_air }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-[#F8F8F6] border border-[#E5E5E3]">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E6A]">TANGGAL ROASTING</p>
                                <p id="metric-roast" class="mt-1.5 text-sm font-extrabold text-[#111111] tabular-nums">{{ currentBatch.tanggal_roasting }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-[#F8F8F6] border border-[#E5E5E3]">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E6A]">MASA PUNCAK RASA</p>
                                <p id="metric-puncak" class="mt-1.5 text-sm font-extrabold text-[#111111] tabular-nums">{{ currentBatch.puncak_rasa }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Timeline -->
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7">
                        <div>
                            <h2 class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-[#111111]">
                                Jejak Perjalanan Kopimu
                            </h2>
                            <p class="mt-1 text-xs sm:text-sm text-[#5E5E5A]">
                                Lima tahap kendali mutu dengan data telemetri roastery dari kebun hingga cangkirmu.
                            </p>
                        </div>
                        <span class="inline-flex items-center self-start sm:self-auto px-3 py-1 rounded-full bg-[#DCFCE7] text-[#15803D] text-[10px] font-extrabold uppercase tracking-wider">
                            5 TAHAP &bull; 100% TERCATAT
                        </span>
                    </div>

                    <div class="relative pl-10 sm:pl-12 space-y-5">
                        <div class="absolute left-[15px] sm:left-[17px] top-6 bottom-8 w-[2px] bg-[#16A34A]/70" aria-hidden="true"></div>

                        <div id="timeline-stages-container" class="space-y-5">
                            <div v-for="stage in currentBatch.timeline" :key="stage.step" class="relative">
                                <div class="absolute -left-10 sm:-left-12 top-5 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#16A34A] text-white text-xs font-extrabold flex items-center justify-center ring-4 ring-[#F2F2F0] tabular-nums">
                                    {{ stage.step }}
                                </div>
                                <div class="bg-white rounded-2xl border border-[#E5E5E3] p-5 sm:p-6 flex flex-col-reverse sm:flex-row items-start justify-between gap-5 shadow-[0_1px_4px_rgba(17,17,17,0.02)]">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-[11px] font-semibold text-[#6E6E6A]">{{ stage.date }}</p>
                                        <h3 class="mt-1 text-base sm:text-lg font-extrabold text-[#111111]">
                                            {{ stage.title }}
                                        </h3>
                                        <p class="mt-2 text-xs sm:text-sm text-[#5E5E5A] leading-relaxed">
                                            {{ stage.desc }}
                                        </p>
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <span
                                                v-for="stat in stage.stats"
                                                :key="stat"
                                                class="inline-flex items-center px-3 py-1 rounded-lg bg-[#F5F5F3] border border-[#E5E5E3] text-[11px] font-semibold text-[#333330]"
                                            >
                                                {{ stat }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="w-full sm:w-48 shrink-0">
                                        <img
                                            :src="stage.image"
                                            :alt="stage.image_alt"
                                            width="384"
                                            height="256"
                                            loading="lazy"
                                            decoding="async"
                                            referrerpolicy="no-referrer"
                                            :onerror="`this.onerror=null;this.src='data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22400%22 height=%22260%22 viewBox=%220 0 400 260%22%3E%3Crect width=%22400%22 height=%22260%22 fill=%22%23EAE8E3%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-weight=%22bold%22 font-size=%2216%22 fill=%22%23555553%22%3ETahap ${stage.step} - Kopi Anom%3C/text%3E%3C/svg%3E';`"
                                            class="w-full sm:w-48 h-32 object-cover rounded-xl bg-[#EAE8E3]"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Stage 05 -->
                        <div class="relative">
                            <div class="absolute -left-10 sm:-left-12 top-6 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#16A34A] text-white text-xs font-extrabold flex items-center justify-center ring-4 ring-[#F2F2F0] tabular-nums">
                                05
                            </div>
                            <div class="bg-[#111111] text-white rounded-2xl p-6 sm:p-7 shadow-lg">
                                <span
                                    id="stage5-status-badge"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#16A34A]/20 border border-[#16A34A]/40 text-[#4ADE80] text-[10px] font-extrabold uppercase tracking-wider"
                                >
                                    {{ currentBatch.status_tahap_5 }}
                                </span>

                                <h3 class="mt-3.5 text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                                    05. Tiba di Tangan Pelanggan
                                </h3>
                                <p id="stage5-desc" class="mt-2 text-xs sm:text-sm text-[#B8B8B2] leading-relaxed max-w-2xl">
                                    {{ currentBatch.tahap_5_desc }}
                                </p>

                                <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="p-4 rounded-xl bg-[#1C1C1A] border border-[#2C2C29]">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#9A9A94]">
                                            PANDUAN TAKARAN TUBRUK
                                        </p>
                                        <p id="stage5-tubruk" class="mt-1.5 text-sm font-extrabold text-white">
                                            Tubruk: {{ currentBatch.takaran_tubruk }}
                                        </p>
                                    </div>
                                    <div class="p-4 rounded-xl bg-[#1C1C1A] border border-[#2C2C29]">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#9A9A94]">
                                            PANDUAN TAKARAN BARISTA
                                        </p>
                                        <p id="stage5-barista" class="mt-1.5 text-sm font-extrabold text-white">
                                            V60 Barista: {{ currentBatch.takaran_barista }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-6 flex flex-wrap items-center gap-3">
                                    <button
                                        type="button"
                                        id="stage5-order-btn"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white text-[#111111] text-xs font-extrabold hover:bg-[#EAE8E3] transition cursor-pointer"
                                        @click="openBatchOrderModal(activeCode)"
                                    >
                                        <span>Pesan Ulang Batch Ini &rarr;</span>
                                    </button>
                                    <a
                                        id="stage5-wa-review"
                                        :href="waReviewHref"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-[#3A3A36] bg-transparent text-white text-xs font-bold hover:bg-[#1E1E1C] transition"
                                    >
                                        <span>Kirim Ulasan via WhatsApp</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Flavor profile + radar -->
                <div class="bg-white rounded-2xl border border-[#E5E5E3] p-6 sm:p-8 shadow-[0_2px_10px_rgba(17,17,17,0.03)]">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-6">
                            <span class="text-[10px] font-bold uppercase tracking-widest text-[#6E6E6A]">
                                PROFIL KARAKTER RASA ROASTERY
                            </span>
                            <h2 id="flavor-heading" class="mt-2 text-2xl sm:text-[26px] font-extrabold tracking-tight text-[#111111]">
                                {{ currentBatch.flavor_title }}
                            </h2>

                            <div id="flavor-pills-container" class="mt-4 flex flex-wrap gap-2">
                                <span
                                    v-for="note in currentBatch.flavor_notes"
                                    :key="note"
                                    class="px-3.5 py-1.5 rounded-full bg-[#F5F5F3] border border-[#E5E5E3] text-xs font-semibold text-[#111111]"
                                >
                                    {{ note }}
                                </span>
                            </div>

                            <div class="mt-6">
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#16A34A]">
                                    CATATAN ROASTER
                                </p>
                                <p id="roaster-note-text" class="mt-2 text-xs sm:text-sm text-[#555552] leading-relaxed">
                                    {{ currentBatch.roaster_note }}
                                </p>
                            </div>

                            <div class="mt-6 p-4 rounded-xl bg-[#F8F8F6] border border-[#E5E5E3] flex items-center gap-3.5">
                                <span class="w-9 h-9 rounded-full bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 6 9 17l-5-5" />
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-[11px] text-[#6E6E6A] font-medium">Diverifikasi oleh:</p>
                                    <p id="roaster-verifier" class="text-xs sm:text-sm font-extrabold text-[#111111]">
                                        {{ currentBatch.roaster_verifier }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-6 lg:border-l lg:border-[#ECECE8] lg:pl-8 flex flex-col items-center">
                            <h3 class="text-xs sm:text-sm font-extrabold text-[#111111] text-center">
                                Profil Karakter Rasa (Skala 1–5)
                            </h3>

                            <div class="mt-3 w-full max-w-[320px]">
                                <svg
                                    id="radar-svg"
                                    viewBox="0 0 320 290"
                                    class="w-full h-auto overflow-visible"
                                    aria-label="Grafik Pentagon Radar Profil Karakter Rasa"
                                >
                                    <g id="radar-grid" stroke="#E2E2DE" stroke-width="1" fill="none">
                                        <polygon v-for="(pts, i) in radarGrid" :key="i" :points="pts" />
                                    </g>

                                    <g id="radar-axes" stroke="#E2E2DE" stroke-width="1">
                                        <line v-for="(ax, i) in radarAxes" :key="i" :x1="ax.x1" :y1="ax.y1" :x2="ax.x2" :y2="ax.y2" />
                                    </g>

                                    <polygon
                                        id="radar-polygon"
                                        fill="rgba(22, 163, 74, 0.16)"
                                        stroke="#16A34A"
                                        stroke-width="2.2"
                                        stroke-linejoin="round"
                                        :points="radarPolygonPoints"
                                    ></polygon>

                                    <g id="radar-points">
                                        <circle
                                            v-for="(pt, i) in radarPoints"
                                            :key="i"
                                            :cx="pt.cx"
                                            :cy="pt.cy"
                                            r="4"
                                            fill="#16A34A"
                                            stroke="#FFFFFF"
                                            stroke-width="1.5"
                                        />
                                    </g>

                                    <g id="radar-labels">
                                        <text
                                            v-for="label in radarLabels"
                                            :key="label.name"
                                            :x="label.x"
                                            :y="label.y"
                                            text-anchor="middle"
                                            font-family="Plus Jakarta Sans, sans-serif"
                                        >
                                            <tspan :x="label.x" dy="-0.2em" font-size="10.5" font-weight="600" fill="#555552">{{ label.name }}</tspan>
                                            <tspan :x="label.x" dy="1.2em" font-size="11" font-weight="800" fill="#16A34A">{{ label.value }}</tspan>
                                        </text>
                                    </g>
                                </svg>
                            </div>

                            <div id="radar-bars" class="mt-2 w-full max-w-[320px] space-y-2.5 text-xs">
                                <div v-for="bar in radarBars" :key="bar.metric" class="flex items-center gap-3">
                                    <span class="w-16 font-semibold text-[#555552]">{{ bar.metric }}</span>
                                    <div class="flex-1 h-1.5 rounded-full bg-[#EAEAE6] overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-[#16A34A] transition-all duration-300"
                                            :style="`width: ${bar.widthPct}%`"
                                        ></div>
                                    </div>
                                    <span class="w-12 text-right font-extrabold text-[#111111] tabular-nums">{{ bar.scoreText }} / 5</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ---------- TAB: DAFTAR ---------- -->
            <section id="tab-panel-daftar" class="space-y-10" :class="currentTab === 'daftar' ? '' : 'hidden'">
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-[#16A34A]">
                                STOK ROASTERY TERKINI
                            </span>
                            <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-[#111111]">
                                Batch Segar yang Masih Tersedia
                            </h2>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <article
                            v-for="ab in activeListBatches"
                            :key="ab.kode"
                            class="bg-white rounded-2xl border border-[#E5E5E3] p-5 flex flex-col justify-between shadow-[0_2px_8px_rgba(17,17,17,0.03)]"
                        >
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider border"
                                        :class="
                                            ab.status_type === 'limited'
                                                ? 'bg-amber-50 text-amber-700 border-amber-200'
                                                : ab.status_type === 'fermenting'
                                                  ? 'bg-[#F3F4F6] text-[#374151] border-[#D1D5DB]'
                                                  : 'bg-[#F0FDF4] text-[#16A34A] border-[#BBF7D0]'
                                        "
                                    >
                                        {{ ab.stock_badge }}
                                    </span>
                                    <span class="text-[11px] font-mono font-bold text-[#6E6E6A]">
                                        {{ ab.kode }}
                                    </span>
                                </div>

                                <div class="mt-4 flex items-center gap-4">
                                    <img
                                        :src="ab.thumbnail"
                                        :alt="`Kemasan ${ab.short_title} (${ab.kode})`"
                                        width="128"
                                        height="128"
                                        loading="lazy"
                                        decoding="async"
                                        referrerpolicy="no-referrer"
                                        onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22120%22 height=%22120%22 viewBox=%220 0 120 120%22%3E%3Crect width=%22120%22 height=%22120%22 fill=%22%23EAE8E3%22/%3E%3Ctext x=%2250%25%22 y=%2252%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-weight=%22bold%22 font-size=%2214%22 fill=%22%23111111%22%3EANOM%3C/text%3E%3C/svg%3E';"
                                        class="w-16 h-16 rounded-xl object-cover shrink-0 border border-[#E5E5E3] bg-[#EAE8E3]"
                                    />
                                    <div class="min-w-0">
                                        <h3 class="text-base font-extrabold text-[#111111] leading-snug">
                                            {{ ab.short_title }}
                                        </h3>
                                        <p class="mt-1 text-xs text-[#5E5E5A]">
                                            {{ ab.asal_kebun }} &bull; {{ ab.tanggal_roasting }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <div class="flex items-center justify-between text-[11px] font-semibold text-[#5E5E5A] mb-1.5">
                                        <span>{{ ab.status_type === 'fermenting' ? 'Slot Pre-Order Tersedia' : 'Sisa Stok Batch' }}</span>
                                        <span class="font-bold text-[#111111] tabular-nums">{{ ab.stock_remaining }}/{{ ab.stock_total }} Pouch</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-[#ECECE8] overflow-hidden">
                                        <div
                                            class="h-full rounded-full"
                                            :class="
                                                ab.status_type === 'limited'
                                                    ? 'bg-amber-500'
                                                    : ab.status_type === 'fermenting'
                                                      ? 'bg-[#525250]'
                                                      : 'bg-[#16A34A]'
                                            "
                                            :style="`width: ${ab.stock_total > 0 ? Math.round((ab.stock_remaining / ab.stock_total) * 100) : 0}%`"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 pt-4 border-t border-[#F0EFEA] flex items-center gap-2.5">
                                <button
                                    type="button"
                                    :data-open-passport="ab.kode"
                                    class="flex-1 py-2.5 px-4 rounded-lg border border-[#E5E5E3] bg-white text-[#111111] text-xs font-bold hover:border-[#111111] hover:bg-[#F8F8F6] transition cursor-pointer"
                                    @click="openPassport(ab.kode)"
                                >
                                    Lihat Paspor
                                </button>
                                <button
                                    type="button"
                                    :data-order-batch="ab.kode"
                                    class="flex-1 py-2.5 px-4 rounded-lg bg-[#111111] text-white text-xs font-bold text-center hover:bg-[#2A2A28] transition cursor-pointer"
                                    @click="openBatchOrderModal(ab.kode)"
                                >
                                    {{ ab.status_type === 'fermenting' ? 'Booking Pre-Order' : 'Pesan' }}
                                </button>
                            </div>
                        </article>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-[#E5E5E3] overflow-hidden shadow-[0_2px_8px_rgba(17,17,17,0.03)]">
                    <div class="p-5 sm:p-6 border-b border-[#E5E5E3]">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#6E6E6A]">
                            ARSIP TRANSPARANSI ROASTERY
                        </span>
                        <h2 class="mt-1 text-lg sm:text-xl font-extrabold tracking-tight text-[#111111]">
                            Riwayat Batch Sebelumnya - Sudah Habis Terjual
                        </h2>
                        <p class="mt-1 text-xs text-[#5E5E5A]">
                            Setiap arsip batch tetap kami simpan agar pemilik kemasan lama selalu dapat memverifikasi asal kopi mereka.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-[#F8F8F6] border-b border-[#E5E5E3] text-[10px] font-bold uppercase tracking-wider text-[#6E6E6A]">
                                    <th class="py-3.5 px-5">Kode Batch</th>
                                    <th class="py-3.5 px-5">Varian Kopi</th>
                                    <th class="py-3.5 px-5">Asal &amp; Ketinggian</th>
                                    <th class="py-3.5 px-5">Tanggal Sangrai</th>
                                    <th class="py-3.5 px-5">Status</th>
                                    <th class="py-3.5 px-5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECECE8] text-xs">
                                <tr v-for="arc in archiveListBatches" :key="arc.kode" class="hover:bg-[#FAF9F7] transition-colors">
                                    <td class="py-4 px-5 font-mono font-bold text-[#111111] whitespace-nowrap">
                                        {{ arc.kode }}
                                    </td>
                                    <td class="py-4 px-5 font-bold text-[#111111] whitespace-nowrap">
                                        {{ arc.short_title }}
                                    </td>
                                    <td class="py-4 px-5 text-[#5E5E5A] whitespace-nowrap">
                                        {{ arc.lokasi }} ({{ arc.asal_kebun }})
                                    </td>
                                    <td class="py-4 px-5 text-[#5E5E5A] tabular-nums whitespace-nowrap">
                                        {{ arc.tanggal_roasting }}
                                    </td>
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F0F0EE] border border-[#E5E5E3] text-[10px] font-extrabold uppercase tracking-wider text-[#555553]">
                                            {{ arc.stock_badge }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-5 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            :data-open-passport="arc.kode"
                                            class="inline-flex items-center gap-1 text-xs font-extrabold text-[#111111] hover:underline cursor-pointer"
                                            @click="openPassport(arc.kode)"
                                        >
                                            <span>Buka Paspor &rarr;</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>

        <!-- ===================== FOOTER + FLOATING CART + MODALS ===================== -->
        <footer class="bg-[#111111] text-white mt-auto">
            <div class="border-b border-[#242422]">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <p class="text-xs text-[#C8C2BA]">
                        Punya kedai kopi atau butuh pasokan biji rutin dari Malang? Dapatkan harga khusus mitra kedai.
                    </p>
                    <a
                        :href="`https://wa.me/${adminWhatsapp}?text=${encodeURIComponent('Halo Tim Roastery Kopi Anom, saya ingin konsultasi pasokan biji kopi rutin / harga khusus mitra kedai.\n\nNama: \nNama Kedai/Usaha: \nKota: \nKebutuhan (kg/bulan): ')}`"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 bg-white text-[#111111] text-xs font-bold px-5 py-2.5 rounded-full hover:bg-[#F3EFE8] transition shrink-0"
                    >
                        <span>Hubungi Tim Roastery via WhatsApp</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
                        </svg>
                    </a>
                </div>
            </div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-10">
                    <div class="sm:col-span-2 lg:col-span-4">
                        <h2 class="text-sm font-extrabold uppercase tracking-wider text-white">
                            KOPI ANOM
                        </h2>
                        <p class="mt-3 text-xs text-[#8C857E] leading-relaxed max-w-xs">
                            Kopi satu desa dari lereng Malang. Dipetik merah, dijemur di atas para-para bersih, dan disangrai segar per batch kecil.
                        </p>
                    </div>

                    <div class="lg:col-span-3">
                        <h2 class="text-[11px] font-bold uppercase tracking-widest text-[#8C857E]">
                            Halaman Utama
                        </h2>
                        <ul class="mt-3.5 space-y-2.5 text-xs text-[#C8C2BA]">
                            <li>
                                <a href="/" class="hover:text-white transition-colors"> Beranda </a>
                            </li>
                            <li>
                                <a href="/batch" class="hover:text-white transition-colors"> Lacak Batch </a>
                            </li>
                            <li>
                                <a href="/login" class="hover:text-white transition-colors"> Masuk Akun </a>
                            </li>
                        </ul>
                    </div>

                    <div class="lg:col-span-2">
                        <h2 class="text-[11px] font-bold uppercase tracking-widest text-[#8C857E]">
                            Pintasan Cepat
                        </h2>
                        <ul class="mt-3.5 space-y-2.5 text-xs text-[#C8C2BA]">
                            <li>
                                <a href="/#katalog" class="hover:text-white transition-colors">
                                    Katalog &amp; Custom Mix
                                </a>
                            </li>
                            <li>
                                <a href="/#seduh" class="hover:text-white transition-colors">
                                    Panduan Seduh
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <h2 class="text-[11px] font-bold uppercase tracking-widest text-[#8C857E]">
                            ASAL &amp; KONTAK
                        </h2>
                        <ul class="mt-3.5 space-y-2.5 text-xs text-[#C8C2BA]">
                            <li>Kebun &amp; Roastery: Kabupaten Malang, Jawa Timur</li>
                            <li>Setiap kemasan dilengkapi QR Code pelacak batch.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Floating cart -->
            <div
                v-show="cartTotalQty > 0"
                id="batch-floating-cart"
                class="fixed bottom-6 right-6 z-40 transition-all duration-300 transform translate-y-0"
            >
                <button
                    type="button"
                    id="open-floating-cart-btn"
                    class="flex items-center gap-3 px-4.5 py-3 rounded-full bg-[#111111] text-white shadow-2xl hover:bg-[#222220] hover:scale-105 active:scale-95 transition-all border border-[#2D2D2A] cursor-pointer"
                    @click="openBatchOrderModal(selectedModalBatchCode)"
                >
                    <div class="relative">
                        <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" /><path d="M3 6h18" /><path d="M16 10a4 4 0 0 1-8 0" />
                        </svg>
                        <span id="floating-cart-count" class="absolute -top-1.5 -right-2 px-1.5 py-0.2 min-w-4 text-[10px] font-extrabold rounded-full bg-[#16A34A] text-white text-center tabular-nums">{{ cartTotalQty }}</span>
                    </div>
                    <div class="text-left">
                        <p class="text-[10px] font-medium text-[#A3A39E] uppercase tracking-wider">Nota Batch</p>
                        <p id="floating-cart-total" class="text-xs font-extrabold text-white tabular-nums">{{ formatRupiah(cartGrandTotalWithShipping) }}</p>
                    </div>
                    <span class="text-xs font-bold text-[#16A34A] flex items-center gap-1 pl-1 border-l border-[#333330]">
                        Checkout &rarr;
                    </span>
                </button>
            </div>

            <!-- Order modal -->
            <div
                v-show="orderModalOpen"
                id="batch-order-modal"
                class="fixed inset-0 z-50 items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-sm"
                :class="orderModalOpen ? 'flex' : 'hidden'"
                role="dialog"
                aria-modal="true"
                aria-labelledby="batch-order-modal-title"
                @click.self="closeBatchOrderModal"
            >
                <div class="w-full max-w-xl rounded-2xl bg-white border border-[#E5E5E3] p-5 sm:p-7 shadow-2xl max-h-[92vh] overflow-y-auto flex flex-col gap-5">
                    <div class="flex items-start justify-between gap-4 pb-4 border-b border-[#ECEAE4]">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#F1F0EC] text-[#141413] text-[10px] font-extrabold uppercase tracking-wider">
                                PESAN LANGSUNG BATCH KHUSUS
                            </span>
                            <h3 id="batch-order-modal-title" class="mt-1.5 text-lg font-extrabold text-[#141413]">
                                Pesan Batch Kopi Anom
                            </h3>
                        </div>
                        <button
                            type="button"
                            id="close-batch-order-modal"
                            aria-label="Tutup modal pemesanan"
                            class="w-8 h-8 rounded-lg border border-[#E5E4DF] bg-[#F7F6F2] text-[#5C5B57] hover:text-[#141413] flex items-center justify-center transition cursor-pointer"
                            @click="closeBatchOrderModal"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 6 6 18" /><path d="m6 6 12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="bg-[#F8F8F6] border border-[#E8E8E4] rounded-2xl p-4 sm:p-5">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span id="modal-batch-code-badge" class="px-2.5 py-0.5 rounded-full bg-[#111111] text-white text-[10px] font-mono font-bold tracking-wider">
                                        {{ modalBatch?.kode }}
                                    </span>
                                    <span id="modal-batch-stock" class="text-xs font-semibold text-[#16A34A] tabular-nums">
                                        Sisa {{ modalBatch?.stock_remaining || 0 }}/{{ modalBatch?.stock_total || 0 }} Pouch
                                    </span>
                                </div>
                                <h4 id="modal-batch-title" class="mt-2 text-base font-extrabold text-[#111111] leading-tight">
                                    {{ modalBatch?.title }}
                                </h4>
                            </div>
                            <div class="sm:text-right">
                                <span class="text-[10px] uppercase font-bold text-[#6E6E6A] block">Harga 200g</span>
                                <span id="modal-batch-price" class="text-base font-extrabold text-[#111111] tabular-nums">
                                    {{ modalBatchPrice }}
                                </span>
                            </div>
                        </div>

                        <div
                            v-show="modalPreorderVisible"
                            id="modal-preorder-notice"
                            class="mt-3.5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5 leading-relaxed"
                        >
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" />
                            </svg>
                            <span id="modal-preorder-text">{{ modalPreorderText }}</span>
                        </div>

                        <div class="mt-4 pt-3.5 border-t border-[#E8E8E4] space-y-3">
                            <div>
                                <label class="block text-[11px] font-bold text-[#5E5E5A] uppercase tracking-wider mb-2">
                                    PILIHAN GILINGAN (200G):
                                </label>
                                <div id="modal-grind-options" class="grid grid-cols-3 gap-2">
                                    <button
                                        v-for="grind in ['Biji Utuh', 'Halus', 'Kasar']"
                                        :key="grind"
                                        type="button"
                                        :data-modal-grind="grind"
                                        class="modal-grind-pill py-2 px-2.5 text-center text-xs rounded-lg border transition cursor-pointer"
                                        :class="
                                            modalSelectedGrind === grind
                                                ? 'font-bold bg-[#111111] text-white border-[#111111]'
                                                : 'font-semibold bg-white text-[#5E5E5A] border-[#E5E5E3] hover:border-[#111111]'
                                        "
                                        @click="modalSelectedGrind = grind"
                                    >
                                        {{ grind }}
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <label class="text-[11px] font-bold text-[#5E5E5A] uppercase tracking-wider">
                                    JUMLAH POUCH:
                                </label>
                                <div class="flex items-center gap-3">
                                    <div class="flex items-center border border-[#D5D5D0] rounded-lg bg-white overflow-hidden shadow-xs">
                                        <button
                                            type="button"
                                            id="modal-qty-minus"
                                            class="w-8 h-8 flex items-center justify-center text-sm font-bold text-[#111111] hover:bg-[#F2F2F0] transition cursor-pointer"
                                            aria-label="Kurangi jumlah"
                                            @click="modalQtyMinus"
                                        >
                                            &minus;
                                        </button>
                                        <span id="modal-qty-val" class="px-3 text-xs font-bold text-[#111111] tabular-nums select-none">
                                            {{ modalSelectedQty }}
                                        </span>
                                        <button
                                            type="button"
                                            id="modal-qty-plus"
                                            class="w-8 h-8 flex items-center justify-center text-sm font-bold text-[#111111] hover:bg-[#F2F2F0] transition cursor-pointer"
                                            aria-label="Tambah jumlah"
                                            @click="modalQtyPlus"
                                        >
                                            +
                                        </button>
                                    </div>
                                    <span id="modal-max-stock-text" class="text-[11px] text-[#7A7A75]">
                                        (Maks. {{ modalMaxStock }})
                                    </span>
                                </div>
                            </div>

                            <button
                                type="button"
                                id="modal-btn-add-batch"
                                class="w-full mt-2 py-2.5 px-4 rounded-xl bg-white hover:bg-[#F2F2EE] border border-[#D5D5CE] text-[#111111] text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer shadow-xs"
                                @click="addSelectedBatchToCart"
                            >
                                <span>+ Tambahkan Pouch Ini ke Nota Keranjang</span>
                            </button>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 rounded-2xl bg-[#FAFAF8] border border-[#E8E8E4]">
                        <div class="flex items-center justify-between pb-3 border-b border-[#ECEAE4]">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-[#111111] uppercase tracking-wider">
                                    Ringkasan Nota Pesanan
                                </span>
                                <span id="modal-cart-count-badge" class="px-2 py-0.5 rounded-full bg-[#111111] text-white text-[10px] font-extrabold tabular-nums">
                                    {{ cartTotalQty }} Pouch
                                </span>
                            </div>
                            <span class="text-[11px] text-[#7A7A75]">
                                Tersinkron dengan Nota Beranda
                            </span>
                        </div>

                        <div v-show="cart.length === 0" id="modal-cart-empty" class="py-5 text-center text-xs text-[#8A8A85]">
                            Belum ada item di nota. Klik tombol tambah di atas atau pilih varian lain.
                        </div>

                        <div id="modal-cart-items-list" class="divide-y divide-[#EFEFEA] max-h-44 overflow-y-auto pr-1">
                            <div
                                v-for="(item, idx) in cart"
                                :key="item.key"
                                class="py-2.5 flex items-center justify-between gap-3 text-xs"
                            >
                                <div class="flex-1 min-w-0">
                                    <p class="font-extrabold text-[#111111] truncate">{{ item.name }}</p>
                                    <p class="text-[11px] text-[#6E6E6A]">{{ item.grind || 'Biji' }} &bull; {{ item.weight || '200g' }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center border border-[#D5D5D0] rounded-md bg-white">
                                        <button
                                            type="button"
                                            :data-cart-minus="idx"
                                            class="w-6 h-6 flex items-center justify-center text-xs font-bold text-[#111111] hover:bg-[#F2F2F0] cursor-pointer"
                                            @click="cartDec(idx)"
                                        >
                                            &minus;
                                        </button>
                                        <span class="px-2 text-xs font-bold tabular-nums">{{ item.qty }}</span>
                                        <button
                                            type="button"
                                            :data-cart-plus="idx"
                                            class="w-6 h-6 flex items-center justify-center text-xs font-bold text-[#111111] hover:bg-[#F2F2F0] cursor-pointer"
                                            @click="cartInc(idx)"
                                        >
                                            +
                                        </button>
                                    </div>
                                    <span class="w-20 text-right font-extrabold text-[#111111] tabular-nums">{{ formatRupiah(item.price * item.qty) }}</span>
                                    <button
                                        type="button"
                                        :data-cart-remove="idx"
                                        class="text-[#999994] hover:text-red-600 transition p-1 cursor-pointer"
                                        aria-label="Hapus item"
                                        @click="cartRemove(idx)"
                                    >
                                        &times;
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 pt-3 border-t border-[#ECEAE4] space-y-1.5 text-xs">
                            <div class="flex justify-between text-[#6E6E6A]">
                                <span>Subtotal Produk</span>
                                <span id="modal-cart-subtotal" class="font-bold text-[#111111] tabular-nums">{{ formatRupiah(cartSubtotal) }}</span>
                            </div>
                            <div class="flex justify-between text-[#6E6E6A]">
                                <span>Ongkos Kirim Flat (Malang)</span>
                                <span id="modal-cart-shipping" class="font-bold text-[#111111] tabular-nums">{{ formatRupiah(shippingCost) }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-[#ECEAE4] text-sm font-extrabold text-[#111111]">
                                <span>Total Pembayaran</span>
                                <span id="modal-cart-grand-total" class="tabular-nums">{{ formatRupiah(cartGrandTotal) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3.5">
                        <span class="block text-xs font-bold text-[#111111] uppercase tracking-wider">
                            DATA PENGIRIMAN (KOTA / KAB. MALANG)
                        </span>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#5E5E5A] mb-1">Nama Lengkap</label>
                                <input
                                    id="batch-customer-name"
                                    type="text"
                                    v-model="customer.name"
                                    @input="saveCustomer"
                                    placeholder="Contoh: Budi Santoso"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#D5D5D0] text-xs text-[#111111] bg-white focus:outline-none focus:border-[#111111]"
                                />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#5E5E5A] mb-1">Nomor WhatsApp</label>
                                <input
                                    id="batch-customer-phone"
                                    type="tel"
                                    v-model="customer.phone"
                                    @input="saveCustomer"
                                    placeholder="Contoh: 081234567890"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#D5D5D0] text-xs text-[#111111] bg-white focus:outline-none focus:border-[#111111]"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-[#5E5E5A] mb-1">Alamat Pengiriman Lengkap</label>
                            <textarea
                                id="batch-customer-address"
                                rows="2"
                                v-model="customer.address"
                                @input="saveCustomer"
                                placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan"
                                class="w-full px-3.5 py-2 rounded-xl border border-[#D5D5D0] text-xs text-[#111111] bg-white focus:outline-none focus:border-[#111111]"
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-[#5E5E5A] mb-1">Kode Pos</label>
                            <input
                                id="batch-customer-postal"
                                type="text"
                                v-model="customer.postalCode"
                                @input="saveCustomer"
                                placeholder="Contoh: 65111"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#D5D5D0] text-xs text-[#111111] bg-white focus:outline-none focus:border-[#111111]"
                            />
                        </div>

                        <div
                            v-show="formError"
                            id="batch-form-error"
                            class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 font-medium"
                        >
                            {{ formError }}
                        </div>

                        <div class="pt-2 flex flex-col sm:flex-row gap-3">
                            <button
                                type="button"
                                id="btn-save-and-browse-more"
                                class="flex-1 py-3 px-4 rounded-xl border-2 border-[#111111] bg-white text-[#111111] text-xs font-bold hover:bg-[#F5F5F3] transition text-center cursor-pointer"
                                @click="saveAndBrowse"
                            >
                                + Simpan ke Nota &amp; Pilih Batch Lain
                            </button>
                            <button
                                type="button"
                                id="btn-confirm-and-pay"
                                class="flex-1 py-3 px-4 rounded-xl bg-[#111111] text-white text-xs font-extrabold hover:bg-[#2A2A28] transition text-center cursor-pointer flex items-center justify-center gap-1.5 shadow-md"
                                @click="confirmAndPay"
                            >
                                <span>Konfirmasi &amp; Bayar Pesanan &rarr;</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Invoice modal -->
            <div
                v-show="invoiceModalOpen"
                id="batch-invoice-modal"
                class="fixed inset-0 z-50 items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-sm"
                :class="invoiceModalOpen ? 'flex' : 'hidden'"
                role="dialog"
                aria-modal="true"
                aria-labelledby="batch-invoice-modal-title"
                @click.self="closeInvoiceModal"
            >
                <div class="w-full max-w-lg rounded-2xl bg-white border border-[#ECEAE4] p-6 sm:p-7 shadow-2xl max-h-[92vh] overflow-y-auto">
                    <div class="flex items-start justify-between gap-4 pb-4 border-b border-[#ECEAE4]">
                        <div>
                            <span id="batch-invoice-number-badge" class="inline-block px-2.5 py-0.5 rounded-full bg-[#F1F0EC] text-[#141413] text-[10px] font-extrabold uppercase tracking-wider">
                                INVOICE {{ invoice.number }}
                            </span>
                            <h3 id="batch-invoice-modal-title" class="mt-1.5 text-lg font-extrabold text-[#141413]">
                                Ringkasan Nota &amp; Pembayaran QRIS
                            </h3>
                        </div>
                        <button
                            type="button"
                            id="close-batch-invoice-modal"
                            aria-label="Tutup invoice"
                            class="w-8 h-8 rounded-lg border border-[#E5E4DF] bg-[#F7F6F2] text-[#5C5B57] hover:text-[#141413] flex items-center justify-center transition cursor-pointer"
                            @click="closeInvoiceModal"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 6 6 18" /><path d="m6 6 12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 p-3.5 rounded-xl bg-[#F7F6F2] border border-[#ECEAE4] text-xs space-y-1">
                        <p id="batch-invoice-customer-name" class="font-bold text-[#141413]">{{ invoice.name }}</p>
                        <p class="text-[#6B6A65]">
                            <span id="batch-invoice-customer-address">{{ invoice.address }}</span>
                            (Kode Pos: <span id="batch-invoice-customer-postal">{{ invoice.postalCode }}</span>)
                        </p>
                        <p id="batch-invoice-customer-phone" class="text-[#6B6A65]">{{ invoice.phone }}</p>
                    </div>

                    <div id="batch-invoice-items" class="mt-4 space-y-2 text-xs max-h-40 overflow-y-auto pr-1">
                        <div
                            v-for="(item, i) in invoice.items"
                            :key="i"
                            class="flex justify-between items-start py-1 border-b border-[#F0EFEA] last:border-b-0"
                        >
                            <div>
                                <p class="font-bold text-[#141413]">{{ item.name }}</p>
                                <p class="text-[11px] text-[#6B6A65]">{{ item.grind || 'Biji' }} &times; {{ item.qty }}</p>
                            </div>
                            <span class="font-extrabold text-[#141413] tabular-nums">{{ formatRupiah(item.price * item.qty) }}</span>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-[#ECEAE4] space-y-1.5 text-xs">
                        <div class="flex justify-between text-[#6B6A65]">
                            <span>Subtotal</span>
                            <span id="batch-invoice-subtotal" class="font-semibold text-[#141413]">{{ formatRupiah(invoice.subtotal) }}</span>
                        </div>
                        <div class="flex justify-between text-[#6B6A65]">
                            <span>Ongkir (Malang)</span>
                            <span class="font-semibold text-[#141413]">{{ formatRupiah(shippingCost) }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-[#ECEAE4] text-sm font-extrabold text-[#141413]">
                            <span>Total Pembayaran</span>
                            <span id="batch-invoice-grand-total">{{ formatRupiah(invoice.grandTotal) }}</span>
                        </div>
                    </div>

                    <div class="mt-5 p-4 rounded-xl border border-[#ECEAE4] bg-[#FAF9F6] flex flex-col sm:flex-row items-center gap-4">
                        <div class="p-2.5 bg-white rounded-xl border border-[#E5E4DF] shrink-0">
                            <svg class="w-24 h-24 text-[#141413]" viewBox="0 0 24 24" fill="currentColor" aria-label="QRIS Kopi Anom">
                                <path d="M3 3h7v7H3V3zm2 2v3h3V5H5zm9-2h7v7h-7V3zm2 2v3h3V5h-3zM3 14h7v7H3v-7zm2 2v3h3v-3H5zm10-2h2v2h-2v-2zm-3 0h2v3h-2v-3zm5 2h4v2h-4v-2zm-5 3h3v2h-3v-2zm4 0h2v2h-2v-2zm3-5h2v2h-2v-2zm0 5h2v2h-2v-2z" />
                            </svg>
                        </div>
                        <div class="text-center sm:text-left">
                            <span class="inline-block px-2 py-0.5 rounded bg-[#141413] text-white text-[10px] font-extrabold tracking-wider">QRIS KOPI ANOM</span>
                            <p class="mt-1.5 text-xs font-bold text-[#141413]">Scan untuk bayar via GoPay, OVO, Dana, atau M-Banking</p>
                            <p class="mt-1 text-[11px] text-[#6B6A65]">Setelah transfer, klik tombol di bawah agar tim roastery langsung memverifikasi batch pesananmu.</p>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-col sm:flex-row gap-2.5">
                        <a
                            id="batch-whatsapp-confirm-link"
                            :href="invoice.whatsappHref"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-[#16A34A] text-white text-xs font-bold hover:bg-[#15803D] transition shadow-md"
                        >
                            <span>Kirim Pesanan ke WhatsApp Admin &amp; Konfirmasi Pembayaran</span>
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <div v-else-if="loading" class="max-w-7xl mx-auto px-6 py-24 text-center text-sm text-[#6B6A65]">
        Memuat data batch…
    </div>

    <div v-else class="max-w-7xl mx-auto px-6 py-24 text-center">
        <h1 class="text-2xl font-extrabold text-[#111111]">Batch tidak ditemukan</h1>
        <p class="mt-2 text-sm text-[#5E5E5A]">Kode batch yang Anda cari tidak tersedia atau sudah diarsipkan.</p>
        <a href="/batch" class="mt-6 inline-block px-4 py-2.5 rounded-lg bg-[#111111] text-white text-xs font-semibold">Lihat semua batch</a>
    </div>
</template>
