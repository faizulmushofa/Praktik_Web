@php
    $title = $meta['title'] ?? 'Kopi Anom';
    $description = $meta['description'] ?? '';
    $canonical = $meta['canonical'] ?? url('/');
    $robots = $meta['robots'] ?? 'index, follow';
    $ogImage = $meta['og_image'] ?? '';
    $jsonLd = $meta['json_ld'] ?? null;
    $apiBase = rtrim(url('/'), '/').'/api';
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonical }}">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Kopi Anom">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">

    @if ($jsonLd)
        <script type="application/ld+json">
            {!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">

    {{-- Vite SPA bundle --}}
    @isset($manifest)
        @php
            $entry = $manifest['index.html']['file'] ?? $manifest['src/main.js']['file'] ?? null;
            $css = $manifest['index.html']['css'] ?? $manifest['src/main.js']['css'] ?? [];
        @endphp
        @if ($entry)
            @foreach ($css as $c)
                <link rel="stylesheet" href="{{ url('build/'.$c) }}">
            @endforeach
        @endif
    @endisset

    {{-- Bootstrap data for hydration (server-rendered payload) --}}
    <script>
        window.__SPA_BOOTSTRAP__ = {
            page: @json($page),
            data: @json($data),
            apiBase: @json($apiBase),
        };
    </script>

    <style>
        body {
            background-color: #FBF9F5;
            color: #181512;
            font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            margin: 0;
        }
        #spa-fallback { max-width: 64rem; margin: 0 auto; padding: 4rem 1.5rem; }
        #spa-fallback h1 { font-size: 2.25rem; font-weight: 800; letter-spacing: -0.02em; }
        #spa-fallback p { margin-top: 1rem; color: #5C534A; line-height: 1.6; }
    </style>
</head>
<body class="min-h-screen bg-[#FBF9F5] text-[#181512]">

    <div id="app">
        {{-- Crawler/no-JS fallback content (replaced on hydration) --}}
        <div id="spa-fallback">
            <h1>{{ $title }}</h1>
            <p>{{ $description }}</p>
            @if ($page === 'home')
                <ul>
                    @foreach ($data['products'] ?? [] as $product)
                        <li>
                            <strong>{{ $product['name'] ?? '' }}</strong> —
                            {{ $product['description'] ?? '' }}
                            (Rp {{ number_format($product['price'] ?? 0, 0, ',', '.') }})
                        </li>
                    @endforeach
                </ul>
            @elseif ($page === 'batch')
                @php($batch = $data['initialBatch'] ?? null)
                @if ($batch)
                    <h2>{{ $batch['title'] ?? '' }}</h2>
                    <p>{{ $batch['subtitle'] ?? '' }}</p>
                    <dl>
                        <dt>Lokasi</dt><dd>{{ $batch['lokasi'] ?? '' }}</dd>
                        <dt>Varietas</dt><dd>{{ $batch['varietas'] ?? '' }}</dd>
                        <dt>Tanggal Roasting</dt><dd>{{ $batch['tanggal_roasting'] ?? '' }}</dd>
                    </dl>
                @endif
            @endif
        </div>
    </div>

    @isset($manifest)
        @php($entry = $manifest['index.html']['file'] ?? $manifest['src/main.js']['file'] ?? null)
        @if ($entry)
            <script type="module" src="{{ url('build/'.$entry) }}"></script>
        @endif
    @endisset
</body>
</html>
