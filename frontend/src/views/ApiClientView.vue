<script setup>
import { ref, reactive, computed, onMounted, nextTick } from 'vue';
import { useSeo } from '../composables/useSeo';

useSeo({
    title: 'API Integration & CORS Client — Kopi Anom (Week 13)',
    description: 'Klien pengujian internal REST API Kopi Anom berbasis Fetch API, JWT Bearer, FormData, dan CORS.',
    robots: 'noindex, nofollow',
});

const TOKEN_KEY = 'kopi_anom_token';
const USER_KEY = 'kopi_anom_user';

const year = new Date().getFullYear();

// ---------------------------------------------------------------------------
// Origin inspector (CORS)
// ---------------------------------------------------------------------------
const frontendOrigin = window.location.origin;
const apiBaseInput = ref(
    window.location.port === '3000' ? 'http://localhost:8000' : window.location.origin,
);

function getApiBase() {
    return (apiBaseInput.value.trim() || window.location.origin).replace(/\/+$/, '');
}

const originMode = ref('same');
const originBadgeText = computed(() => {
    if (originMode.value === 'same') return 'SAME-ORIGIN';
    if (originMode.value === 'cross') return 'CROSS-ORIGIN (CORS)';
    return 'INVALID URL';
});
const originBadgeClass = computed(() =>
    originMode.value === 'same'
        ? 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200'
        : 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-blue-50 text-blue-800 border border-blue-200',
);

function syncOriginBadge() {
    try {
        const targetOrigin = new URL(getApiBase()).origin;
        originMode.value = targetOrigin === window.location.origin ? 'same' : 'cross';
    } catch {
        originMode.value = 'invalid';
    }
}

