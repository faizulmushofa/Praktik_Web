<script setup>
import { ref, computed, onMounted } from 'vue';
import { BatchesApi } from '../api';
import { useAuth } from '../composables/useAuth';
import { useSeo } from '../composables/useSeo';

const { state: authState, hydrate: hydrateAuth } = useAuth();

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
const saving = ref(false);
const editingKode = ref(null);
const formSectionEl = ref(null);

const SCORE_KEYS = ['Aroma', 'Acidity', 'Sweetness', 'Body', 'Clean Finish'];

function makeDefaultTimeline() {
    return [
        {
            step: '01',
            title: '01. Panen 100% Petik Merah',
            date: 'Panen Petik Merah',
            desc: 'Dipetik selektif hanya ceri merah matang sempurna oleh mitra petani Kopi Anom.',
            stats_text: 'Kemanisan Ceri: 22° Brix, Sortir Rambang: 98.5% Lolos, PIC: Mitra Kebun Malang',
            image: '/images/petikmerah.jpeg',
            file: null,
        },
        {
            step: '02',
            title: '02. Penjemuran Para-Para Bersih',
            date: 'Penjemuran 14–18 Hari',
            desc: 'Dijemur di atas rak para-para bersih beratap UV untuk menjaga kadar air stabil.',
            stats_text: 'Durasi Jemur: 16 Hari, Suhu Rata-rata: 30°C, Kadar Air Akhir: 11.5%',
            image: '/images/sangrai.jpeg',
            file: null,
        },
        {
            step: '03',
            title: '03. Sangrai Micro-Batch & Uji Rasa',
            date: 'Sangrai Segar',
            desc: 'Disangrai dalam micro-batch terkontrol untuk menjaga manis alami dan kebersihan rasa.',
            stats_text: 'Profil: Medium Roast, Uji Rasa: Lolos QC, Roastery: Kopi Anom Malang',
            image: '/images/sangrai.jpeg',
            file: null,
        },
        {
            step: '04',
            title: '04. Pengemasan Kedap & Distribusi',
            date: 'Resting 24 Jam & Kemas',
            desc: 'Dikemas kedap udara dengan one-way valve dan segel QR identitas batch resmi.',
            stats_text: 'Degassing: 24 Jam, Proteksi: One-Way Valve, PIC: Tim Hub Malang',
            image: '/images/arabica.jpeg',
            file: null,
        },
    ];
}

function makeDefaultForm() {
    return {
        kode: '',
        status_type: 'available',
        title: '',
        short_title: '',
        subtitle: 'Kopi satu desa dari lereng Malang. Lima tahap kendali mutu, satu perjalanan yang bisa kamu telusuri.',
        price: 85000,
        stock_remaining: 20,
        stock_total: 30,
        preorder_notice: '',
        lokasi: 'Desa Wajak, Kab. Malang',
        varietas: 'Typica / Lini S',
        asal_kebun: '1.100–1.250 mdpl',
        kadar_air: '11,5% Optimal',
        tanggal_roasting: '',
        puncak_rasa: '60 Hari dari Tanggal Sangrai',
        takaran_tubruk: '1,5 Sdm + 200ml Air 92°C',
        takaran_barista: 'Rasio 1:15 (15g : 225ml)',
        flavor_title: '',
        flavor_notes_text: 'Brown Sugar, Sweet Citrus, Dark Cocoa',
        roaster_verifier: 'Head Roaster Kopi Anom',
        roaster_note: 'Disangrai segar dalam micro-batch untuk menonjolkan karakter alami kopi lereng Malang.',
        scores: {
            Aroma: 4.5,
            Acidity: 4.0,
            Sweetness: 4.4,
            Body: 4.2,
            'Clean Finish': 4.5,
        },
        timeline: makeDefaultTimeline(),
        thumbnail_file: null,
    };
}

const form = ref(makeDefaultForm());
const isEditMode = computed(() => Boolean(editingKode.value));

async function loadBatches() {
    loading.value = true;
    try {
        const res = await BatchesApi.list({ include_archived: 1 });
        batches.value = Array.isArray(res) ? res : res?.data ?? [];
    } catch {
        batches.value = [];
    } finally {
        loading.value = false;
    }
}

