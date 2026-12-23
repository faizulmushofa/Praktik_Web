<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Integration &amp; CORS Client — Kopi Anom (Week 13)</title>
    <meta name="description" content="Klien pengujian internal REST API Kopi Anom berbasis Fetch API, JWT Bearer, FormData, dan CORS.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        body {
            background-color: #FAF9F6;
            color: #141413;
            font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between bg-[#FAF9F6] text-[#141413]">
    <header class="w-full border-b border-[#EDE7DC]/80 bg-[#F2F2F0]/90 backdrop-blur-md sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('beranda') }}" class="inline-flex items-center gap-2.5 shrink-0">
                <span class="text-sm font-extrabold tracking-tight uppercase text-[#111111]">KOPI ANOM &bull; CORS &amp; API CLIENT</span>
            </a>

            <div class="flex items-center gap-4">
                <a href="{{ route('panel.products.index') }}" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                    Upload Blade (W12)
                </a>
                <a href="{{ route('swagger') }}" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                    Swagger
                </a>
                <a
                    href="{{ route('beranda') }}#katalog"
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
                    Seluruh operasi Login JWT, <code class="font-mono">GET</code>, <code class="font-mono">POST (FormData)</code>, <code class="font-mono">PUT</code>, dan <code class="font-mono">DELETE</code> dijalankan murni lewat JavaScript <code class="font-mono">fetch()</code> tanpa reload halaman.
                </p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-[#E5DFD5] flex flex-col gap-2 min-w-[320px]">
                <div class="flex items-center justify-between gap-3 text-xs">
                    <span class="font-bold text-[#141413]">Origin Inspector (CORS)</span>
                    <span id="origin-mode-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200">
                        SAME-ORIGIN
                    </span>
                </div>
                <div class="text-[11px] text-[#6B6A65]">
                    Frontend Origin: <code id="frontend-origin-label" class="font-mono font-semibold text-[#141413]"></code>
                </div>
                <div class="flex items-center gap-2">
                    <input
                        type="url"
                        id="api-base-url"
                        aria-label="Target API Base URL"
                        class="flex-1 px-3 py-1.5 rounded-lg border border-[#D8D5CE] bg-[#FAF9F6] text-xs font-mono focus:outline-none focus:bg-white focus:border-[#141413]"
                    >
                    <button
                        type="button"
                        id="btn-preset-8000"
                        class="px-2.5 py-1.5 rounded-lg border border-[#D8D5CE] bg-[#FAF9F6] hover:bg-white text-[11px] font-bold cursor-pointer"
                        title="Arahkan ke http://localhost:8000 untuk menguji Cross-Origin (mis. dari localhost:3000 atau 127.0.0.1:8000)"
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
                        <h2 class="text-base font-extrabold text-[#141413]">1. Autentikasi JWT (<code class="font-mono text-xs">POST /api/login</code>)</h2>
                        <span id="jwt-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-50 text-amber-800 border border-amber-200">
                            BELUM LOGIN
                        </span>
                    </div>

                    <form id="api-login-form" class="mt-4 flex flex-col gap-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="jwt-email" class="block text-[11px] font-bold text-[#141413] mb-1">Email</label>
                                <input
                                    type="email"
                                    id="jwt-email"
                                    value="admin@kopianom.id"
                                    required
                                    class="w-full px-3 py-2 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs focus:outline-none focus:bg-white focus:border-[#141413]"
                                >
                            </div>
                            <div>
                                <label for="jwt-password" class="block text-[11px] font-bold text-[#141413] mb-1">Password</label>
                                <input
                                    type="password"
                                    id="jwt-password"
                                    value="password"
                                    required
                                    class="w-full px-3 py-2 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs focus:outline-none focus:bg-white focus:border-[#141413]"
                                >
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
                                id="btn-clear-token"
                                class="py-2.5 px-3.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] hover:bg-white text-xs font-bold text-[#141413] transition cursor-pointer"
                            >
                                Hapus Token
                            </button>
                        </div>
                    </form>

                    <p id="jwt-token-preview" class="mt-3 text-[11px] font-mono text-[#5E5E5A] break-all">
                        Token: (kosong)
                    </p>
                </section>

                <!-- 2. Create / Update Product Form (FormData + Fetch) -->
                <section class="bg-white rounded-3xl p-6 border border-[#E5DFD5] shadow-[0_8px_28px_rgba(20,20,19,0.04)]">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="form-mode-title" class="text-base font-extrabold text-[#141413]">
                            2. Tambah Produk (<code class="font-mono text-xs">POST /api/products</code>)
                        </h2>
                        <button
                            type="button"
                            id="btn-cancel-edit"
                            class="hidden px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-bold cursor-pointer"
                        >
                            Batal Edit
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-[#6B6A65]">
                        Mengirim data &amp; gambar menggunakan <code class="font-mono">FormData</code> + header <code class="font-mono">Authorization: Bearer</code>.
                    </p>

                    <form id="api-product-form" class="mt-4 flex flex-col gap-3.5">
                        <input type="hidden" id="prod-id" value="">

                        <div>
                            <label for="prod-name" class="block text-xs font-bold text-[#141413] mb-1">Nama Produk Kopi *</label>
                            <input
                                type="text"
                                id="prod-name"
                                required
                                placeholder="Contoh: Arabica Kawi Honey"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                            >
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="prod-price" class="block text-xs font-bold text-[#141413] mb-1">Harga (Rp) *</label>
                                <input
                                    type="number"
                                    id="prod-price"
                                    min="0"
                                    value="88000"
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                >
                            </div>
                            <div>
                                <label for="prod-category" class="block text-xs font-bold text-[#141413] mb-1">Kategori</label>
                                <input
                                    type="text"
                                    id="prod-category"
                                    value="100% MURNI"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="prod-detail" class="block text-xs font-bold text-[#141413] mb-1">Catatan Rasa (pisahkan koma)</label>
                            <input
                                type="text"
                                id="prod-detail"
                                value="Honey Sweet, Floral"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                            >
                        </div>

                        <div>
                            <label for="prod-description" class="block text-xs font-bold text-[#141413] mb-1">Deskripsi</label>
                            <textarea
                                id="prod-description"
                                rows="2"
                                placeholder="Deskripsi singkat karakter seduhan..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                            ></textarea>
                        </div>

                        <div>
                            <label for="prod-image" class="block text-xs font-bold text-[#141413] mb-1">Foto Produk (Opsional saat Edit, &le; 2 MB)</label>
                            <input
                                type="file"
                                id="prod-image"
                                accept="image/jpeg,image/png,image/webp"
                                class="w-full px-3 py-2 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#141413] file:text-white file:font-semibold"
                            >
                        </div>

                        <button
                            type="submit"
                            id="btn-submit-product"
                            class="w-full py-3 px-5 rounded-xl bg-[#141413] text-white text-xs sm:text-sm font-bold hover:bg-[#2B2B29] transition cursor-pointer"
                        >
                            Kirim ke API (POST)
                        </button>
                    </form>
                </section>
            </div>

            <!-- 3. Dynamic Product List & Live API Console -->
            <div class="lg:col-span-7 flex flex-col gap-6">
                <section class="bg-[#141413] text-[#FAF9F6] rounded-3xl p-5 border border-[#2B2B29]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-[#D5CFC6]">Live HTTP / JSON Log</span>
                            <span id="log-method-url" class="text-xs font-mono text-amber-300">Siap menjalankan request...</span>
                        </div>
                        <span id="log-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/10 text-white">
                            IDLE
                        </span>
                    </div>
                    <pre id="log-json-body" class="mt-3 p-3.5 rounded-2xl bg-black/40 text-[11px] font-mono text-emerald-300 overflow-x-auto max-h-48 whitespace-pre-wrap">Klik "Login &amp; Simpan JWT" lalu muat data produk untuk melihat komunikasi JSON di sini.</pre>
                </section>

                <section class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-[#141413]">
                                3. Katalog Produk dari <code class="font-mono text-sm">GET /api/products</code>
                            </h2>
                            <p id="products-summary" class="text-xs text-[#6B6A65]">Dirender secara dinamis menggunakan JavaScript Fetch API.</p>
                        </div>

                        <button
                            type="button"
                            id="btn-refresh-products"
                            class="px-4 py-2 rounded-xl bg-white border border-[#D8D5CE] hover:border-[#141413] text-xs font-bold text-[#141413] transition cursor-pointer"
                        >
                            Muat Ulang (GET)
                        </button>
                    </div>

                    <div id="products-container" class="flex flex-col gap-3.5">
                        <div class="bg-white rounded-2xl p-8 border border-[#E5DFD5] text-center text-xs text-[#6B6A65]">
                            Memuat data dari REST API...
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <footer class="py-5 text-center text-[11px] text-[#7A756E] border-t border-[#EDE7DC]/70">
        &copy; {{ date('Y') }} Kopi Anom &bull; CORS &amp; API Integration (Sprint 11)
    </footer>

    <script>
        const TOKEN_KEY = 'kopi_anom_token';
        const USER_KEY = 'kopi_anom_user';

        const apiBaseInput = document.getElementById('api-base-url');
        const frontendOriginLabel = document.getElementById('frontend-origin-label');
        const originModeBadge = document.getElementById('origin-mode-badge');
        const jwtStatusBadge = document.getElementById('jwt-status-badge');
        const jwtTokenPreview = document.getElementById('jwt-token-preview');
        const logMethodUrl = document.getElementById('log-method-url');
        const logStatusBadge = document.getElementById('log-status-badge');
        const logJsonBody = document.getElementById('log-json-body');
        const productsContainer = document.getElementById('products-container');
        const productsSummary = document.getElementById('products-summary');

        const prodIdInput = document.getElementById('prod-id');
        const prodNameInput = document.getElementById('prod-name');
        const prodPriceInput = document.getElementById('prod-price');
        const prodCategoryInput = document.getElementById('prod-category');
        const prodDetailInput = document.getElementById('prod-detail');
        const prodDescInput = document.getElementById('prod-description');
        const prodImageInput = document.getElementById('prod-image');
        const formModeTitle = document.getElementById('form-mode-title');
        const btnSubmitProduct = document.getElementById('btn-submit-product');
        const btnCancelEdit = document.getElementById('btn-cancel-edit');

        frontendOriginLabel.textContent = window.location.origin;
        apiBaseInput.value = window.location.port === '3000'
            ? 'http://localhost:8000'
            : window.location.origin;

        function getApiBase() {
            return (apiBaseInput.value.trim() || window.location.origin).replace(/\/+$/, '');
        }

        function syncOriginBadge() {
            try {
                const targetOrigin = new URL(getApiBase()).origin;
                const isSame = targetOrigin === window.location.origin;
                originModeBadge.textContent = isSame ? 'SAME-ORIGIN' : 'CROSS-ORIGIN (CORS)';
                originModeBadge.className = isSame
                    ? 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200'
                    : 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-blue-50 text-blue-800 border border-blue-200';
            } catch {
                originModeBadge.textContent = 'INVALID URL';
            }
        }

        apiBaseInput.addEventListener('input', syncOriginBadge);
        document.getElementById('btn-preset-8000').addEventListener('click', () => {
            apiBaseInput.value = 'http://localhost:8000';
            syncOriginBadge();
            loadProducts();
        });

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            }[ch]));
        }

        function formatRupiah(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        }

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
                jwtStatusBadge.textContent = user?.email ? `AKTIF · ${user.email}` : 'TOKEN AKTIF';
                jwtStatusBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-50 text-emerald-800 border border-emerald-200';
                jwtTokenPreview.textContent = `Authorization: Bearer ${token.slice(0, 36)}...`;
            } else {
                jwtStatusBadge.textContent = 'BELUM LOGIN';
                jwtStatusBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-50 text-amber-800 border border-amber-200';
                jwtTokenPreview.textContent = 'Token: (kosong — request ke protected API akan ditolak 401)';
            }
        }

        function logApiCall(method, url, status, payload, isOk) {
            logMethodUrl.textContent = `${method} ${url}`;
            logStatusBadge.textContent = `${status}`;
            logStatusBadge.className = isOk
                ? 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30'
                : 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-red-500/20 text-red-300 border border-red-400/30';
            logJsonBody.textContent = typeof payload === 'string'
                ? payload
                : JSON.stringify(payload, null, 2);
        }

        async function apiFetch(path, options = {}) {
            const url = `${getApiBase()}${path}`;
            const method = options.method || 'GET';
            const token = localStorage.getItem(TOKEN_KEY);

            const headers = {
                'Accept': 'application/json',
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

                const data = response.status === 204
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

        function resolveProductImage(product) {
            const rawUrl = product.image_url || product.image || '';
            if (!rawUrl) {
                return 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=500&q=80';
            }
            if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://')) {
                return rawUrl;
            }
            return `${getApiBase()}/${rawUrl.replace(/^\/+/, '')}`;
        }

        let currentProducts = [];

        function renderProducts(products) {
            currentProducts = Array.isArray(products) ? products : [];
            productsSummary.textContent = `Menampilkan ${currentProducts.length} produk dari endpoint GET /api/products.`;

            if (currentProducts.length === 0) {
                productsContainer.innerHTML = `
                    <div class="bg-white rounded-2xl p-8 border border-[#E5DFD5] text-center text-xs text-[#6B6A65]">
                        Belum ada produk di database. Gunakan form di kiri untuk menambahkan produk via POST /api/products.
                    </div>
                `;
                return;
            }

            productsContainer.innerHTML = currentProducts.map((product) => `
                <article class="bg-white rounded-2xl p-5 border border-[#E5DFD5] flex flex-col sm:flex-row gap-4 justify-between">
                    <div class="flex gap-4 min-w-0">
                        <img
                            src="${escapeHtml(resolveProductImage(product))}"
                            alt="${escapeHtml(product.name)}"
                            class="w-20 h-20 rounded-xl object-cover border border-[#EDE7DC] shrink-0 bg-[#F4F3EF]"
                        >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-[#F1F0EC] text-[#5C5B57] text-[10px] font-bold uppercase">
                                    ${escapeHtml(product.category || '100% MURNI')}
                                </span>
                                <span class="text-[11px] font-mono text-[#6B6A65]">ID #${escapeHtml(product.id)}</span>
                            </div>
                            <h3 class="mt-1 text-base font-extrabold text-[#141413]">${escapeHtml(product.name)}</h3>
                            <p class="text-xs font-bold text-[#141413]">${escapeHtml(formatRupiah(product.price))} <span class="font-normal text-[#6B6A65]">/ 200g</span></p>
                            ${product.description ? `<p class="mt-1 text-xs text-[#6B6A65]">${escapeHtml(product.description)}</p>` : ''}
                            <p class="mt-1 text-[11px] font-mono text-[#5E5E5A] break-all">image: ${escapeHtml(product.image || '-')}</p>
                        </div>
                    </div>

                    <div class="flex sm:flex-col items-end justify-center gap-2 shrink-0">
                        <button
                            type="button"
                            data-edit-id="${escapeHtml(product.id)}"
                            class="px-3.5 py-1.5 rounded-lg border border-[#D8D5CE] bg-[#FAF9F6] hover:bg-white text-xs font-bold text-[#141413] cursor-pointer"
                        >
                            Edit (PUT)
                        </button>
                        <button
                            type="button"
                            data-delete-id="${escapeHtml(product.id)}"
                            class="px-3.5 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-xs font-bold text-red-700 cursor-pointer"
                        >
                            Hapus (DELETE)
                        </button>
                    </div>
                </article>
            `).join('');
        }

        async function loadProducts() {
            const result = await apiFetch('/api/products');

            if (!result.ok) {
                const msg = result.data?.message || 'Tidak dapat memuat produk (pastikan sudah Login JWT dan CORS diizinkan).';
                productsSummary.textContent = `Gagal memuat katalog (HTTP ${result.status || 'ERR'}).`;
                productsContainer.innerHTML = `
                    <div class="bg-red-50 rounded-2xl p-6 border border-red-200 text-xs text-red-800 font-semibold">
                        ${escapeHtml(msg)} — Klik tombol "Login &amp; Simpan JWT" di sebelah kiri terlebih dahulu.
                    </div>
                `;
                return;
            }

            renderProducts(result.data);
        }

        function resetFormMode() {
            prodIdInput.value = '';
            prodNameInput.value = '';
            prodPriceInput.value = '88000';
            prodCategoryInput.value = '100% MURNI';
            prodDetailInput.value = 'Honey Sweet, Floral';
            prodDescInput.value = '';
            prodImageInput.value = '';
            formModeTitle.innerHTML = '2. Tambah Produk (<code class="font-mono text-xs">POST /api/products</code>)';
            btnSubmitProduct.textContent = 'Kirim ke API (POST)';
            btnCancelEdit.classList.add('hidden');
        }

        document.getElementById('api-login-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('jwt-email').value.trim();
            const password = document.getElementById('jwt-password').value;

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
        });

        document.getElementById('btn-clear-token').addEventListener('click', async () => {
            localStorage.removeItem(TOKEN_KEY);
            localStorage.removeItem(USER_KEY);
            document.cookie = 'kopi_anom_token=; path=/; max-age=0; SameSite=Lax';
            syncJwtIndicator();
            await loadProducts();
        });

        document.getElementById('btn-refresh-products').addEventListener('click', loadProducts);
        btnCancelEdit.addEventListener('click', resetFormMode);

        document.getElementById('api-product-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const editingId = prodIdInput.value.trim();
            const file = prodImageInput.files[0];

            const formData = new FormData();
            formData.append('name', prodNameInput.value.trim());
            formData.append('price', prodPriceInput.value);
            formData.append('category', prodCategoryInput.value.trim());
            formData.append('detail', prodDetailInput.value.trim());
            formData.append('description', prodDescInput.value.trim());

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
        });

        productsContainer.addEventListener('click', async (e) => {
            const editBtn = e.target.closest('[data-edit-id]');
            if (editBtn) {
                const product = currentProducts.find((item) => String(item.id) === String(editBtn.dataset.editId));
                if (!product) return;

                prodIdInput.value = product.id;
                prodNameInput.value = product.name || '';
                prodPriceInput.value = Math.round(Number(product.price || 0));
                prodCategoryInput.value = product.category || '100% MURNI';
                prodDetailInput.value = product.detail || '';
                prodDescInput.value = product.description || '';
                prodImageInput.value = '';

                formModeTitle.innerHTML = `2. Edit Produk #${escapeHtml(product.id)} (<code class="font-mono text-xs">PUT /api/products/${escapeHtml(product.id)}</code>)`;
                btnSubmitProduct.textContent = `Simpan Perubahan #${product.id} (PUT)`;
                btnCancelEdit.classList.remove('hidden');
                prodNameInput.focus();
                return;
            }

            const deleteBtn = e.target.closest('[data-delete-id]');
            if (deleteBtn) {
                const id = deleteBtn.dataset.deleteId;
                const result = await apiFetch(`/api/products/${id}`, {
                    method: 'DELETE',
                });

                if (result.ok) {
                    if (prodIdInput.value === String(id)) {
                        resetFormMode();
                    }
                    await loadProducts();
                }
            }
        });

        syncOriginBadge();
        syncJwtIndicator();
        loadProducts();
    </script>
</body>
</html>