function preset8000() {
    apiBaseInput.value = 'http://localhost:8000';
    syncOriginBadge();
    loadProducts();
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

const DEFAULT_PRODUCT_IMAGE =
    'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=500&q=80';

function resolveProductImage(product) {
    const rawUrl = product.image_url || product.image || '';
    if (!rawUrl) return DEFAULT_PRODUCT_IMAGE;
    if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://')) return rawUrl;
    return `${getApiBase()}/${rawUrl.replace(/^\/+/, '')}`;
}

// ---------------------------------------------------------------------------
// JWT authentication panel
// ---------------------------------------------------------------------------
const jwtEmail = ref('admin@kopianom.id');
const jwtPassword = ref('password');
const jwtStatus = ref({ hasToken: false, label: 'BELUM LOGIN', email: '' });
const jwtTokenPreview = ref('Token: (kosong — request ke protected API akan ditolak 401)');

const jwtBadgeClass = computed(() =>
    jwtStatus.value.hasToken
        ? 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200'
        : 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-50 text-amber-800 border border-amber-200',
);

function syncJwtIndicator() {
    const token = localStorage.getItem(TOKEN_KEY);
    const rawUser = localStorage.getItem(USER_KEY);
    let user = null;
    try {
        user = rawUser ? JSON.parse(rawUser) : null;
    } catch {
        user = null;
    }

    if (token) {
        jwtStatus.value = {
            hasToken: true,
            label: user?.email ? `AKTIF · ${user.email}` : 'TOKEN AKTIF',
            email: user?.email || '',
        };
        jwtTokenPreview.value = `Authorization: Bearer ${token.slice(0, 36)}...`;
    } else {
        jwtStatus.value = { hasToken: false, label: 'BELUM LOGIN', email: '' };
        jwtTokenPreview.value = 'Token: (kosong — request ke protected API akan ditolak 401)';
    }
}

// ---------------------------------------------------------------------------
// Live HTTP / JSON log
// ---------------------------------------------------------------------------
const log = reactive({
    methodUrl: 'Siap menjalankan request...',
    status: 'IDLE',
    statusClass: 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/10 text-white',
    body: 'Klik "Login & Simpan JWT" lalu muat data produk untuk melihat komunikasi JSON di sini.',
});

function logApiCall(method, url, status, payload, isOk) {
    log.methodUrl = `${method} ${url}`;
    log.status = `${status}`;
    log.statusClass = isOk
        ? 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30'
        : 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-red-500/20 text-red-300 border border-red-400/30';
    log.body = typeof payload === 'string' ? payload : JSON.stringify(payload, null, 2);
}

async function apiFetch(path, options = {}) {
    const url = `${getApiBase()}${path}`;
    const method = options.method || 'GET';
    const token = localStorage.getItem(TOKEN_KEY);

    const headers = {
        Accept: 'application/json',
        ...(options.headers || {}),
    };

    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    try {
        const response = await fetch(url, {
            ...options,
            method,
            headers,
        });

        const data =
            response.status === 204
                ? { message: '204 No Content — Data berhasil dihapus.' }
                : await response.json().catch(() => ({ message: 'Respons bukan JSON.' }));

        logApiCall(method, url, `${response.status} ${response.statusText}`, data, response.ok);

        return { ok: response.ok, status: response.status, data };
    } catch (error) {
        logApiCall(
            method,
            url,
            'CORS / NETWORK ERROR',
            `Request gagal dibaca browser (${error.message}). Periksa apakah server ${getApiBase()} aktif dan origin ${window.location.origin} diizinkan di config/cors.php.`,
            false,
        );

        return { ok: false, status: 0, data: null };
    }
}

// ---------------------------------------------------------------------------
// Create / update product form (FormData + Fetch)
// ---------------------------------------------------------------------------
const form = reactive({
    id: '',
    name: '',
    price: '88000',
    category: '100% MURNI',
    detail: 'Honey Sweet, Floral',
    description: '',
});
const prodImageInput = ref(null);

const isEditing = computed(() => Boolean(form.id));
const formModeTitle = computed(() =>
    isEditing.value
        ? `2. Edit Produk #${form.id} (`
        : '2. Tambah Produk (',
);
const submitLabel = computed(() =>
    isEditing.value ? `Simpan Perubahan #${form.id} (PUT)` : 'Kirim ke API (POST)',
);

function resetFormMode() {
    form.id = '';
    form.name = '';
    form.price = '88000';
    form.category = '100% MURNI';
    form.detail = 'Honey Sweet, Floral';
    form.description = '';
    if (prodImageInput.value) prodImageInput.value.value = '';
}

function startEdit(product) {
    form.id = product.id;
    form.name = product.name || '';
    form.price = Math.round(Number(product.price || 0));
    form.category = product.category || '100% MURNI';
    form.detail = product.detail || '';
    form.description = product.description || '';
    if (prodImageInput.value) prodImageInput.value.value = '';
    nextTick(() => {
        document.getElementById('prod-name')?.focus();
    });
}

async function submitLogin() {
    const email = jwtEmail.value.trim();
    const password = jwtPassword.value;

    const result = await apiFetch('/api/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
    });

    if (result.ok && result.data?.access_token) {
        localStorage.setItem(TOKEN_KEY, result.data.access_token);
        localStorage.setItem(USER_KEY, JSON.stringify(result.data.user || {}));
        document.cookie = `kopi_anom_token=${encodeURIComponent(result.data.access_token)}; path=/; max-age=${Number(result.data.expires_in || 3600)}; SameSite=Lax`;
        syncJwtIndicator();
        await loadProducts();
    }
}

async function clearToken() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    document.cookie = 'kopi_anom_token=; path=/; max-age=0; SameSite=Lax';
    syncJwtIndicator();
    await loadProducts();
}

async function submitProduct() {
    const editingId = String(form.id || '').trim();
    const file = prodImageInput.value?.files?.[0];

    const formData = new FormData();
    formData.append('name', form.name.trim());
    formData.append('price', form.price);
    formData.append('category', String(form.category || '').trim());
    formData.append('detail', String(form.detail || '').trim());
    formData.append('description', String(form.description || '').trim());

    if (file) {
        formData.append('image', file);
    }

    let result;
    if (editingId) {
        formData.append('_method', 'PUT');
        result = await apiFetch(`/api/products/${editingId}`, {
            method: 'POST',
            body: formData,
        });
    } else {
        result = await apiFetch('/api/products', {
            method: 'POST',
            body: formData,
        });
    }

    if (result.ok) {
        resetFormMode();
        await loadProducts();
    }
}

// ---------------------------------------------------------------------------
// Product list (GET /api/products)
// ---------------------------------------------------------------------------
const products = ref([]);
const productsSummary = ref('Dirender secara dinamis menggunakan JavaScript Fetch API.');
const productsState = ref('loading'); // loading | error | ready
const productsError = ref('');