function resetForm() {
    editingKode.value = null;
    form.value = makeDefaultForm();
    const thumbEl = document.getElementById('batch-thumbnail');
    if (thumbEl) thumbEl.value = '';
    document.querySelectorAll('[data-stage-file]').forEach((el) => {
        el.value = '';
    });
}

function startFullEdit(batch) {
    validationErrors.value = [];
    statusMessage.value = '';
    editingKode.value = batch.kode;

    const defaultScores = {
        Aroma: 4.5,
        Acidity: 4.0,
        Sweetness: 4.4,
        Body: 4.2,
        'Clean Finish': 4.5,
    };
    const mergedScores = { ...defaultScores, ...(batch.scores || {}) };
    SCORE_KEYS.forEach((k) => {
        mergedScores[k] = Number(mergedScores[k] ?? defaultScores[k]);
    });

    const fallbackTl = makeDefaultTimeline();
    const batchTl = Array.isArray(batch.timeline) && batch.timeline.length ? batch.timeline : fallbackTl;
    const mappedTl = [0, 1, 2, 3].map((idx) => {
        const src = batchTl[idx] || fallbackTl[idx];
        return {
            step: src.step || String(idx + 1).padStart(2, '0'),
            title: src.title || fallbackTl[idx].title,
            date: src.date || fallbackTl[idx].date,
            desc: src.desc || '',
            stats_text: Array.isArray(src.stats) ? src.stats.join(', ') : String(src.stats || src.stats_text || ''),
            image: src.image || fallbackTl[idx].image,
            file: null,
        };
    });

    form.value = {
        kode: batch.kode,
        status_type: batch.status_type || 'available',
        title: batch.title || '',
        short_title: batch.short_title || '',
        subtitle: batch.subtitle || '',
        price: Number(batch.price ?? 85000),
        stock_remaining: Number(batch.stock_remaining ?? 0),
        stock_total: Number(batch.stock_total ?? 30),
        preorder_notice: batch.preorder_notice || '',
        lokasi: batch.lokasi || '',
        varietas: batch.varietas || '',
        asal_kebun: batch.asal_kebun || '',
        kadar_air: batch.kadar_air || '',
        tanggal_roasting: batch.tanggal_roasting || '',
        puncak_rasa: batch.puncak_rasa || '',
        takaran_tubruk: batch.takaran_tubruk || '',
        takaran_barista: batch.takaran_barista || '',
        flavor_title: batch.flavor_title || '',
        flavor_notes_text: Array.isArray(batch.flavor_notes) ? batch.flavor_notes.join(', ') : '',
        roaster_verifier: batch.roaster_verifier || 'Head Roaster Kopi Anom',
        roaster_note: batch.roaster_note || '',
        scores: mergedScores,
        timeline: mappedTl,
        thumbnail_file: null,
    };

    formSectionEl.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function onNewFileChange(e) {
    form.value.thumbnail_file = e.target.files?.[0] ?? null;
}

function onStageFileChange(idx, e) {
    if (form.value.timeline[idx]) {
        form.value.timeline[idx].file = e.target.files?.[0] ?? null;
    }
}

async function submitBatchForm() {
    validationErrors.value = [];
    statusMessage.value = '';
    saving.value = true;

    try {
        const fd = new FormData();
        if (isEditMode.value) {
            fd.append('_method', 'PUT');
        } else {
            fd.append('kode', form.value.kode);
        }

        fd.append('status_type', form.value.status_type);
        fd.append('title', form.value.title);
        if (form.value.short_title) fd.append('short_title', form.value.short_title);
        if (form.value.subtitle) fd.append('subtitle', form.value.subtitle);
        fd.append('price', String(form.value.price));
        fd.append('stock_remaining', String(form.value.stock_remaining));
        fd.append('stock_total', String(form.value.stock_total));
        if (form.value.preorder_notice) fd.append('preorder_notice', form.value.preorder_notice);

        if (form.value.lokasi) fd.append('lokasi', form.value.lokasi);
        if (form.value.varietas) fd.append('varietas', form.value.varietas);
        if (form.value.asal_kebun) fd.append('asal_kebun', form.value.asal_kebun);
        if (form.value.kadar_air) fd.append('kadar_air', form.value.kadar_air);
        if (form.value.tanggal_roasting) fd.append('tanggal_roasting', form.value.tanggal_roasting);
        if (form.value.puncak_rasa) fd.append('puncak_rasa', form.value.puncak_rasa);
        if (form.value.takaran_tubruk) fd.append('takaran_tubruk', form.value.takaran_tubruk);
        if (form.value.takaran_barista) fd.append('takaran_barista', form.value.takaran_barista);

        if (form.value.flavor_title) fd.append('flavor_title', form.value.flavor_title);
        fd.append('flavor_notes', form.value.flavor_notes_text || '');
        if (form.value.roaster_verifier) fd.append('roaster_verifier', form.value.roaster_verifier);
        if (form.value.roaster_note) fd.append('roaster_note', form.value.roaster_note);
        fd.append('scores', JSON.stringify(form.value.scores));

        const cleanTimeline = form.value.timeline.map((st, idx) => ({
            step: st.step || String(idx + 1).padStart(2, '0'),
            title: st.title,
            date: st.date,
            desc: st.desc,
            stats: st.stats_text
                ? st.stats_text.split(',').map((s) => s.trim()).filter(Boolean)
                : [],
            image: st.image || '/images/sangrai.jpeg',
            image_alt: st.title,
        }));
        fd.append('timeline', JSON.stringify(cleanTimeline));

        form.value.timeline.forEach((st, idx) => {
            if (st.file) {
                fd.append(`timeline_images[${idx}]`, st.file);
            }
        });

        if (form.value.thumbnail_file) {
            fd.append('thumbnail_file', form.value.thumbnail_file);
        }

        if (isEditMode.value) {
            const targetKode = editingKode.value;
            await BatchesApi.update(targetKode, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            statusMessage.value = `Paspor Batch "${targetKode}" berhasil diperbarui lengkap!`;
        } else {
            const res = await BatchesApi.create(fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            statusMessage.value = res?.message || `Batch "${form.value.kode}" beserta paspor lengkap berhasil ditambahkan!`;
        }

        resetForm();
        await loadBatches();
    } catch (e) {
        const data = e?.response?.data;
        if (data?.errors) {
            validationErrors.value = Object.values(data.errors).flat();
        } else {
            validationErrors.value = [data?.message || 'Gagal menyimpan paspor batch.'];
        }
    } finally {
        saving.value = false;
    }
}

async function quickUpdateBatch(batch, event) {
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
        if (editingKode.value === batch.kode) resetForm();
        statusMessage.value = `Batch "${batch.kode}" berhasil dihapus.`;
        await loadBatches();
    } catch (e) {
        validationErrors.value = [e?.response?.data?.message || 'Gagal menghapus batch.'];
    }
}

function qrPrintHref(batch) {
    const token = authState.token ? `?jwt_token=${encodeURIComponent(authState.token)}` : '';
    return `/admin/batches/${encodeURIComponent(batch.id || batch.kode)}/qr/print${token}`;
}

async function generateQrStickers(batch) {
    const defaultQty = Number(batch.stock_total || batch.stock_remaining || 20);
    const input = prompt(`Masukkan jumlah stiker QR unik yang ingin dibuat untuk ${batch.kode}:`, String(defaultQty));
    if (input === null) return;
    const qty = Number(input);
    if (!Number.isInteger(qty) || qty < 1 || qty > 500) {
        validationErrors.value = ['Jumlah stiker QR harus berupa angka bulat antara 1 sampai 500.'];
        return;
    }

    validationErrors.value = [];
    statusMessage.value = '';
    try {
        const res = await BatchesApi.generateQr(batch.id || batch.kode, qty);
        statusMessage.value = res?.message || `Berhasil membuat ${qty} stiker QR unik untuk ${batch.kode}.`;
        await loadBatches();
        window.open(qrPrintHref(batch), '_blank', 'noopener');
    } catch (e) {
        const data = e?.response?.data;
        validationErrors.value = data?.errors
            ? Object.values(data.errors).flat()
            : [data?.message || 'Gagal membuat stiker QR unik.'];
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
                    ADMIN PANEL &bull; PASPOR TRANSPARANSI LENGKAP
                </span>
                <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#141413]">
                    Kelola Batch &amp; Detail Paspor Kopi
                </h1>
                <p class="mt-1.5 text-xs sm:text-sm text-[#6B6A65]">
                    Isi identitas batch, ketinggian MDPL, kadar air, flavor notes, catatan roaster, skor cupping, dan 4 tahap timeline paspor QR untuk halaman <code class="px-1.5 py-0.5 rounded bg-[#EDE7DC]/70 text-[#141413] font-mono">/batch</code>.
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
                <!-- ================= FORM TAMBAH / EDIT PASPOR LENGKAP ================= -->
                <section
                    ref="formSectionEl"
                    class="lg:col-span-6 bg-white rounded-3xl p-6 sm:p-8 border border-[#E5DFD5] shadow-[0_12px_40px_rgba(20,20,19,0.05)]"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-[#141413]">
                                {{ isEditMode ? `Edit Paspor Lengkap: ${editingKode}` : 'Tambah Batch & Paspor Baru' }}
                            </h2>
                            <p class="mt-1 text-xs text-[#6B6A65]">
                                {{ isEditMode ? 'Perbarui seluruh metrik kebun, cupping, dan 4 tahap timeline paspor ini.' : 'Setiap batch baru otomatis memiliki halaman paspor QR lengkap.' }}
                            </p>
                        </div>
                        <button
                            v-if="isEditMode"
                            type="button"
                            @click="resetForm"
                            class="px-3 py-1.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs font-bold text-[#141413] hover:bg-[#EDE7DC] transition cursor-pointer shrink-0"
                        >
                            Batal Edit
                        </button>
                    </div>

                    <form @submit.prevent="submitBatchForm" class="mt-6 space-y-6">
                        <!-- 1. IDENTITAS & STOK -->
                        <div class="space-y-3.5">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#6B6A65] border-b border-[#F1F0EC] pb-1.5">
                                1. Identitas &amp; Stok Kemasan
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="kode" class="block text-xs font-bold text-[#141413] mb-1">Kode Batch (QR) *</label>
                                    <input
                                        id="kode"
                                        v-model="form.kode"
                                        type="text"
                                        required
                                        :disabled="isEditMode"
                                        placeholder="Contoh: ANOM-01-GAY"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs font-mono uppercase text-[#141413] focus:outline-none focus:border-[#141413] disabled:opacity-60"
                                    >
                                </div>
                                <div>
                                    <label for="status_type" class="block text-xs font-bold text-[#141413] mb-1">Status Batch *</label>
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
                                <label for="title" class="block text-xs font-bold text-[#141413] mb-1">Judul Paspor Batch *</label>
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
                                    <label for="short_title" class="block text-xs font-bold text-[#141413] mb-1">Nama Singkat Tab</label>
                                    <input
                                        id="short_title"
                                        v-model="form.short_title"
                                        type="text"
                                        placeholder="Contoh: Gayo #1"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                                <div>
                                    <label for="price" class="block text-xs font-bold text-[#141413] mb-1">Harga / 200g (Rp) *</label>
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

                            <div>
                                <label for="subtitle" class="block text-xs font-bold text-[#141413] mb-1">Subjudul / Ringkasan Paspor</label>
                                <textarea
                                    id="subtitle"
                                    v-model="form.subtitle"
                                    rows="2"
                                    class="w-full px-3.5 py-2 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                ></textarea>
                            </div>

                            <div class="grid grid-cols-2 gap-3.5">
                                <div>
                                    <label for="stock_remaining" class="block text-xs font-bold text-[#141413] mb-1">Stok Tersisa *</label>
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
                                    <label for="stock_total" class="block text-xs font-bold text-[#141413] mb-1">Total Stok *</label>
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

                            <div v-if="form.status_type === 'fermenting'">
                                <label for="preorder_notice" class="block text-xs font-bold text-[#141413] mb-1">Info Jadwal Pre-Order</label>
                                <input
                                    id="preorder_notice"
                                    v-model="form.preorder_notice"
                                    type="text"
                                    placeholder="Contoh: Jadwal Kirim Pre-Order: 12 Jan 2027"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>

                            <div>
                                <label for="batch-thumbnail" class="block text-xs font-bold text-[#141413] mb-1">
                                    Foto Thumbnail Utama {{ isEditMode ? '(Kosongkan jika tidak diganti)' : '(Opsional, ≤ 2 MB)' }}
                                </label>
                                <input
                                    id="batch-thumbnail"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="onNewFileChange"
                                    class="w-full text-xs text-[#6B6A65] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#141413] file:text-white hover:file:bg-[#2B2B29] cursor-pointer"
                                >
                            </div>
                        </div>

                        <!-- 2. ASAL KEBUN, MDPL & PARAMETER TEKNIS -->
                        <div class="space-y-3.5">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#6B6A65] border-b border-[#F1F0EC] pb-1.5">
                                2. Kebun, MDPL, Kadar Air &amp; Takaran Seduh
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="lokasi" class="block text-xs font-bold text-[#141413] mb-1">Lokasi Kebun</label>
                                    <input
                                        id="lokasi"
                                        v-model="form.lokasi"
                                        type="text"
                                        placeholder="Desa Wajak, Kab. Malang"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                                <div>
                                    <label for="varietas" class="block text-xs font-bold text-[#141413] mb-1">Varietas Kopi</label>
                                    <input
                                        id="varietas"
                                        v-model="form.varietas"
                                        type="text"
                                        placeholder="Typica / Lini S"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="asal_kebun" class="block text-xs font-bold text-[#141413] mb-1">Ketinggian Kebun (MDPL)</label>
                                    <input
                                        id="asal_kebun"
                                        v-model="form.asal_kebun"
                                        type="text"
                                        placeholder="Contoh: 1.100–1.250 mdpl"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                                <div>
                                    <label for="kadar_air" class="block text-xs font-bold text-[#141413] mb-1">Kadar Air Biji</label>
                                    <input
                                        id="kadar_air"
                                        v-model="form.kadar_air"
                                        type="text"
                                        placeholder="Contoh: 11,5% Optimal"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="tanggal_roasting" class="block text-xs font-bold text-[#141413] mb-1">Tanggal Sangrai</label>
                                    <input
                                        id="tanggal_roasting"
                                        v-model="form.tanggal_roasting"
                                        type="text"
                                        placeholder="Contoh: 24 Des 2026"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                                <div>
                                    <label for="puncak_rasa" class="block text-xs font-bold text-[#141413] mb-1">Masa Puncak Rasa</label>
                                    <input
                                        id="puncak_rasa"
                                        v-model="form.puncak_rasa"
                                        type="text"
                                        placeholder="Contoh: s/d 24 Feb 2027"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="takaran_tubruk" class="block text-xs font-bold text-[#141413] mb-1">Saran Takaran Tubruk</label>
                                    <input
                                        id="takaran_tubruk"
                                        v-model="form.takaran_tubruk"
                                        type="text"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                                <div>
                                    <label for="takaran_barista" class="block text-xs font-bold text-[#141413] mb-1">Saran Takaran V60 / Barista</label>
                                    <input
                                        id="takaran_barista"
                                        v-model="form.takaran_barista"
                                        type="text"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- 3. FLAVOR NOTES, CATATAN ROASTER & SKOR RASA -->
                        <div class="space-y-3.5">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#6B6A65] border-b border-[#F1F0EC] pb-1.5">
                                3. Flavor Notes, Catatan Roaster &amp; Skor Cupping (0–5)
                            </p>

                            <div>
                                <label for="flavor_notes" class="block text-xs font-bold text-[#141413] mb-1">Flavor Notes (pisahkan dengan koma)</label>
                                <input
                                    id="flavor_notes"
                                    v-model="form.flavor_notes_text"
                                    type="text"
                                    placeholder="Brown Sugar, Sweet Citrus, Dark Cocoa"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                >
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="flavor_title" class="block text-xs font-bold text-[#141413] mb-1">Judul Bagian Karakter Rasa</label>
                                    <input
                                        id="flavor_title"
                                        v-model="form.flavor_title"
                                        type="text"
                                        placeholder="Contoh: Karakter Seduh Batch #1"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                                <div>
                                    <label for="roaster_verifier" class="block text-xs font-bold text-[#141413] mb-1">Diverifikasi Oleh</label>
                                    <input
                                        id="roaster_verifier"
                                        v-model="form.roaster_verifier"
                                        type="text"
                                        placeholder="Head Roaster Kopi Anom"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="roaster_note" class="block text-xs font-bold text-[#141413] mb-1">Catatan Cupping Roaster</label>
                                <textarea
                                    id="roaster_note"
                                    v-model="form.roaster_note"
                                    rows="3"
                                    placeholder="Deskripsi aroma, body, keasaman, dan aftertaste hasil uji seduh..."
                                    class="w-full px-3.5 py-2 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs text-[#141413] focus:outline-none focus:border-[#141413]"
                                ></textarea>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-[#141413] mb-2">Skor Rasa (0.0 – 5.0)</span>
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                    <div v-for="scoreKey in SCORE_KEYS" :key="scoreKey" class="p-2.5 rounded-xl bg-[#FAF9F6] border border-[#DED8CE]">
                                        <label :for="`score-${scoreKey}`" class="block text-[10px] font-bold text-[#5E5E5A] truncate">
                                            {{ scoreKey }}
                                        </label>
                                        <input
                                            :id="`score-${scoreKey}`"
                                            v-model.number="form.scores[scoreKey]"
                                            type="number"
                                            min="0"
                                            max="5"
                                            step="0.1"
                                            required
                                            class="mt-1 w-full bg-white px-2 py-1 rounded-lg border border-[#DED8CE] text-xs font-extrabold text-[#141413] tabular-nums focus:outline-none focus:border-[#141413]"
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. TIMELINE 4 TAHAP -->
                        <div class="space-y-3">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#6B6A65] border-b border-[#F1F0EC] pb-1.5">
                                4. Timeline 4 Tahap Paspor (Panen &rarr; Jemur &rarr; Sangrai &rarr; Kemas)
                            </p>

                            <details
                                v-for="(stage, idx) in form.timeline"
                                :key="stage.step || idx"
                                :open="idx === 0"
                                class="rounded-2xl border border-[#E5DFD5] bg-[#FAF9F6] p-3.5 group"
                            >
                                <summary class="cursor-pointer list-none flex items-center justify-between text-xs font-extrabold text-[#141413]">
                                    <span>Tahap {{ stage.step }} — {{ stage.title || `Tahap ${idx + 1}` }}</span>
                                    <span class="text-[10px] font-semibold text-[#6B6A65] group-open:rotate-180 transition-transform">&#9660;</span>
                                </summary>

                                <div class="mt-3 pt-3 border-t border-[#ECE7DF] space-y-2.5">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-bold text-[#141413] mb-1">Judul Tahap</label>
                                            <input
                                                v-model="stage.title"
                                                type="text"
                                                required
                                                class="w-full px-3 py-2 rounded-xl border border-[#DED8CE] bg-white text-xs text-[#141413]"
                                            >
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-[#141413] mb-1">Tanggal / Durasi</label>
                                            <input
                                                v-model="stage.date"
                                                type="text"
                                                required
                                                placeholder="Contoh: 10 Okt 2026 • 09:30 WIB"
                                                class="w-full px-3 py-2 rounded-xl border border-[#DED8CE] bg-white text-xs text-[#141413]"
                                            >
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold text-[#141413] mb-1">Deskripsi Tahap</label>
                                        <textarea
                                            v-model="stage.desc"
                                            rows="2"
                                            required
                                            class="w-full px-3 py-2 rounded-xl border border-[#DED8CE] bg-white text-xs text-[#141413]"
                                        ></textarea>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold text-[#141413] mb-1">Badge Statistik / Bukti (pisahkan dengan koma)</label>
                                        <input
                                            v-model="stage.stats_text"
                                            type="text"
                                            placeholder="Kemanisan Ceri: 22° Brix, Sortir: 98.5% Lolos, PIC: Pak Suryono"
                                            class="w-full px-3 py-2 rounded-xl border border-[#DED8CE] bg-white text-xs text-[#141413]"
                                        >
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-end">
                                        <div>
                                            <label class="block text-[11px] font-bold text-[#141413] mb-1">Path / URL Foto Tahap</label>
                                            <input
                                                v-model="stage.image"
                                                type="text"
                                                class="w-full px-3 py-2 rounded-xl border border-[#DED8CE] bg-white text-xs font-mono text-[#141413]"
                                            >
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-[#141413] mb-1">Atau Upload Foto Baru</label>
                                            <input
                                                type="file"
                                                data-stage-file
                                                accept="image/jpeg,image/png,image/webp"
                                                @change="onStageFileChange(idx, $event)"
                                                class="w-full text-[11px] text-[#6B6A65] file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-[#141413] file:text-white cursor-pointer"
                                            >
                                        </div>
                                    </div>
                                </div>
                            </details>
                        </div>

                        <div class="flex items-center gap-2.5 pt-2">
                            <button
                                type="submit"
                                :disabled="saving"
                                class="flex-1 py-3 px-4 rounded-xl bg-[#141413] text-white text-xs sm:text-sm font-bold hover:bg-[#2B2B29] transition cursor-pointer disabled:opacity-50"
                            >
                                {{ saving ? 'Menyimpan...' : isEditMode ? `Simpan Perubahan Paspor (${editingKode})` : 'Simpan Batch & Paspor Lengkap' }}
                            </button>
                            <button
                                v-if="isEditMode"
                                type="button"
                                @click="resetForm"
                                class="py-3 px-4 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-xs font-bold text-[#141413] hover:bg-[#EDE7DC] transition cursor-pointer"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                </section>

                <!-- ================= DAFTAR BATCH ================= -->
                <section class="lg:col-span-6 space-y-4">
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
                        class="bg-white rounded-3xl p-5 border shadow-[0_6px_24px_rgba(20,20,19,0.03)] transition"
                        :class="editingKode === batch.kode ? 'border-[#141413] ring-2 ring-[#141413]/15' : 'border-[#E5DFD5]'"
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
                                    {{ batch.price_label }} &bull; {{ batch.stock_badge }} &bull; {{ batch.asal_kebun }} &bull; Air {{ batch.kadar_air }}
                                </p>

                                <div class="mt-3 p-2.5 rounded-2xl bg-[#FAF9F6] border border-[#EDE7DC] flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-[#4E4A43]">
                                        Stiker QR Anti-Palsu: <strong class="text-[#141413]">{{ batch.product_codes_count ?? 0 }}</strong> kode
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="generateQrStickers(batch)"
                                            class="px-2.5 py-1 rounded-lg bg-[#141413] text-white text-[11px] font-bold hover:bg-[#2B2B29] transition cursor-pointer"
                                        >
                                            + Generate QR
                                        </button>
                                        <a
                                            :href="qrPrintHref(batch)"
                                            target="_blank"
                                            rel="noopener"
                                            class="px-2.5 py-1 rounded-lg border border-[#DED8CE] bg-white text-[#141413] text-[11px] font-bold hover:bg-[#EDE7DC] transition"
                                        >
                                            Cetak Stiker &nearr;
                                        </a>
                                    </div>
                                </div>

                                <form @submit.prevent="quickUpdateBatch(batch, $event)" class="mt-4 pt-4 border-t border-[#F1F0EC] grid grid-cols-1 sm:grid-cols-3 gap-2.5">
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
                                    <div class="sm:col-span-3 flex flex-wrap items-center justify-between gap-2 pt-1">
                                        <button
                                            type="button"
                                            @click="startFullEdit(batch)"
                                            class="px-3 py-1.5 rounded-xl border border-[#DED8CE] bg-[#FAF9F6] text-[#141413] text-[11px] font-bold hover:bg-[#EDE7DC] transition cursor-pointer"
                                        >
                                            Edit Paspor Lengkap
                                        </button>
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                @click="destroyBatch(batch)"
                                                class="px-3 py-1.5 rounded-xl border border-red-200 bg-red-50 text-red-700 text-[11px] font-bold hover:bg-red-100 transition cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                            <button
                                                type="submit"
                                                class="px-3.5 py-1.5 rounded-xl bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition cursor-pointer"
                                            >
                                                Simpan Cepat
                                            </button>
                                        </div>
                                    </div>
                                </form>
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
            &copy; {{ year }} Kopi Anom &bull; Admin Panel Kelola Batch &amp; Paspor QR
        </footer>
    </div>
</template>
