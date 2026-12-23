<script setup>
import { ref, onMounted } from 'vue';
import { BatchesApi } from '../api';
import { useAuth } from '../composables/useAuth';
import { useSeo } from '../composables/useSeo';

const { hydrate: hydrateAuth } = useAuth();

useSeo({
    title: 'Kelola Batch & Paspor QR — Kopi Anom',
    description: 'Panel internal pengelolaan batch sangrai dan paspor transparansi Kopi Anom.',
    robots: 'noindex, nofollow',
});

const year = new Date().getFullYear();
const batches = ref([]);
const loading = ref(true);
const statusMessage = ref('');
const validationErrors = ref([]);
const creating = ref(false);

const form = ref({
    kode: '',
    status_type: 'available',
    title: '',
    short_title: '',
    price: 85000,
    stock_remaining: 20,
    stock_total: 30,
    lokasi: 'Kab. Malang, Jawa Timur',
    tanggal_roasting: '',
    varietas: '',
    thumbnail_file: null,
});

async function loadBatches() {
    loading.value = true;
    try {
        const res = await BatchesApi.list();
        batches.value = Array.isArray(res) ? res : res?.data ?? [];
    } catch {
        batches.value = [];
    } finally {
        loading.value = false;
    }
}

function onNewFileChange(e) {
    form.value.thumbnail_file = e.target.files?.[0] ?? null;
}