async function loadProducts() {
    const result = await apiFetch('/api/products');

    if (!result.ok) {
        const msg =
            result.data?.message ||
            'Tidak dapat memuat produk (pastikan sudah Login JWT dan CORS diizinkan).';
        productsSummary.value = `Gagal memuat katalog (HTTP ${result.status || 'ERR'}).`;
        productsError.value = `${msg} — Klik tombol "Login & Simpan JWT" di sebelah kiri terlebih dahulu.`;
        productsState.value = 'error';
        return;
    }

    products.value = Array.isArray(result.data) ? result.data : [];
    productsSummary.value = `Menampilkan ${products.value.length} produk dari endpoint GET /api/products.`;
    productsState.value = 'ready';
}

async function deleteProduct(id) {
    const result = await apiFetch(`/api/products/${id}`, { method: 'DELETE' });

    if (result.ok) {
        if (String(form.id) === String(id)) {
            resetFormMode();
        }
        await loadProducts();
    }
}

onMounted(() => {
    syncOriginBadge();
    syncJwtIndicator();
    loadProducts();
});
</script>

<template>
    <div class="min-h-screen flex flex-col justify-between bg-[#FAF9F6] text-[#141413]">
        <header class="w-full border-b border-[#EDE7DC]/80 bg-[#F2F2F0]/90 backdrop-blur-md sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="/" class="inline-flex items-center gap-2.5 shrink-0">
                    <span class="text-sm font-extrabold tracking-tight uppercase text-[#111111]">
                        KOPI ANOM &bull; CORS &amp; API CLIENT
                    </span>
                </a>

                <div class="flex items-center gap-4">
                    <a href="/panel/products" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                        Upload Blade (W12)
                    </a>
                    <a href="/swagger" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                        Swagger
                    </a>
                    <a
                        href="/#katalog"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition"
                    >
                        <span>Beranda &rarr;</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col gap-6">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-[#EDE7DC] text-[#4E4A43] text-[10px] font-extrabold uppercase tracking-widest">
                        WEEK 13 &bull; SPRINT 11: CORS, JWT &amp; FETCH API CRUD
                    </span>
                    <h1 class="mt-2.5 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#141413]">
                        Frontend REST API Integration
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-[#6B6A65]">
                        Seluruh operasi Login JWT, <code class="font-mono">GET</code>,
                        <code class="font-mono">POST (FormData)</code>, <code class="font-mono">PUT</code>, dan
                        <code class="font-mono">DELETE</code> dijalankan murni lewat JavaScript
                        <code class="font-mono">fetch()</code> tanpa reload halaman.
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-4 border border-[#E5DFD5] flex flex-col gap-2 min-w-[320px]">
                    <div class="flex items-center justify-between gap-3 text-xs">
                        <span class="font-bold text-[#141413]">Origin Inspector (CORS)</span>
                        <span :class="originBadgeClass">{{ originBadgeText }}</span>
                    </div>
                    <div class="text-[11px] text-[#6B6A65]">
                        Frontend Origin:
                        <code class="font-mono font-semibold text-[#141413]">{{ frontendOrigin }}</code>
                    </div>
                    <div class="flex items-center gap-2">
                        <input
                            v-model="apiBaseInput"
                            type="url"
                            aria-label="Target API Base URL"
                            class="flex-1 px-3 py-1.5 rounded-lg border border-[#D8D5CE] bg-[#FAF9F6] text-xs font-mono focus:outline-none focus:bg-white focus:border-[#141413]"
                            @input="syncOriginBadge"
                        />
                        <button
                            type="button"
                            class="px-2.5 py-1.5 rounded-lg border border-[#D8D5CE] bg-[#FAF9F6] hover:bg-white text-[11px] font-bold cursor-pointer"
                            title="Arahkan ke http://localhost:8000 untuk menguji Cross-Origin (mis. dari localhost:3000 atau 127.0.0.1:8000)"
                            @click="preset8000"
                        >
                            localhost:8000
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-5 flex flex-col gap-6">
                    <!-- 1. JWT Authentication Panel -->
                    <section class="bg-white rounded-3xl p-6 border border-[#E5DFD5] shadow-[0_8px_28px_rgba(20,20,19,0.04)]">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-extrabold text-[#141413]">
                                1. Autentikasi JWT (<code class="font-mono text-xs">POST /api/login</code>)
                            </h2>
                            <span :class="jwtBadgeClass">{{ jwtStatus.label }}</span>
                        </div>

                        <form class="mt-4 flex flex-col gap-3" @submit.prevent="submitLogin">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="jwt-email" class="block text-[11px] font-bold text-[#141413] mb-1">Email</label>
                                    <input
                                        id="jwt-email"
                                        v-model="jwtEmail"
                                        type="email"
                                        required
                                        class="w-full px-3 py-2 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs focus:outline-none focus:bg-white focus:border-[#141413]"
                                    />
                                </div>
                                <div>
                                    <label for="jwt-password" class="block text-[11px] font-bold text-[#141413] mb-1">Password</label>
                                    <input
                                        id="jwt-password"
                                        v-model="jwtPassword"
                                        type="password"
                                        required
                                        class="w-full px-3 py-2 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs focus:outline-none focus:bg-white focus:border-[#141413]"
                                    />
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="submit"
                                    class="flex-1 py-2.5 px-4 rounded-xl bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition cursor-pointer"
                                >
                                    Login &amp; Simpan JWT
                                </button>
                                <button
                                    type="button"
                                    class="py-2.5 px-3.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] hover:bg-white text-xs font-bold text-[#141413] transition cursor-pointer"
                                    @click="clearToken"
                                >
                                    Hapus Token
                                </button>
                            </div>
                        </form>

                        <p class="mt-3 text-[11px] font-mono text-[#5E5E5A] break-all">{{ jwtTokenPreview }}</p>
                    </section>

                    <!-- 2. Create / Update Product Form (FormData + Fetch) -->
                    <section class="bg-white rounded-3xl p-6 border border-[#E5DFD5] shadow-[0_8px_28px_rgba(20,20,19,0.04)]">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-extrabold text-[#141413]">
                                <template v-if="isEditing">
                                    2. Edit Produk #{{ form.id }} (<code class="font-mono text-xs">PUT /api/products/{{ form.id }}</code>)
                                </template>
                                <template v-else>
                                    2. Tambah Produk (<code class="font-mono text-xs">POST /api/products</code>)
                                </template>
                            </h2>
                            <button
                                type="button"
                                :class="[
                                    'px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-bold cursor-pointer',
                                    isEditing ? '' : 'hidden',
                                ]"
                                @click="resetFormMode"
                            >
                                Batal Edit
                            </button>
                        </div>
                        <p class="mt-1 text-xs text-[#6B6A65]">
                            Mengirim data &amp; gambar menggunakan <code class="font-mono">FormData</code> + header
                            <code class="font-mono">Authorization: Bearer</code>.
                        </p>

                        <form class="mt-4 flex flex-col gap-3.5" @submit.prevent="submitProduct">
                            <input type="hidden" :value="form.id" />

                            <div>
                                <label for="prod-name" class="block text-xs font-bold text-[#141413] mb-1">Nama Produk Kopi *</label>
                                <input
                                    id="prod-name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="Contoh: Arabica Kawi Honey"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                />
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="prod-price" class="block text-xs font-bold text-[#141413] mb-1">Harga (Rp) *</label>
                                    <input
                                        id="prod-price"
                                        v-model="form.price"
                                        type="number"
                                        min="0"
                                        required
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                    />
                                </div>
                                <div>
                                    <label for="prod-category" class="block text-xs font-bold text-[#141413] mb-1">Kategori</label>
                                    <input
                                        id="prod-category"
                                        v-model="form.category"
                                        type="text"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                    />
                                </div>
                            </div>

                            <div>
                                <label for="prod-detail" class="block text-xs font-bold text-[#141413] mb-1">Catatan Rasa (pisahkan koma)</label>
                                <input
                                    id="prod-detail"
                                    v-model="form.detail"
                                    type="text"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                />
                            </div>

                            <div>
                                <label for="prod-description" class="block text-xs font-bold text-[#141413] mb-1">Deskripsi</label>
                                <textarea
                                    id="prod-description"
                                    v-model="form.description"
                                    rows="2"
                                    placeholder="Deskripsi singkat karakter seduhan..."
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                ></textarea>
                            </div>

                            <div>
                                <label for="prod-image" class="block text-xs font-bold text-[#141413] mb-1">
                                    Foto Produk (Opsional saat Edit, &le; 2 MB)
                                </label>
                                <input
                                    id="prod-image"
                                    ref="prodImageInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="w-full px-3 py-2 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#141413] file:text-white file:font-semibold"
                                />
                            </div>

                            <button
                                type="submit"
                                class="w-full py-3 px-5 rounded-xl bg-[#141413] text-white text-xs sm:text-sm font-bold hover:bg-[#2B2B29] transition cursor-pointer"
                            >
                                {{ submitLabel }}
                            </button>
                        </form>
                    </section>
                </div>

                <!-- 3. Dynamic Product List & Live API Console -->
                <div class="lg:col-span-7 flex flex-col gap-6">
                    <section class="bg-[#141413] text-[#FAF9F6] rounded-3xl p-5 border border-[#2B2B29]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-[#D5CFC6]">
                                    Live HTTP / JSON Log
                                </span>
                                <span class="text-xs font-mono text-amber-300">{{ log.methodUrl }}</span>
                            </div>
                            <span :class="log.statusClass">{{ log.status }}</span>
                        </div>
                        <pre class="mt-3 p-3.5 rounded-2xl bg-black/40 text-[11px] font-mono text-emerald-300 overflow-x-auto max-h-48 whitespace-pre-wrap">{{ log.body }}</pre>
                    </section>

                    <section class="flex flex-col gap-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-extrabold text-[#141413]">
                                    3. Katalog Produk dari <code class="font-mono text-sm">GET /api/products</code>
                                </h2>
                                <p class="text-xs text-[#6B6A65]">{{ productsSummary }}</p>
                            </div>

                            <button
                                type="button"
                                class="px-4 py-2 rounded-xl bg-white border border-[#D8D5CE] hover:border-[#141413] text-xs font-bold text-[#141413] transition cursor-pointer"
                                @click="loadProducts"
                            >
                                Muat Ulang (GET)
                            </button>
                        </div>

                        <div class="flex flex-col gap-3.5">
                            <div
                                v-if="productsState === 'loading'"
                                class="bg-white rounded-2xl p-8 border border-[#E5DFD5] text-center text-xs text-[#6B6A65]"
                            >
                                Memuat data dari REST API...
                            </div>

                            <div
                                v-else-if="productsState === 'error'"
                                class="bg-red-50 rounded-2xl p-6 border border-red-200 text-xs text-red-800 font-semibold"
                            >
                                {{ productsError }}
                            </div>

                            <div
                                v-else-if="products.length === 0"
                                class="bg-white rounded-2xl p-8 border border-[#E5DFD5] text-center text-xs text-[#6B6A65]"
                            >
                                Belum ada produk di database. Gunakan form di kiri untuk menambahkan produk via POST /api/products.
                            </div>

                            <article
                                v-for="product in products"
                                :key="product.id"
                                class="bg-white rounded-2xl p-5 border border-[#E5DFD5] flex flex-col sm:flex-row gap-4 justify-between"
                            >
                                <div class="flex gap-4 min-w-0">
                                    <img
                                        :src="resolveProductImage(product)"
                                        :alt="product.name"
                                        class="w-20 h-20 rounded-xl object-cover border border-[#EDE7DC] shrink-0 bg-[#F4F3EF]"
                                    />
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#F1F0EC] text-[#5C5B57] text-[10px] font-bold uppercase">
                                                {{ product.category || '100% MURNI' }}
                                            </span>
                                            <span class="text-[11px] font-mono text-[#6B6A65]">ID #{{ product.id }}</span>
                                        </div>
                                        <h3 class="mt-1 text-base font-extrabold text-[#141413]">{{ product.name }}</h3>
                                        <p class="text-xs font-bold text-[#141413]">
                                            {{ formatRupiah(product.price) }}
                                            <span class="font-normal text-[#6B6A65]">/ 200g</span>
                                        </p>
                                        <p v-if="product.description" class="mt-1 text-xs text-[#6B6A65]">
                                            {{ product.description }}
                                        </p>
                                        <p class="mt-1 text-[11px] font-mono text-[#5E5E5A] break-all">
                                            image: {{ product.image || '-' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex sm:flex-col items-end justify-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        class="px-3.5 py-1.5 rounded-lg border border-[#D8D5CE] bg-[#FAF9F6] hover:bg-white text-xs font-bold text-[#141413] cursor-pointer"
                                        @click="startEdit(product)"
                                    >
                                        Edit (PUT)
                                    </button>
                                    <button
                                        type="button"
                                        class="px-3.5 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-xs font-bold text-red-700 cursor-pointer"
                                        @click="deleteProduct(product.id)"
                                    >
                                        Hapus (DELETE)
                                    </button>
                                </div>
                            </article>
                        </div>
                    </section>
                </div>
            </div>
        </main>

        <footer class="py-5 text-center text-[11px] text-[#7A756E] border-t border-[#EDE7DC]/70">
            &copy; {{ year }} Kopi Anom &bull; CORS &amp; API Integration (Sprint 11)
        </footer>
    </div>
</template>
