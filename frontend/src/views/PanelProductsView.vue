<script setup>
import { ref, computed, onMounted } from 'vue';
import api, { ProductsApi } from '../api';
import { useAuth } from '../composables/useAuth';
import { useSeo } from '../composables/useSeo';

const { state: authState, hydrate: hydrateAuth, logout: authLogout } = useAuth();

useSeo({
    title: 'Kelola & Upload Foto Produk — Kopi Anom',
    description: 'Panel internal pengelolaan katalog dan unggah foto produk Kopi Anom.',
    robots: 'noindex, nofollow',
});

const year = new Date().getFullYear();

// ---------------------------------------------------------------------------
// Data
// ---------------------------------------------------------------------------
const products = ref([]);
const loading = ref(true);

const statusMessage = ref('');
const validationErrors = ref([]);

async function loadProducts() {
    loading.value = true;
    try {
        const res = await ProductsApi.list();
        products.value = Array.isArray(res) ? res : res.data ?? [];
    } catch {
        /* ignore — Blade has no fetch for the list either */
    } finally {
        loading.value = false;
    }
}

// ---------------------------------------------------------------------------
// Auth banner (port of syncPanelAuth)
// ---------------------------------------------------------------------------
const isLoggedIn = computed(() => Boolean(authState.token));
const authLabel = computed(() => authState.user?.name || authState.user?.email || 'Akun Aktif');

const authBannerClass = computed(() =>
    isLoggedIn.value
        ? 'mb-6 p-4 rounded-2xl border bg-emerald-50 border-emerald-200 text-emerald-900 text-xs sm:text-sm flex flex-wrap items-center justify-between gap-3'
        : 'mb-6 p-4 rounded-2xl border bg-amber-50 border-amber-200 text-amber-900 text-xs sm:text-sm flex flex-wrap items-center justify-between gap-3'
);

const authMessage = computed(() =>
    isLoggedIn.value
        ? `Sesi aktif sebagai ${authLabel.value}. Anda dapat menambah, mengganti foto, atau menghapus produk.`
        : 'Anda belum masuk. Silakan login terlebih dahulu untuk menambah, mengganti foto, atau menghapus produk.'
);

function logout() {
    try {
        localStorage.removeItem('kopi_anom_token');
        localStorage.removeItem('kopi_anom_user');
        document.cookie = 'kopi_anom_token=; path=/; max-age=0; SameSite=Lax';
    } catch {
        /* ignore */
    }
    authLogout();
}

// ---------------------------------------------------------------------------
// Create form
// ---------------------------------------------------------------------------
const form = ref({
    name: '',
    price: 85000,
    category: '100% MURNI',
    detail: 'Brown Sugar, Sweet Citrus',
    description: '',
    image: null,
});

const creating = ref(false);

function onFileChange(e) {
    form.value.image = e.target.files?.[0] ?? null;
}

