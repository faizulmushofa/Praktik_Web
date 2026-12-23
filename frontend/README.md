# Kopi Anom — Frontend (Vue 3 SPA)

Frontend terpisah (decoupled) untuk Kopi Anom. Dibangun dengan **Vue 3 + Vite** dan
berkomunikasi dengan backend Laravel melalui REST API (`/api/*`) memakai JWT bearer token.

## Struktur

```
frontend/
├─ index.html               # entry untuk dev server
├─ vite.config.js           # build → ../public/spa, base /spa/
├─ src/
│  ├─ main.js               # bootstrap app, router, head, hydrate
│  ├─ App.vue
│  ├─ bootstrap.js          # state dari window.__SPA_BOOTSTRAP__
│  ├─ api/index.js          # axios client + endpoint helpers
│  ├─ router/index.js       # route table (mirror URL Laravel)
│  ├─ composables/
│  │  ├─ useAuth.js         # JWT auth store
│  │  └─ useSeo.js          # per-page SEO meta via @unhead/vue
│  ├─ components/
│  │  └─ SiteHeader.vue
│  └─ views/                # HomeView, BatchView, LoginView, …
└─ package.json
```

## Cara jalan (dev)

```bash
# 1) Backend Laravel
php artisan serve            # http://localhost:8000

# 2) Frontend Vite dev server
cd frontend
npm install
npm run dev                  # http://localhost:5173 (proxy /api → :8000)
```

## Cara build (produksi)

```bash
cd frontend
npm run build                # emit ke ../public/spa + manifest
```

Shell Laravel (`resources/views/spa/shell.blade.php`) memuat bundle SPA dari
`public/spa/.vite/manifest.json`.

## Arsitektur SEO

Pemisahan frontend/backend dilakukan tanpa mengorbankan SEO:

- **SEO shell** (`SeoShellController` / `SpaShellController`) menyajikan HTML dengan
  `<head>` lengkap (title, description, canonical, Open Graph, JSON-LD) **plus** konten
  fallback server-rendered di dalam `#app`, sehingga crawler/social bot tanpa JS tetap
  melihat konten & metadata yang benar. Klien lalu hydrate SPA.
- **`/app/sitemap.xml`** — sitemap XML untuk rute SPA (dihasilkan `SeoController@sitemapSpa`).
- **`/app/robots.txt`** — robots.txt untuk rute SPA (`SeoController@robotsSpa`).
- **`useSeo()`** memperbarui meta secara dinamis saat navigasi client-side.

Rute Blade lama (`/`, `/batch`, `/panel/*`, `/swagger`) tetap berjalan paralel
sebagai halaman SSR kanonik (backward-compatible + test suite).

## Peta rute SPA (prefix `/app`)

| SPA route              | Halaman            | Indexable |
|------------------------|--------------------|-----------|
| `/app`                 | Beranda + katalog  | ya        |
| `/app/batch`           | Lacak batch        | ya        |
| `/app/batch/{slug}`    | Paspor batch       | ya        |
| `/app/login`           | Masuk              | noindex   |
| `/app/register`        | Daftar             | noindex   |
| `/app/panel/products`  | Kelola produk      | noindex   |
| `/app/panel/api-client`| API client         | noindex   |
| `/app/swagger`         | Swagger docs       | noindex   |
| `/app/legacy-products` | Etalase legacy     | noindex   |
