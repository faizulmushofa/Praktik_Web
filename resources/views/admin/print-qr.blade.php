<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Stiker QR Anti-Palsu — {{ $batch->kode }} | Kopi Anom</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 24px;
            background: #F4F3EF;
            color: #141413;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .toolbar {
            max-width: 1020px;
            margin: 0 auto 20px auto;
            background: #FFFFFF;
            border: 1px solid #E5DFD5;
            border-radius: 16px;
            padding: 16px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: 0 6px 20px rgba(20, 20, 19, 0.04);
        }
        .toolbar-title {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
        }
        .toolbar-sub {
            margin: 4px 0 0 0;
            font-size: 12px;
            color: #6B6A65;
        }
        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .input-qty {
            width: 82px;
            padding: 8px 10px;
            border: 1px solid #DED8CE;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            background: #FAF9F6;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 14px;
            border-radius: 10px;
            border: 1px solid transparent;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary {
            background: #141413;
            color: #FFFFFF;
        }
        .btn-secondary {
            background: #FAF9F6;
            color: #141413;
            border-color: #DED8CE;
        }
        .alert-success {
            max-width: 1020px;
            margin: 0 auto 16px auto;
            padding: 12px 16px;
            border-radius: 12px;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
            font-size: 12px;
            font-weight: 700;
        }
        .sheet {
            max-width: 1020px;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 20px;
            border-radius: 16px;
            border: 1px solid #E5DFD5;
        }
        .sticker-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }
        .sticker-card {
            border: 1.5px dashed #B8B2A6;
            border-radius: 10px;
            padding: 12px 8px 10px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            background: #FFFFFF;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .brand-label {
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #141413;
            margin-bottom: 6px;
        }
        .qr-box {
            width: 118px;
            height: 118px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .qr-box img,
        .qr-box canvas {
            width: 118px !important;
            height: 118px !important;
            display: block;
        }
        .code-label {
            margin-top: 7px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: #141413;
            word-break: break-all;
        }
        .batch-sub {
            margin-top: 2px;
            font-size: 8.5px;
            font-weight: 600;
            color: #6B6A65;
        }
        .claimed-tag {
            margin-top: 3px;
            font-size: 8px;
            font-weight: 700;
            color: #B45309;
        }
        .empty-state {
            padding: 48px 20px;
            text-align: center;
            color: #6B6A65;
            font-size: 13px;
        }

        @media (max-width: 720px) {
            .sticker-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {
            body {
                background: #FFFFFF;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .sheet {
                max-width: none;
                border: none;
                border-radius: 0;
                padding: 0;
                margin: 0;
            }
            .sticker-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 8px;
            }
            .sticker-card {
                border: 1px dashed #8E8C86;
                padding: 9px 6px 8px 6px;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div>
            <h1 class="toolbar-title">Stiker QR Anti-Palsu — {{ $batch->title }} ({{ $batch->kode }})</h1>
            <p class="toolbar-sub">
                Total stiker terdaftar: <strong>{{ $codes->count() }}</strong> bungkus &bull;
                Tiap stiker memuat URL unik <code>{{ url('/verify/' . $batch->kode . '-XXXXX') }}</code>
            </p>
        </div>

        <div class="toolbar-actions">
            <a href="{{ url('/panel/batches') }}" class="btn btn-secondary">&larr; Panel Batch</a>

            <form action="{{ route('admin.batches.qr.generate', ['batch' => $batch->id]) }}" method="POST" style="display:inline-flex;align-items:center;gap:6px;">
                @csrf
                <input
                    type="number"
                    name="quantity"
                    min="1"
                    max="500"
                    value="{{ $defaultQuantity }}"
                    class="input-qty"
                    aria-label="Jumlah stiker QR"
                >
                <button type="submit" class="btn btn-secondary">+ Generate Stiker</button>
            </form>

            <button type="button" onclick="window.print()" class="btn btn-primary">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    @if (session('status'))
        <div class="alert-success no-print">{{ session('status') }}</div>
    @endif

    <main class="sheet">
        @if ($codes->isEmpty())
            <div class="empty-state">
                <p><strong>Belum ada kode QR unik untuk batch {{ $batch->kode }}.</strong></p>
                <p>Masukkan jumlah bungkus di bagian atas lalu klik <strong>+ Generate Stiker</strong>.</p>
            </div>
        @else
            <div class="sticker-grid">
                @foreach ($codes as $item)
                    @php($verifyUrl = url('/verify/' . $item->unique_code))
                    <div class="sticker-card">
                        <div class="brand-label">KOPI ANOM</div>
                        <div
                            class="qr-box"
                            data-qr-url="{{ $verifyUrl }}"
                            aria-label="QR {{ $item->unique_code }}"
                        ></div>
                        <div class="code-label">{{ $item->unique_code }}</div>
                        <div class="batch-sub">{{ $batch->short_title ?: $batch->kode }} &bull; KEASLIAN KEMASAN</div>
                        @if ($item->claimed_by_user_id)
                            <div class="claimed-tag no-print">Sudah diklaim ({{ $item->scan_count }}x scan)</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </main>

    <script>
        window.addEventListener('DOMContentLoaded', function () {
            function renderAllQr() {
                if (typeof QRCode === 'undefined') {
                    setTimeout(renderAllQr, 80);
                    return;
                }
                document.querySelectorAll('[data-qr-url]').forEach(function (el) {
                    el.innerHTML = '';
                    new QRCode(el, {
                        text: el.getAttribute('data-qr-url'),
                        width: 118,
                        height: 118,
                        colorDark: '#141413',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                });
            }
            renderAllQr();
        });
    </script>
</body>
</html>