async function createProduct() {
    validationErrors.value = [];
    statusMessage.value = '';
    creating.value = true;
    try {
        const fd = new FormData();
        fd.append('name', form.value.name);
        fd.append('price', String(form.value.price));
        fd.append('category', form.value.category || '');
        fd.append('detail', form.value.detail || '');
        fd.append('description', form.value.description || '');
        if (form.value.image) fd.append('image', form.value.image);

        await api.post('/products', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        statusMessage.value = `Produk "${form.value.name}" berhasil diunggah!`;
        form.value = {
            name: '',
            price: 85000,
            category: '100% MURNI',
            detail: 'Brown Sugar, Sweet Citrus',
            description: '',
            image: null,
        };
        const fileInput = document.getElementById('image');
        if (fileInput) fileInput.value = '';
        await loadProducts();
    } catch (e) {
        const data = e?.response?.data;
        if (data?.errors) {
            validationErrors.value = Object.values(data.errors).flat();
        } else {
            validationErrors.value = [data?.message || 'Gagal menyimpan produk.'];
        }
    } finally {
        creating.value = false;
    }
}

// ---------------------------------------------------------------------------
// Per-product actions
// ---------------------------------------------------------------------------
function replaceImage(product, event) {
    const file = event.target.files?.[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('image', file);
    fd.append('_method', 'PUT');
    api.post(`/products/${product.id}`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
    })
        .then(() => loadProducts())
        .catch(() => {
            /* ignore */
        });
}

async function destroyProduct(product) {
    if (!confirm('Hapus produk ini beserta file fotonya?')) return;
    try {
        await ProductsApi.remove(product.id);
        await loadProducts();
    } catch {
        /* ignore */
    }
}

// ---------------------------------------------------------------------------
// Helpers mirroring the Product model accessors
// ---------------------------------------------------------------------------
const DEFAULT_PLACEHOLDER_IMAGE =
    'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=500&q=80';

function imageUrl(product) {
    return product?.image_url || DEFAULT_PLACEHOLDER_IMAGE;
}

function hasStoredImage(product) {
    const image = String(product?.image || '').replace(/^\/+/, '');
    return image.startsWith('products/') && !image.includes('..');
}

function formattedPrice(product) {
    return 'Rp ' + Number(product?.price ?? 0).toLocaleString('id-ID');
}

onMounted(() => {
    hydrateAuth();
    loadProducts();
});
</script>

<template>
    <div class="min-h-screen flex flex-col justify-between bg-[#FAF9F6] text-[#141413]">
        <header class="w-full border-b border-[#EDE7DC]/80 bg-[#F2F2F0]/90 backdrop-blur-md sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="/" class="inline-flex items-center gap-2.5 shrink-0">
                    <span class="text-sm font-extrabold tracking-tight uppercase text-[#111111]">KOPI ANOM &bull; FILE MANAGEMENT</span>
                </a>

                <div class="flex items-center gap-4">
                    <a href="/panel/batches" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                        Kelola Batch
                    </a>
                    <a href="/panel/api-client" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                        API Client (Week 13)
                    </a>
                    <a href="/swagger" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                        Swagger API
                    </a>
                    <a
                        href="/#katalog"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition"
                    >
                        <span>Lihat Katalog Beranda &rarr;</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="mb-8">
                <span class="inline-block px-3 py-1 rounded-full bg-[#EDE7DC] text-[#4E4A43] text-[10px] font-extrabold uppercase tracking-widest">
                    WEEK 12 &bull; FILE STORAGE &amp; FILE UPLOAD
                </span>
                <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#141413]">
                    Kelola Katalog &amp; Upload Foto Kopi
                </h1>
                <p class="mt-1.5 text-xs sm:text-sm text-[#6B6A65]">
                    File fisik disimpan ke <code class="px-1.5 py-0.5 rounded bg-[#EDE7DC]/70 text-[#141413] font-mono">storage/app/public/products</code>, sedangkan path relatifnya disimpan ke kolom <code class="px-1.5 py-0.5 rounded bg-[#EDE7DC]/70 text-[#141413] font-mono">products.image</code> di database.
                </p>
            </div>

            <div
                v-show="statusMessage"
                class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm font-semibold"
            >
                {{ statusMessage }}
            </div>

            <div id="panel-auth-banner" class="mb-6" :class="authBannerClass">
                <span id="panel-auth-message" class="font-semibold">{{ authMessage }}</span>
                <a
                    v-if="!isLoggedIn"
                    id="panel-auth-login-link"
                    href="/login"
                    class="px-3.5 py-1.5 rounded-xl bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition"
                >
                    Masuk Sekarang &rarr;
                </a>
                <button
                    v-if="isLoggedIn"
                    type="button"
                    id="panel-auth-logout-btn"
                    class="px-3.5 py-1.5 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100 transition cursor-pointer"
                    @click="logout"
                >
                    Keluar
                </button>
            </div>

            <div
                v-show="validationErrors.length > 0"
                class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm"
            >
                <p class="font-bold mb-1">Validasi gagal — periksa input berikut:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    <li v-for="(err, i) in validationErrors" :key="i">{{ err }}</li>
                </ul>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <section class="lg:col-span-5 bg-white rounded-3xl p-6 sm:p-8 border border-[#E5DFD5] shadow-[0_12px_40px_rgba(20,20,19,0.05)]">
                    <h2 class="text-lg font-extrabold text-[#141413]">Tambah Produk Kopi Baru</h2>
                    <p class="mt-1 text-xs text-[#6B6A65]">Form menggunakan <code class="font-mono">multipart/form-data</code> dengan batas gambar maks. 2048 KB (2 MB).</p>

                    <form class="mt-6 flex flex-col gap-4" novalidate @submit.prevent="createProduct">
                        <div>
                            <label for="name" class="block text-xs font-bold text-[#141413] mb-1.5">Nama Produk Kopi *</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                v-model="form.name"
                                required
                                placeholder="Contoh: Arabica Arjuno Natural"
                                class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                            />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="price" class="block text-xs font-bold text-[#141413] mb-1.5">Harga per 200g (Rp) *</label>
                                <input
                                    id="price"
                                    name="price"
                                    type="number"
                                    v-model="form.price"
                                    min="0"
                                    required
                                    class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                />
                            </div>
                            <div>
                                <label for="category" class="block text-xs font-bold text-[#141413] mb-1.5">Badge Kategori</label>
                                <input
                                    id="category"
                                    name="category"
                                    type="text"
                                    v-model="form.category"
                                    placeholder="100% MURNI"
                                    class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                />
                            </div>
                        </div>

                        <div>
                            <label for="detail" class="block text-xs font-bold text-[#141413] mb-1.5">Catatan Rasa / Tasting Notes (pisahkan koma)</label>
                            <input
                                id="detail"
                                name="detail"
                                type="text"
                                v-model="form.detail"
                                placeholder="Brown Sugar, Sweet Citrus"
                                class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                            />
                        </div>

                        <div>
                            <label for="description" class="block text-xs font-bold text-[#141413] mb-1.5">Deskripsi Singkat</label>
                            <textarea
                                id="description"
                                name="description"
                                rows="2"
                                v-model="form.description"
                                placeholder="Karakter rasa kopi saat diseduh tubruk maupun V60..."
                                class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                            ></textarea>
                        </div>

                        <div>
                            <label for="image" class="block text-xs font-bold text-[#141413] mb-1.5">File Foto Produk (JPG, PNG, WEBP &le; 2 MB) *</label>
                            <input
                                id="image"
                                name="image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                class="w-full px-3 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#141413] file:text-white file:font-semibold hover:file:bg-[#2B2B29]"
                                @change="onFileChange"
                            />
                        </div>

                        <button
                            type="submit"
                            :disabled="creating"
                            class="mt-2 w-full py-3.5 px-5 rounded-xl bg-[#141413] text-white text-xs sm:text-sm font-bold hover:bg-[#2B2B29] transition cursor-pointer"
                        >
                            Upload Foto &amp; Simpan Produk
                        </button>
                    </form>
                </section>

                <section class="lg:col-span-7 flex flex-col gap-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-extrabold text-[#141413]">Daftar Produk di Database ({{ products.length }})</h2>
                        <span class="text-xs text-[#6B6A65]">Terhubung langsung ke Katalog Beranda</span>
                    </div>

                    <article
                        v-for="product in products"
                        :key="product.id"
                        class="bg-white rounded-2xl p-5 border border-[#E5DFD5] flex flex-col sm:flex-row gap-4 justify-between"
                    >
                        <div class="flex gap-4">
                            <img
                                :src="imageUrl(product)"
                                :alt="product.name"
                                class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl object-cover border border-[#EDE7DC] shrink-0 bg-[#F4F3EF]"
                            />
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#F1F0EC] text-[#5C5B57] text-[10px] font-bold uppercase">
                                        {{ product.category || '100% MURNI' }}
                                    </span>
                                    <span
                                        v-if="hasStoredImage(product)"
                                        class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold"
                                    >
                                        LOCAL STORAGE
                                    </span>
                                    <span
                                        v-else
                                        class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold"
                                    >
                                        SEEDER URL
                                    </span>
                                </div>

                                <h3 class="mt-1.5 text-base font-extrabold text-[#141413]">{{ product.name }}</h3>
                                <p class="text-xs font-bold text-[#141413]">
                                    {{ formattedPrice(product) }} <span class="font-normal text-[#6B6A65]">/ 200g</span>
                                </p>
                                <p v-if="product.description" class="mt-1 text-xs text-[#6B6A65] line-clamp-2">
                                    {{ product.description }}
                                </p>
                                <p class="mt-1.5 text-[11px] font-mono text-[#5E5E5A] break-all">
                                    path DB: {{ product.image || '-' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-end justify-between gap-2 shrink-0">
                            <form class="flex items-center gap-1.5" @submit.prevent>
                                <label class="px-3 py-1.5 rounded-lg border border-[#D8D5CE] bg-[#FAF9F6] hover:bg-white text-[11px] font-bold text-[#141413] cursor-pointer">
                                    Ganti Foto
                                    <input
                                        type="file"
                                        name="image"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="hidden"
                                        @change="replaceImage(product, $event)"
                                    />
                                </label>
                            </form>

                            <form @submit.prevent="destroyProduct(product)">
                                <button
                                    type="submit"
                                    class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-[11px] font-bold text-red-700 cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </article>

                    <div
                        v-if="!loading && products.length === 0"
                        class="bg-white rounded-2xl p-8 border border-[#E5DFD5] text-center text-xs text-[#6B6A65]"
                    >
                        Belum ada produk di database. Silakan unggah produk pertama melalui form di samping.
                    </div>
                </section>
            </div>
        </main>

        <footer class="py-5 text-center text-[11px] text-[#7A756E] border-t border-[#EDE7DC]/70">
            &copy; {{ year }} Kopi Anom &bull; File Storage &amp; File Upload (Sprint 10)
        </footer>
    </div>
</template>