async function createBatch() {
    validationErrors.value = [];
    statusMessage.value = '';
    creating.value = true;
    try {
        const fd = new FormData();
        fd.append('kode', form.value.kode);
        fd.append('status_type', form.value.status_type);
        fd.append('title', form.value.title);
        if (form.value.short_title) fd.append('short_title', form.value.short_title);
        fd.append('price', String(form.value.price));
        fd.append('stock_remaining', String(form.value.stock_remaining));
        fd.append('stock_total', String(form.value.stock_total));
        if (form.value.lokasi) fd.append('lokasi', form.value.lokasi);
        if (form.value.tanggal_roasting) fd.append('tanggal_roasting', form.value.tanggal_roasting);
        if (form.value.varietas) fd.append('varietas', form.value.varietas);
        if (form.value.thumbnail_file) fd.append('thumbnail_file', form.value.thumbnail_file);

        const res = await BatchesApi.create(fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        statusMessage.value = res?.message || `Batch "${form.value.kode}" berhasil ditambahkan!`;
        form.value = {
            kode: '',
            status_type: 'available',
            title: '',
            short_title: '',
            price: 85000,
            stock_remaining: 20,
            stock_total: 30,
            lokasi: 'Kab. Malang, Jawa Timur',
            tanggal_roasting: '',
            varietas: '',
            thumbnail_file: null,
        };
        const fileEl = document.getElementById('batch-thumbnail');
        if (fileEl) fileEl.value = '';
        await loadBatches();
    } catch (e) {
        const data = e?.response?.data;
        if (data?.errors) {
            validationErrors.value = Object.values(data.errors).flat();
        } else {
            validationErrors.value = [data?.message || 'Gagal menyimpan batch.'];
        }
    } finally {
        creating.value = false;
    }
}

async function updateBatch(batch, event) {
    validationErrors.value = [];
    statusMessage.value = '';
    const formEl = event.target;
    const fileInput = formEl.querySelector('input[type="file"]');
    const file = fileInput?.files?.[0] ?? null;

    try {
        const fd = new FormData();
        fd.append('_method', 'PUT');
        fd.append('title', batch.title);
        fd.append('price', String(batch.price));
        fd.append('status_type', batch.status_type);
        fd.append('stock_remaining', String(batch.stock_remaining));
        fd.append('stock_total', String(batch.stock_total));
        if (file) fd.append('thumbnail_file', file);

        await BatchesApi.update(batch.kode, fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        if (fileInput) fileInput.value = '';
        statusMessage.value = `Batch "${batch.kode}" berhasil diperbarui.`;
        await loadBatches();
    } catch (e) {
        const data = e?.response?.data;
        validationErrors.value = data?.errors
            ? Object.values(data.errors).flat()
            : [data?.message || 'Gagal memperbarui batch.'];
    }
}

async function destroyBatch(batch) {
    if (!confirm(`Hapus batch ${batch.kode}?`)) return;
    statusMessage.value = '';
    try {
        await BatchesApi.remove(batch.kode);
        statusMessage.value = `Batch "${batch.kode}" berhasil dihapus.`;
        await loadBatches();
    } catch (e) {
        validationErrors.value = [e?.response?.data?.message || 'Gagal menghapus batch.'];
    }
}

onMounted(() => {
    hydrateAuth();
    loadBatches();
});
</script>

<template>
    <div class="min-h-screen flex flex-col justify-between bg-[#FAF9F6] text-[#141413]">
        <header class="w-full border-b border-[#EDE7DC]/80 bg-[#F2F2F0]/90 backdrop-blur-md sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="/" class="inline-flex items-center gap-2.5 shrink-0">
                    <span class="text-sm font-extrabold tracking-tight uppercase text-[#111111]">KOPI ANOM &bull; KELOLA BATCH</span>
                </a>

                <div class="flex items-center gap-4">
                    <a href="/panel/products" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                        Kelola Produk
                    </a>
                    <a href="/panel/api-client" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                        API Client (Week 13)
                    </a>
                    <a href="/swagger" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                        Swagger API
                    </a>
                    <a
                        href="/batch"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition"
                    >
                        <span>Lihat Halaman Batch &rarr;</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="mb-8">
                <span class="inline-block px-3 py-1 rounded-full bg-[#EDE7DC] text-[#4E4A43] text-[10px] font-extrabold uppercase tracking-widest">
                    ADMIN PANEL &bull; PASPOR BATCH
                </span>
                <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#141413]">
                    Kelola Batch &amp; Riwayat Sangrai
                </h1>
                <p class="mt-1.5 text-xs sm:text-sm text-[#6B6A65]">
                    Tambah atau perbarui batch aktif dan arsip habis terjual yang tampil di halaman <code class="px-1.5 py-0.5 rounded bg-[#EDE7DC]/70 text-[#141413] font-mono">/batch</code>.
                </p>
            </div>

            <div v-if="statusMessage" class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm font-semibold">
                {{ statusMessage }}
            </div>

            <div v-if="validationErrors.length" class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm">
                <p class="font-bold mb-1">Validasi gagal — periksa input berikut:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    <li v-for="(err, i) in validationErrors" :key="i">{{ err }}</li>
                </ul>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <section class="lg:col-span-5 bg-white rounded-3xl p-6 sm:p-8 border border-[#E5DFD5] shadow-[0_12px_40px_rgba(20,20,19,0.05)]">
                    <h2 class="text-lg font-extrabold text-[#141413]">Tambah Batch Baru</h2>
                    <p class="mt-1 text-xs text-[#6B6A65]">Setiap batch baru otomatis memiliki paspor &amp; link QR di halaman Lacak Batch.</p>

                    <form @submit.prevent="createBatch" class="mt-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="kode" class="block text-xs font-bold text-[#141413] mb-1.5">Kode Batch *</label>
                                <input
                                    id="kode"
                                    v-model="form.kode"
                                    type="text"
                                    required
                                    placeholder="Contoh: ANOM-01-GAY"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs font-mono uppercase text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>
                            <div>
                                <label for="status_type" class="block text-xs font-bold text-[#141413] mb-1.5">Status Batch *</label>
                                <select
                                    id="status_type"
                                    v-model="form.status_type"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                                    <option value="available">Tersedia (Aktif)</option>
                                    <option value="limited">Terbatas (Aktif)</option>
                                    <option value="fermenting">Pre-Order / Fermentasi</option>
                                    <option value="archived">Arsip (Habis Terjual)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="title" class="block text-xs font-bold text-[#141413] mb-1.5">Judul Batch *</label>
                            <input
                                id="title"
                                v-model="form.title"
                                type="text"
                                required
                                placeholder="Contoh: Arabica Gayo — Batch #1"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs sm:text-sm text-[#141413] focus:outline-none focus:border-[#141413]"
                            >
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="short_title" class="block text-xs font-bold text-[#141413] mb-1.5">Nama Singkat Tab</label>
                                <input
                                    id="short_title"
                                    v-model="form.short_title"
                                    type="text"
                                    placeholder="Contoh: Gayo #1"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>
                            <div>
                                <label for="price" class="block text-xs font-bold text-[#141413] mb-1.5">Harga / 200g (Rp) *</label>
                                <input
                                    id="price"
                                    v-model.number="form.price"
                                    type="number"
                                    min="0"
                                    step="1000"
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3.5">
                            <div>
                                <label for="stock_remaining" class="block text-xs font-bold text-[#141413] mb-1.5">Stok Tersisa *</label>
                                <input
                                    id="stock_remaining"
                                    v-model.number="form.stock_remaining"
                                    type="number"
                                    min="0"
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>
                            <div>
                                <label for="stock_total" class="block text-xs font-bold text-[#141413] mb-1.5">Total Stok *</label>
                                <input
                                    id="stock_total"
                                    v-model.number="form.stock_total"
                                    type="number"
                                    min="1"
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="lokasi" class="block text-xs font-bold text-[#141413] mb-1.5">Lokasi Kebun</label>
                                <input
                                    id="lokasi"
                                    v-model="form.lokasi"
                                    type="text"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>
                            <div>
                                <label for="tanggal_roasting" class="block text-xs font-bold text-[#141413] mb-1.5">Tanggal Sangrai</label>
                                <input
                                    id="tanggal_roasting"
                                    v-model="form.tanggal_roasting"
                                    type="text"
                                    placeholder="Contoh: 23 Des 2026"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="varietas" class="block text-xs font-bold text-[#141413] mb-1.5">Varietas Kopi</label>
                            <input
                                id="varietas"
                                v-model="form.varietas"
                                type="text"
                                placeholder="Contoh: Typica / Lini S"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                            >
                        </div>

                        <div>
                            <label for="batch-thumbnail" class="block text-xs font-bold text-[#141413] mb-1.5">Foto Thumbnail Batch (Opsional, &le; 2 MB)</label>
                            <input
                                id="batch-thumbnail"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                @change="onNewFileChange"
                                class="w-full text-xs text-[#6B6A65] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#141413] file:text-white hover:file:bg-[#2B2B29] cursor-pointer"
                            >
                        </div>

                        <button
                            type="submit"
                            :disabled="creating"
                            class="w-full py-3 px-4 rounded-xl bg-[#141413] text-white text-xs sm:text-sm font-bold hover:bg-[#2B2B29] transition cursor-pointer disabled:opacity-50"
                        >
                            {{ creating ? 'Menyimpan...' : 'Simpan Batch Baru' }}
                        </button>
                    </form>
                </section>

                <section class="lg:col-span-7 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-extrabold text-[#141413]">
                            Daftar Batch ({{ batches.length }})
                        </h2>
                        <span class="text-xs text-[#6B6A65]">Terhubung langsung ke halaman /batch</span>
                    </div>

                    <div v-if="loading" class="bg-white rounded-3xl p-8 border border-[#E5DFD5] text-center text-xs text-[#6B6A65]">
                        Memuat daftar batch...
                    </div>

                    <article
                        v-for="batch in batches"
                        :key="batch.id || batch.kode"
                        class="bg-white rounded-3xl p-5 border border-[#E5DFD5] shadow-[0_6px_24px_rgba(20,20,19,0.03)]"
                    >
                        <div class="flex flex-col sm:flex-row gap-4 items-start">
                            <img
                                :src="batch.thumbnail || '/images/arabica.jpeg'"
                                :alt="batch.title"
                                class="w-24 h-24 rounded-2xl object-cover shrink-0 bg-[#F1F0EC] border border-[#E5DFD5]"
                            >

                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span
                                            class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                            :class="batch.is_archived ? 'bg-zinc-200 text-zinc-700' : 'bg-emerald-50 text-emerald-700'"
                                        >
                                            {{ batch.kode }} &bull; {{ batch.is_archived ? 'Arsip' : 'Aktif' }}
                                        </span>
                                        <h3 class="mt-1 text-base font-extrabold text-[#141413]">{{ batch.title }}</h3>
                                    </div>
                                    <a
                                        :href="`/batch/${String(batch.kode || '').toLowerCase()}`"
                                        class="text-xs font-bold text-[#141413] underline"
                                    >
                                        Lihat Paspor &rarr;
                                    </a>
                                </div>

                                <p class="mt-1 text-xs text-[#6B6A65]">
                                    {{ batch.price_label }} &bull; {{ batch.stock_badge }} &bull; {{ batch.tanggal_roasting }}
                                </p>

                                <form @submit.prevent="updateBatch(batch, $event)" class="mt-4 pt-4 border-t border-[#F1F0EC] grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    <input
                                        type="text"
                                        v-model="batch.title"
                                        required
                                        class="px-3 py-2 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413]"
                                        aria-label="Judul batch"
                                    >
                                    <input
                                        type="number"
                                        v-model.number="batch.price"
                                        min="0"
                                        required
                                        class="px-3 py-2 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413]"
                                        aria-label="Harga batch"
                                    >
                                    <select
                                        v-model="batch.status_type"
                                        class="px-3 py-2 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413]"
                                        aria-label="Status batch"
                                    >
                                        <option value="available">Tersedia</option>
                                        <option value="limited">Terbatas</option>
                                        <option value="fermenting">Fermentasi</option>
                                        <option value="archived">Arsip (Habis)</option>
                                    </select>
                                    <input
                                        type="number"
                                        v-model.number="batch.stock_remaining"
                                        min="0"
                                        required
                                        class="px-3 py-2 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413]"
                                        aria-label="Stok tersisa"
                                    >
                                    <input
                                        type="number"
                                        v-model.number="batch.stock_total"
                                        min="1"
                                        required
                                        class="px-3 py-2 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413]"
                                        aria-label="Total stok"
                                    >
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="text-[11px] text-[#6B6A65] file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-[#EDE7DC] file:text-[#141413] cursor-pointer"
                                    >
                                    <div class="sm:col-span-3 flex items-center justify-end gap-2">
                                        <button
                                            type="submit"
                                            class="px-3.5 py-2 rounded-xl bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition cursor-pointer"
                                        >
                                            Simpan Perubahan
                                        </button>
                                    </div>
                                </form>

                                <div class="mt-2 flex justify-end">
                                    <button
                                        type="button"
                                        @click="destroyBatch(batch)"
                                        class="px-3 py-1.5 rounded-xl border border-red-200 bg-red-50 text-red-700 text-[11px] font-bold hover:bg-red-100 transition cursor-pointer"
                                    >
                                        Hapus Batch
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>

                    <div v-if="!loading && batches.length === 0" class="bg-white rounded-3xl p-8 border border-dashed border-[#DED8CE] text-center text-xs text-[#6B6A65]">
                        Belum ada batch di database.
                    </div>
                </section>
            </div>
        </main>

        <footer class="border-t border-[#EDE7DC] py-6 text-center text-xs text-[#6B6A65]">
            &copy; {{ year }} Kopi Anom &bull; Admin Panel Kelola Batch
        </footer>
    </div>
</template>
