<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola &amp; Upload Foto Produk — Kopi Anom</title>
    <meta name="description" content="Panel internal pengelolaan katalog dan unggah foto produk Kopi Anom.">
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
                <span class="text-sm font-extrabold tracking-tight uppercase text-[#111111]">KOPI ANOM &bull; FILE MANAGEMENT</span>
            </a>

            <div class="flex items-center gap-4">
                <a href="{{ route('panel.api-client') }}" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                    API Client (Week 13)
                </a>
                <a href="{{ route('swagger') }}" class="text-xs font-semibold text-[#5E5E5A] hover:text-[#111111] transition">
                    Swagger API
                </a>
                <a
                    href="{{ route('beranda') }}#katalog"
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

        @if (session('status'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm font-semibold">
                {{ session('status') }}
            </div>
        @endif

        <div id="panel-auth-banner" class="hidden mb-6 p-4 rounded-2xl border text-xs sm:text-sm flex flex-wrap items-center justify-between gap-3">
            <span id="panel-auth-message" class="font-semibold"></span>
            <a
                id="panel-auth-login-link"
                href="{{ route('login') }}"
                class="hidden px-3.5 py-1.5 rounded-xl bg-[#141413] text-white text-xs font-bold hover:bg-[#2B2B29] transition"
            >
                Masuk Sekarang &rarr;
            </a>
            <button
                type="button"
                id="panel-auth-logout-btn"
                class="hidden px-3.5 py-1.5 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs font-bold hover:bg-red-100 transition cursor-pointer"
            >
                Keluar
            </button>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm">
                <p class="font-bold mb-1">Validasi gagal — periksa input berikut:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <section class="lg:col-span-5 bg-white rounded-3xl p-6 sm:p-8 border border-[#E5DFD5] shadow-[0_12px_40px_rgba(20,20,19,0.05)]">
                <h2 class="text-lg font-extrabold text-[#141413]">Tambah Produk Kopi Baru</h2>
                <p class="mt-1 text-xs text-[#6B6A65]">Form menggunakan <code class="font-mono">multipart/form-data</code> dengan batas gambar maks. 2048 KB (2 MB).</p>

                <form
                    action="{{ route('panel.products.store') }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="mt-6 flex flex-col gap-4"
                >
                    @csrf
                    <input type="hidden" name="jwt_token" class="js-jwt-token" value="">

                    <div>
                        <label for="name" class="block text-xs font-bold text-[#141413] mb-1.5">Nama Produk Kopi *</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            placeholder="Contoh: Arabica Arjuno Natural"
                            class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="price" class="block text-xs font-bold text-[#141413] mb-1.5">Harga per 200g (Rp) *</label>
                            <input
                                type="number"
                                id="price"
                                name="price"
                                value="{{ old('price', 85000) }}"
                                min="0"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                            >
                        </div>
                        <div>
                            <label for="category" class="block text-xs font-bold text-[#141413] mb-1.5">Badge Kategori</label>
                            <input
                                type="text"
                                id="category"
                                name="category"
                                value="{{ old('category', '100% MURNI') }}"
                                placeholder="100% MURNI"
                                class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="detail" class="block text-xs font-bold text-[#141413] mb-1.5">Catatan Rasa / Tasting Notes (pisahkan koma)</label>
                        <input
                            type="text"
                            id="detail"
                            name="detail"
                            value="{{ old('detail', 'Brown Sugar, Sweet Citrus') }}"
                            placeholder="Brown Sugar, Sweet Citrus"
                            class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                        >
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-bold text-[#141413] mb-1.5">Deskripsi Singkat</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="2"
                            placeholder="Karakter rasa kopi saat diseduh tubruk maupun V60..."
                            class="w-full px-4 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-[#141413]"
                        >{{ old('description') }}</textarea>
                    </div>

                    <div>
                        <label for="image" class="block text-xs font-bold text-[#141413] mb-1.5">File Foto Produk (JPG, PNG, WEBP &le; 2 MB) *</label>
                        <input
                            type="file"
                            id="image"
                            name="image"
                            accept="image/jpeg,image/png,image/webp"
                            required
                            class="w-full px-3 py-2.5 rounded-xl border border-[#D8D5CE] bg-[#FAF9F6] text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#141413] file:text-white file:font-semibold hover:file:bg-[#2B2B29]"
                        >
                        @error('image')
                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="mt-2 w-full py-3.5 px-5 rounded-xl bg-[#141413] text-white text-xs sm:text-sm font-bold hover:bg-[#2B2B29] transition cursor-pointer"
                    >
                        Upload Foto &amp; Simpan Produk
                    </button>
                </form>
            </section>

            <section class="lg:col-span-7 flex flex-col gap-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-[#141413]">Daftar Produk di Database ({{ $products->count() }})</h2>
                    <span class="text-xs text-[#6B6A65]">Terhubung langsung ke Katalog Beranda</span>
                </div>

                @forelse ($products as $product)
                    <article class="bg-white rounded-2xl p-5 border border-[#E5DFD5] flex flex-col sm:flex-row gap-4 justify-between">
                        <div class="flex gap-4">
                            <img
                                src="{{ $product->getImageUrl() }}"
                                alt="{{ $product->name }}"
                                class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl object-cover border border-[#EDE7DC] shrink-0 bg-[#F4F3EF]"
                            >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#F1F0EC] text-[#5C5B57] text-[10px] font-bold uppercase">
                                        {{ $product->category ?: '100% MURNI' }}
                                    </span>
                                    @if ($product->hasStoredImage())
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold">
                                            LOCAL STORAGE
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">
                                            SEEDER URL
                                        </span>
                                    @endif
                                </div>

                                <h3 class="mt-1.5 text-base font-extrabold text-[#141413]">{{ $product->name }}</h3>
                                <p class="text-xs font-bold text-[#141413]">{{ $product->getFormattedPrice() }} <span class="font-normal text-[#6B6A65]">/ 200g</span></p>
                                @if ($product->description)
                                    <p class="mt-1 text-xs text-[#6B6A65] line-clamp-2">{{ $product->description }}</p>
                                @endif
                                <p class="mt-1.5 text-[11px] font-mono text-[#5E5E5A] break-all">
                                    path DB: {{ $product->image ?: '-' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-end justify-between gap-2 shrink-0">
                            <form
                                action="{{ route('panel.products.update', $product) }}"
                                method="POST"
                                enctype="multipart/form-data"
                                class="flex items-center gap-1.5"
                            >
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="jwt_token" class="js-jwt-token" value="">
                                <label class="px-3 py-1.5 rounded-lg border border-[#D8D5CE] bg-[#FAF9F6] hover:bg-white text-[11px] font-bold text-[#141413] cursor-pointer">
                                    Ganti Foto
                                    <input
                                        type="file"
                                        name="image"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="hidden"
                                        onchange="this.form.submit()"
                                    >
                                </label>
                            </form>

                            <form
                                action="{{ route('panel.products.destroy', $product) }}"
                                method="POST"
                                onsubmit="return confirm('Hapus produk ini beserta file fotonya?')"
                            >
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="jwt_token" class="js-jwt-token" value="">
                                <button
                                    type="submit"
                                    class="px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-[11px] font-bold text-red-700 cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="bg-white rounded-2xl p-8 border border-[#E5DFD5] text-center text-xs text-[#6B6A65]">
                        Belum ada produk di database. Silakan unggah produk pertama melalui form di samping.
                    </div>
                @endforelse
            </section>
        </div>
    </main>

    <footer class="py-5 text-center text-[11px] text-[#7A756E] border-t border-[#EDE7DC]/70">
        &copy; {{ date('Y') }} Kopi Anom &bull; File Storage &amp; File Upload (Sprint 10)
    </footer>

    <script>
        (function () {
            const TOKEN_KEY = 'kopi_anom_token';
            const USER_KEY = 'kopi_anom_user';
            const banner = document.getElementById('panel-auth-banner');
            const message = document.getElementById('panel-auth-message');
            const loginLink = document.getElementById('panel-auth-login-link');
            const logoutBtn = document.getElementById('panel-auth-logout-btn');

            function syncPanelAuth() {
                const token = localStorage.getItem(TOKEN_KEY) || '';
                let user = null;
                try {
                    const rawUser = localStorage.getItem(USER_KEY);
                    user = rawUser ? JSON.parse(rawUser) : null;
                } catch {
                    user = null;
                }

                document.querySelectorAll('.js-jwt-token').forEach((input) => {
                    input.value = token;
                });

                if (!banner || !message || !loginLink || !logoutBtn) return;

                banner.classList.remove('hidden');

                if (token) {
                    const label = user?.name || user?.email || 'Akun Aktif';
                    banner.className = 'mb-6 p-4 rounded-2xl border bg-emerald-50 border-emerald-200 text-emerald-900 text-xs sm:text-sm flex flex-wrap items-center justify-between gap-3';
                    message.textContent = `Sesi aktif sebagai ${label}. Anda dapat menambah, mengganti foto, atau menghapus produk.`;
                    loginLink.classList.add('hidden');
                    logoutBtn.classList.remove('hidden');
                } else {
                    banner.className = 'mb-6 p-4 rounded-2xl border bg-amber-50 border-amber-200 text-amber-900 text-xs sm:text-sm flex flex-wrap items-center justify-between gap-3';
                    message.textContent = 'Anda belum masuk. Silakan login terlebih dahulu untuk menambah, mengganti foto, atau menghapus produk.';
                    loginLink.classList.remove('hidden');
                    logoutBtn.classList.add('hidden');
                }
            }

            logoutBtn?.addEventListener('click', () => {
                localStorage.removeItem(TOKEN_KEY);
                localStorage.removeItem(USER_KEY);
                document.cookie = 'kopi_anom_token=; path=/; max-age=0; SameSite=Lax';
                syncPanelAuth();
            });

            syncPanelAuth();
        })();
    </script>
</body>
</html>
