<?php

namespace App\Models;

use Illuminate\Support\Facades\Schema;
use Throwable;

class BatchModel
{
    public function getBatches(): array
    {
        try {
            if (class_exists(Schema::class) && Schema::hasTable('batches')) {
                $records = Batch::all();
                if ($records->isNotEmpty()) {
                    return $records->keyBy('kode')->map(fn (Batch $batch): array => $batch->toArray())->all();
                }
            }
        } catch (Throwable) {
        }

        return $this->getDefaultBatches();
    }

    public function getDefaultBatches(): array
    {
        return [
            'ANOM-04-ARG' => [
                'kode' => 'ANOM-04-ARG',
                'tab_label' => 'ANOM-04-ARG: Arabica #1',
                'quick_pick' => true,
                'is_active' => true,
                'is_archived' => false,
                'status_type' => 'available',
                'badge_text' => '✓ QR KEMASAN TERVERIFIKASI • BATCH #1',
                'stock_badge' => 'TERSEDIA • SISA 14/60 POUCH',
                'stock_remaining' => 14,
                'stock_total' => 60,
                'price' => 85000,
                'price_label' => 'Rp 85.000 / 200g',
                'title' => 'Arabica — Batch #1',
                'short_title' => 'Arabica #1',
                'subtitle' => 'Kopi satu desa dari lereng Malang. Lima tahap kendali mutu, satu perjalanan yang bisa kamu telusuri.',
                'lokasi' => 'Desa Wajak, Kab. Malang',
                'varietas' => 'Typica / Lini S',
                'asal_kebun' => '1.100–1.250 mdpl',
                'kadar_air' => '11,5% Optimal',
                'tanggal_roasting' => '02 Nov 2026',
                'puncak_rasa' => 's/d 02 Jan 2027',
                'thumbnail' => asset('images/arabica.jpeg'),
                'status_tahap_5' => 'STATUS SAAT INI: MASA PUNCAK AROMA',
                'tahap_5_desc' => 'Kopimu sedang berada di usia emas penyeduhan. Simpan rapat kemasan one-way valve di suhu ruang sejuk dan terhindar dari sinar matahari langsung.',
                'takaran_tubruk' => '1,5 Sdm + 200ml Air 92°C',
                'takaran_barista' => 'Rasio 1:15 (15g : 225ml)',
                'flavor_title' => 'Karakter Seduh Batch #1',
                'flavor_notes' => ['Brown Sugar', 'Sweet Citrus', 'Dark Cocoa'],
                'roaster_note' => 'Manis hangat brown sugar hadir sejak tegukan pertama, diikuti kesegaran sweet citrus dan lapisan dark cocoa. Body lembut dan penuh, dengan akhir rasa bersih yang bertahan nyaman. Seduh hitam untuk menikmati karakter aslinya.',
                'roaster_verifier' => 'Head Roaster Kopi Anom',
                'scores' => [
                    'Aroma' => 4.5,
                    'Acidity' => 4.0,
                    'Sweetness' => 4.5,
                    'Body' => 3.8,
                    'Clean Finish' => 4.5,
                ],
                'timeline' => [
                    [
                        'step' => '01',
                        'date' => '10 Okt 2026',
                        'title' => '01. Panen 100% Petik Merah',
                        'desc' => 'Dipetik manual oleh kelompok tani desa di lereng Wajak. Sortir rambang air memastikan hanya ceri merah matang sempurna yang melanjutkan perjalanan.',
                        'stats' => ['Kemanisan Ceri: 22° Brix', 'Sortir Rambang: 98,5% Lolos', 'PIC: Pak Suryono'],
                        'image' => 'https://images.unsplash.com/photo-1610632380989-680fe40816c6?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Panen ceri kopi merah di kebun lereng Malang',
                    ],
                    [
                        'step' => '02',
                        'date' => '11 – 28 Okt 2026 (18 Hari)',
                        'title' => '02. Penjemuran Para-Para Bersih',
                        'desc' => 'Dijemur di atas rak para-para bambu beratap UV agar bebas debu tanah. Suhu dan sirkulasi udara dipantau rutin supaya pengeringan merata dan kadar air stabil.',
                        'stats' => ['Durasi Jemur: 18 Hari', 'Suhu Rumah Kaca: 30°C', 'Kadar Air Akhir: 11,5%'],
                        'image' => 'https://images.unsplash.com/photo-1447933601403-0c6688de566e?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Penjemuran biji kopi di atas para-para bersih',
                    ],
                    [
                        'step' => '03',
                        'date' => '02 Nov 2026 • 09:30 WIB',
                        'title' => '03. Sangrai Micro-Batch & Uji Rasa',
                        'desc' => 'Disangrai dalam kapasitas kecil 5 kg per batch. Profil sangrai dikendalikan ketat untuk menjaga manis alami gula aren serta keasaman citrus yang bersih.',
                        'stats' => ['Profil: Medium Roast', 'First Crack: 08m 45s', 'Suhu Drop: 206°C'],
                        'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Mesin sangrai kopi micro-batch Kopi Anom',
                    ],
                    [
                        'step' => '04',
                        'date' => '03 Nov 2026 • 14:00 WIB',
                        'title' => '04. Pengemasan Kedap & Distribusi',
                        'desc' => 'Setelah fase degassing 24 jam, biji dikemas kedap udara dengan katup one-way valve, disegel QR Batch #04, dan dikirim langsung dari hub roastery Malang.',
                        'stats' => ['Degassing: 24 Jam', 'Proteksi: One-Way Valve', 'PIC: Tim Hub Malang'],
                        'image' => 'https://images.unsplash.com/photo-1611854779393-1b2da9d400fe?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Kemasan standing pouch Kopi Anom bersegel QR',
                    ],
                ],
            ],
            'ANOM-04-RBS' => [
                'kode' => 'ANOM-04-RBS',
                'tab_label' => 'ANOM-04-RBS: Robusta #1',
                'quick_pick' => true,
                'is_active' => true,
                'is_archived' => false,
                'status_type' => 'available',
                'badge_text' => '✓ QR KEMASAN TERVERIFIKASI • BATCH #1',
                'stock_badge' => 'TERSEDIA • SISA 28/80 POUCH',
                'stock_remaining' => 28,
                'stock_total' => 80,
                'price' => 65000,
                'price_label' => 'Rp 65.000 / 200g',
                'title' => 'Robusta — Batch #1',
                'short_title' => 'Robusta #1',
                'subtitle' => 'Fine Robusta lereng Dampit dengan petik merah penuh. Karakter cokelat gelap pekat tanpa rasa sepat atau getir.',
                'lokasi' => 'Desa Dampit, Kab. Malang',
                'varietas' => 'BP 42 / Tugusari',
                'asal_kebun' => '750–900 mdpl',
                'kadar_air' => '11,8% Optimal',
                'tanggal_roasting' => '04 Nov 2026',
                'puncak_rasa' => 's/d 04 Feb 2027',
                'thumbnail' => asset('images/robusta.jpeg'),
                'status_tahap_5' => 'STATUS SAAT INI: MASA PUNCAK AROMA',
                'tahap_5_desc' => 'Crema tebal dan aroma dark cocoa sedang berada pada puncak terbaiknya. Sangat cocok untuk seduhan tubruk hangat maupun es kopi susu gula aren.',
                'takaran_tubruk' => '1,5 Sdm + 200ml Air 92°C',
                'takaran_barista' => 'Rasio 1:15 atau Espresso 1:2',
                'flavor_title' => 'Karakter Seduh Batch #1',
                'flavor_notes' => ['Dark Cocoa', 'Roasted Almond', 'Bold Body'],
                'roaster_note' => 'Ketebalan body yang membalut lidah dengan dominasi cokelat hitam, kacang panggang, dan sentuhan manis karamel. Nol rasa gosong atau pahit menyengat berkat sortir petik merah ketat.',
                'roaster_verifier' => 'Head Roaster Kopi Anom',
                'scores' => [
                    'Aroma' => 4.2,
                    'Acidity' => 2.1,
                    'Sweetness' => 4.1,
                    'Body' => 4.9,
                    'Clean Finish' => 4.3,
                ],
                'timeline' => [
                    [
                        'step' => '01',
                        'date' => '08 Okt 2026',
                        'title' => '01. Panen 100% Petik Merah',
                        'desc' => 'Panen selektif buah robusta matang merah di kebun Dampit, memisahkan buah hijau atau cacat sejak di kebun.',
                        'stats' => ['Kemanisan Ceri: 21° Brix', 'Sortir Rambang: 99,0% Lolos', 'PIC: Pak Hadi'],
                        'image' => 'https://images.unsplash.com/photo-1610632380989-680fe40816c6?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Panen ceri kopi robusta merah',
                    ],
                    [
                        'step' => '02',
                        'date' => '09 – 24 Okt 2026 (16 Hari)',
                        'title' => '02. Penjemuran Para-Para Bersih',
                        'desc' => 'Penjemuran natural di atas para-para tinggi berjaring halus untuk menjaga kebersihan dan mencegah bau tanah pada biji robusta.',
                        'stats' => ['Durasi Jemur: 16 Hari', 'Suhu Rata-rata: 31°C', 'Kadar Air Akhir: 11,8%'],
                        'image' => 'https://images.unsplash.com/photo-1447933601403-0c6688de566e?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Penjemuran kopi robusta di atas para-para',
                    ],
                    [
                        'step' => '03',
                        'date' => '04 Nov 2026 • 11:00 WIB',
                        'title' => '03. Sangrai Micro-Batch & Uji Rasa',
                        'desc' => 'Disangrai pada profil Medium-to-Dark yang terkontrol agar gula alami terkaramelisasi sempurna tanpa membakar minyak biji.',
                        'stats' => ['Profil: Medium-Dark', 'First Crack: 09m 15s', 'Suhu Drop: 212°C'],
                        'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Sangrai micro-batch Fine Robusta Malang',
                    ],
                    [
                        'step' => '04',
                        'date' => '05 Nov 2026 • 13:30 WIB',
                        'title' => '04. Pengemasan Kedap & Distribusi',
                        'desc' => 'Resting 24 jam pasca-sangrai, lalu dikemas dengan nitrogen-flush ringan dan segel QR Code pelacak batch resmi.',
                        'stats' => ['Degassing: 24 Jam', 'Proteksi: One-Way Valve', 'PIC: Tim Hub Malang'],
                        'image' => 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Kemasan standing pouch Fine Robusta Malang',
                    ],
                ],
            ],
            'ANOM-03-EXC' => [
                'kode' => 'ANOM-03-EXC',
                'tab_label' => 'ANOM-03-EXC: Excelsa #2',
                'quick_pick' => true,
                'is_active' => true,
                'is_archived' => false,
                'status_type' => 'limited',
                'badge_text' => '✓ QR KEMASAN TERVERIFIKASI • BATCH #2',
                'stock_badge' => 'TERBATAS • SISA 6/30 POUCH',
                'stock_remaining' => 6,
                'stock_total' => 30,
                'price' => 90000,
                'price_label' => 'Rp 90.000 / 200g',
                'title' => 'Excelsa — Batch #2',
                'short_title' => 'Excelsa #2',
                'subtitle' => 'Pohon kopi tua langka dari lereng Wonosalam–Malang dengan aroma nangka matang khas dan manis asam buah tropis.',
                'lokasi' => 'Desa Poncokusumo, Kab. Malang',
                'varietas' => 'Liberica / Excelsa Tua',
                'asal_kebun' => '900–1.050 mdpl',
                'kadar_air' => '11,2% Optimal',
                'tanggal_roasting' => '29 Okt 2026',
                'puncak_rasa' => 's/d 29 Des 2026',
                'thumbnail' => asset('images/exelsav2.jpeg'),
                'status_tahap_5' => 'STATUS SAAT INI: MASA PUNCAK AROMA',
                'tahap_5_desc' => 'Aroma nangka dan buah tropis sedang sangat ekspresif. Rekomendasi kuat diseduh manual tanpa gula atau dengan es batu (Japanese Iced).',
                'takaran_tubruk' => '1,5 Sdm + 200ml Air 92°C',
                'takaran_barista' => 'Rasio 1:15 (V60 / Pour Over)',
                'flavor_title' => 'Karakter Seduh Batch #2',
                'flavor_notes' => ['Jackfruit Aroma', 'Sweet Tart', 'Oolong Tea'],
                'roaster_note' => 'Ledakan wangi nangka matang saat diseduh panas. Rasa manis asam menyegarkan seperti buah tropis yang berujung pada sensasi bersih layaknya teh oolong.',
                'roaster_verifier' => 'Head Roaster Kopi Anom',
                'scores' => [
                    'Aroma' => 4.9,
                    'Acidity' => 4.3,
                    'Sweetness' => 4.4,
                    'Body' => 3.5,
                    'Clean Finish' => 4.6,
                ],
                'timeline' => [
                    [
                        'step' => '01',
                        'date' => '01 Okt 2026',
                        'title' => '01. Panen 100% Petik Merah',
                        'desc' => 'Dipanen dari pohon excelsa berusia di atas 25 tahun menggunakan tangga bambu karena tinggi pohon mencapai 5 meter.',
                        'stats' => ['Kemanisan Ceri: 23° Brix', 'Sortir Manual: 97,8% Lolos', 'PIC: Pak Tarman'],
                        'image' => 'https://images.unsplash.com/photo-1610632380989-680fe40816c6?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Panen ceri kopi excelsa matang merah',
                    ],
                    [
                        'step' => '02',
                        'date' => '02 – 21 Okt 2026 (20 Hari)',
                        'title' => '02. Penjemuran Para-Para Bersih',
                        'desc' => 'Biji excelsa memiliki ukuran lebih besar dan kulit tanduk tebal sehingga memerlukan pengeringan lambat di rumah kaca UV selama 20 hari.',
                        'stats' => ['Durasi Jemur: 20 Hari', 'Suhu Rumah Kaca: 29°C', 'Kadar Air Akhir: 11,2%'],
                        'image' => 'https://images.unsplash.com/photo-1447933601403-0c6688de566e?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Penjemuran biji excelsa di atas para-para',
                    ],
                    [
                        'step' => '03',
                        'date' => '29 Okt 2026 • 10:15 WIB',
                        'title' => '03. Sangrai Micro-Batch & Uji Rasa',
                        'desc' => 'Sangrai super lembut (Light-Medium) dalam batch 3 kg agar volatilitas aroma buah tropis dan nangka tidak hilang.',
                        'stats' => ['Profil: Light-Medium', 'First Crack: 08m 10s', 'Suhu Drop: 201°C'],
                        'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Penyangraian micro-batch Rare Excelsa',
                    ],
                    [
                        'step' => '04',
                        'date' => '30 Okt 2026 • 15:00 WIB',
                        'title' => '04. Pengemasan Kedap & Distribusi',
                        'desc' => 'Dikemas eksklusif hanya 30 pouch per panen. Dilengkapi katup satu arah dan stiker nomor urut kemasan.',
                        'stats' => ['Degassing: 24 Jam', 'Proteksi: One-Way Valve', 'PIC: Tim Hub Malang'],
                        'image' => 'https://images.unsplash.com/photo-1587734195503-904fca47e0e9?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Kemasan pouch Rare Excelsa Kopi Anom',
                    ],
                ],
            ],
            'ANOM-03-WNE' => [
                'kode' => 'ANOM-03-WNE',
                'tab_label' => 'ANOM-03-WNE: Wine #2',
                'quick_pick' => false,
                'is_active' => true,
                'is_archived' => false,
                'status_type' => 'fermenting',
                'badge_text' => '✓ QR PRA-REGISTRASI • SEDANG FERMENTASI #2',
                'stock_badge' => 'SEDANG FERMENTASI • PRE-ORDER 12/25',
                'stock_remaining' => 12,
                'stock_total' => 25,
                'price' => 115000,
                'price_label' => 'Rp 115.000 / 200g',
                'preorder_notice' => 'Jadwal Kirim Pre-Order: 12 Nov 2026 (Segera setelah proses fermentasi & sangrai selesai)',
                'title' => 'Wine — Batch #2',
                'short_title' => 'Wine #2 - Sedang Fermentasi',
                'subtitle' => 'Eksperimen fermentasi anaerobik 30 hari pada ceri excelsa pilihan untuk menghasilkan kompleksitas aroma red wine dan buah berry.',
                'lokasi' => 'Desa Poncokusumo, Kab. Malang',
                'varietas' => 'Excelsa Anaerobik',
                'asal_kebun' => '1.000–1.100 mdpl',
                'kadar_air' => '11,4% Target',
                'tanggal_roasting' => 'Est. 12 Nov 2026',
                'puncak_rasa' => 'Est. s/d 12 Jan 2027',
                'thumbnail' => asset('images/winev2.jpeg'),
                'status_tahap_5' => 'STATUS SAAT INI: TAHAP AKHIR PENJEMURAN & ROASTING',
                'tahap_5_desc' => 'Batch ini sedang masuk tahap pengkondisian akhir sebelum disangrai pekan depan. Pesan slot pre-order agar langsung dikirim di hari sangrai.',
                'takaran_tubruk' => '1,5 Sdm + 200ml Air 92°C',
                'takaran_barista' => 'Rasio 1:15 (Air 90°C V60)',
                'flavor_title' => 'Proyeksi Karakter Batch #2',
                'flavor_notes' => ['Red Winey', 'Tropical Fruit', 'Cacao Nibs'],
                'roaster_note' => 'Dari sampel uji cupping awal, fermentasi 30 hari menghasilkan aroma red wine yang intens, manis buah beri merah, dan aftertaste cacao nibs yang panjang.',
                'roaster_verifier' => 'Head Roaster Kopi Anom',
                'scores' => [
                    'Aroma' => 4.8,
                    'Acidity' => 4.5,
                    'Sweetness' => 4.6,
                    'Body' => 4.2,
                    'Clean Finish' => 4.4,
                ],
                'timeline' => [
                    [
                        'step' => '01',
                        'date' => '05 Okt 2026',
                        'title' => '01. Panen 100% Petik Merah',
                        'desc' => 'Hanya ceri merah tua dengan kadar gula di atas 23° Brix yang lolos untuk masuk tangki fermentasi tertutup.',
                        'stats' => ['Kemanisan Ceri: 23,5° Brix', 'Sortir Manual: 100% Matang', 'PIC: Pak Tarman'],
                        'image' => 'https://images.unsplash.com/photo-1610632380989-680fe40816c6?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Seleksi ceri merah matang untuk fermentasi wine',
                    ],
                    [
                        'step' => '02',
                        'date' => '06 Okt – 06 Nov 2026 (30 Hari)',
                        'title' => '02. Penjemuran Para-Para Bersih',
                        'desc' => 'Fermentasi anaerobik terkontrol suhu diikuti penjemuran perlahan di atas rak para-para berjaring hingga kadar air aman.',
                        'stats' => ['Durasi Fermentasi & Jemur: 30 Hari', 'Suhu Tangki: 22°C', 'Kadar Air: 11,4%'],
                        'image' => 'https://images.unsplash.com/photo-1447933601403-0c6688de566e?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Proses penjemuran biji kopi fermentasi',
                    ],
                    [
                        'step' => '03',
                        'date' => 'Jadwal: 12 Nov 2026',
                        'title' => '03. Sangrai Micro-Batch & Uji Rasa',
                        'desc' => 'Akan disangrai dengan profil Light-Medium menggunakan kurva panas lembut untuk menjaga keutuhan senyawa aromatik winey.',
                        'stats' => ['Target Profil: Light-Medium', 'Kapasitas: 3 kg Batch', 'Target Drop: 202°C'],
                        'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Mesin roaster persiapan batch wine process',
                    ],
                    [
                        'step' => '04',
                        'date' => 'Jadwal: 13 Nov 2026',
                        'title' => '04. Pengemasan Kedap & Distribusi',
                        'desc' => 'Pengemasan terbatas 25 pouch bersegel QR khusus bagi pemesan pre-order batch #03.',
                        'stats' => ['Degassing: 24 Jam', 'Proteksi: One-Way Valve', 'PIC: Tim Hub Malang'],
                        'image' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Persiapan kemasan edisi terbatas Excelsa Wine',
                    ],
                ],
            ],
            'ANOM-01-WNE' => [
                'kode' => 'ANOM-01-WNE',
                'tab_label' => 'ANOM-01-WNE: Wine #1',
                'quick_pick' => false,
                'is_active' => false,
                'is_archived' => true,
                'status_type' => 'archived',
                'badge_text' => 'ARSIP BATCH HABIS TERJUAL • BATCH #1',
                'stock_badge' => 'HABIS TERJUAL',
                'stock_remaining' => 0,
                'stock_total' => 25,
                'price' => 115000,
                'price_label' => 'Rp 115.000 / 200g',
                'title' => 'Wine — Batch #1 (Arsip)',
                'short_title' => 'Wine #1',
                'subtitle' => 'Arsip paspor edisi perdana fermentasi 30 hari dari kebun Poncokusumo. Seluruh 25 pouch telah habis terjual.',
                'lokasi' => 'Desa Poncokusumo, Kab. Malang',
                'varietas' => 'Excelsa Anaerobik',
                'asal_kebun' => '1.000–1.100 mdpl',
                'kadar_air' => '11,3% Optimal',
                'tanggal_roasting' => '15 Sep 2026',
                'puncak_rasa' => 'Selesai (Habis)',
                'thumbnail' => asset('images/wine.jpeg'),
                'status_tahap_5' => 'ARSIP BATCH: TELAH HABIS TERJUAL',
                'tahap_5_desc' => 'Edisi Wine #1 telah habis terjual. Kamu dapat memesan edisi terbaru Wine #2.',
                'takaran_tubruk' => '1,5 Sdm + 200ml Air 92°C',
                'takaran_barista' => 'Rasio 1:15 (V60 90°C)',
                'flavor_title' => 'Catatan Arsip Wine #1',
                'flavor_notes' => ['Red Grape', 'Jackfruit', 'Dark Berry'],
                'roaster_note' => 'Edisi perdana dengan intensitas rasa buah anggur merah dan nangka masak dengan manis yang bersih di akhir tegukan.',
                'roaster_verifier' => 'Head Roaster Kopi Anom',
                'scores' => [
                    'Aroma' => 4.9,
                    'Acidity' => 4.6,
                    'Sweetness' => 4.5,
                    'Body' => 4.1,
                    'Clean Finish' => 4.4,
                ],
                'timeline' => [
                    [
                        'step' => '01',
                        'date' => '10 Agu 2026',
                        'title' => '01. Panen 100% Petik Merah',
                        'desc' => 'Panen selektif ceri merah dari kebun lereng Poncokusumo.',
                        'stats' => ['Kemanisan Ceri: 23° Brix', 'Sortir Manual: 98% Lolos', 'PIC: Pak Tarman'],
                        'image' => 'https://images.unsplash.com/photo-1610632380989-680fe40816c6?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Panen ceri Wine Batch #1',
                    ],
                    [
                        'step' => '02',
                        'date' => '11 Agu – 10 Sep 2026 (30 Hari)',
                        'title' => '02. Penjemuran Para-Para Bersih',
                        'desc' => 'Fermentasi anaerobik 30 hari lalu pengeringan perlahan di para-para UV.',
                        'stats' => ['Durasi Total: 30 Hari', 'Suhu Tangki: 22°C', 'Kadar Air: 11,3%'],
                        'image' => 'https://images.unsplash.com/photo-1447933601403-0c6688de566e?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Penjemuran Wine Batch #1',
                    ],
                    [
                        'step' => '03',
                        'date' => '15 Sep 2026 • 10:00 WIB',
                        'title' => '03. Sangrai Micro-Batch & Uji Rasa',
                        'desc' => 'Sangrai Light-Medium 3 kg untuk menjaga aroma fermentasi buah merah tetap rapi.',
                        'stats' => ['Profil: Light-Medium', 'First Crack: 08m 15s', 'Suhu Drop: 201°C'],
                        'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Sangrai Wine Batch #1',
                    ],
                    [
                        'step' => '04',
                        'date' => '16 Sep 2026 • 13:00 WIB',
                        'title' => '04. Pengemasan Kedap & Distribusi',
                        'desc' => '25 pouch edisi perdana dikirim ke seluruh Indonesia dengan segel QR verifikasi.',
                        'stats' => ['Total Produksi: 25 Pouch', 'Proteksi: One-Way Valve', 'Status: Terkirim 100%'],
                        'image' => '/images/wine.jpeg',
                        'image_alt' => 'Kemasan Wine Batch #1',
                    ],
                ],
            ],
            'ANOM-01-EXC' => [
                'kode' => 'ANOM-01-EXC',
                'tab_label' => 'ANOM-01-EXC: Excelsa #1',
                'quick_pick' => false,
                'is_active' => false,
                'is_archived' => true,
                'status_type' => 'archived',
                'badge_text' => 'ARSIP BATCH HABIS TERJUAL • BATCH #1',
                'stock_badge' => 'HABIS TERJUAL',
                'stock_remaining' => 0,
                'stock_total' => 30,
                'price' => 90000,
                'price_label' => 'Rp 90.000 / 200g',
                'title' => 'Excelsa — Batch #1 (Arsip)',
                'short_title' => 'Excelsa #1',
                'subtitle' => 'Arsip paspor transparansi edisi perdana panen Excelsa lereng Poncokusumo. Seluruh 30 pouch telah habis terjual.',
                'lokasi' => 'Desa Poncokusumo, Kab. Malang',
                'varietas' => 'Liberica / Excelsa Tua',
                'asal_kebun' => '900–1.050 mdpl',
                'kadar_air' => '11,2% Optimal',
                'tanggal_roasting' => '18 Sep 2026',
                'puncak_rasa' => 'Selesai (Habis)',
                'thumbnail' => asset('images/excelsa.jpeg'),
                'status_tahap_5' => 'ARSIP BATCH: TELAH HABIS TERJUAL',
                'tahap_5_desc' => 'Seluruh stok edisi Excelsa #1 telah habis terjual. Kamu bisa memesan edisi terbaru Excelsa pada Batch #2.',
                'takaran_tubruk' => '1,5 Sdm + 200ml Air 92°C',
                'takaran_barista' => 'Rasio 1:15 (V60 / Pour Over)',
                'flavor_title' => 'Catatan Arsip Excelsa #1',
                'flavor_notes' => ['Jackfruit Aroma', 'Sweet Tart', 'Oolong Tea'],
                'roaster_note' => 'Edisi perdana dengan aroma nangka matang yang kuat dan manis-asam tropis yang bersih dan panjang.',
                'roaster_verifier' => 'Head Roaster Kopi Anom',
                'scores' => [
                    'Aroma' => 4.7,
                    'Acidity' => 4.3,
                    'Sweetness' => 4.4,
                    'Body' => 3.9,
                    'Clean Finish' => 4.5,
                ],
                'timeline' => [
                    [
                        'step' => '01',
                        'date' => '25 Agu 2026',
                        'title' => '01. Panen 100% Petik Merah',
                        'desc' => 'Panen selektif ceri excelsa matang dari pohon tua di Poncokusumo.',
                        'stats' => ['Kemanisan Ceri: 22,5° Brix', 'Sortir Manual: 99% Lolos', 'PIC: Pak Tarman'],
                        'image' => 'https://images.unsplash.com/photo-1610632380989-680fe40816c6?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Panen ceri Excelsa #1',
                    ],
                    [
                        'step' => '02',
                        'date' => '26 Agu – 12 Sep 2026 (17 Hari)',
                        'title' => '02. Penjemuran Para-Para Bersih',
                        'desc' => 'Penjemuran di atas para-para bersih beratap UV hingga kadar air optimal.',
                        'stats' => ['Durasi Jemur: 17 Hari', 'Suhu Rata-rata: 30°C', 'Kadar Air Akhir: 11,2%'],
                        'image' => 'https://images.unsplash.com/photo-1447933601403-0c6688de566e?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Penjemuran para-para Excelsa #1',
                    ],
                    [
                        'step' => '03',
                        'date' => '18 Sep 2026 • 10:00 WIB',
                        'title' => '03. Sangrai Micro-Batch & Uji Rasa',
                        'desc' => 'Disangrai pada profil Light-to-Medium agar aroma buah tropis tetap menonjol.',
                        'stats' => ['Profil: Light-Medium', 'First Crack: 08m 20s', 'Suhu Drop: 202°C'],
                        'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=800&q=80',
                        'image_alt' => 'Sangrai micro-batch Excelsa #1',
                    ],
                    [
                        'step' => '04',
                        'date' => '19 Sep 2026 • 14:00 WIB',
                        'title' => '04. Pengemasan Kedap & Distribusi',
                        'desc' => 'Seluruh 30 pouch edisi pertama telah habis terjual dan tersalurkan kepada pelanggan.',
                        'stats' => ['Total Produksi: 30 Pouch', 'Proteksi: One-Way Valve', 'Status: Terkirim 100%'],
                        'image' => '/images/excelsa.jpeg',
                        'image_alt' => 'Kemasan arsip Excelsa #1',
                    ],
                ],
            ],
        ];
    }

    public function getBatchByCode(string $code): ?array
    {
        $batches = $this->getBatches();
        $code = strtoupper(trim($code));

        return $batches[$code] ?? null;
    }

    public function getNavLinks(): array
    {
        return [
            ['label' => 'Beranda', 'href' => url('/'), 'active' => false],
            ['label' => 'Katalog & Racik', 'href' => url('/#katalog'), 'active' => false],
            ['label' => 'Cara Seduh', 'href' => url('/#seduh'), 'active' => false],
            ['label' => 'Lacak Batch', 'href' => url('/batch'), 'active' => true],
        ];
    }

    public function getQuickPickBatches(): array
    {
        return array_filter($this->getBatches(), fn (array $b): bool => ! empty($b['quick_pick']));
    }

    public function getActiveListBatches(): array
    {
        return array_filter($this->getBatches(), fn (array $b): bool => ! empty($b['is_active']));
    }

    public function getArchiveListBatches(): array
    {
        return array_filter($this->getBatches(), fn (array $b): bool => ! empty($b['is_archived']));
    }

    public function getAdminWhatsapp(): string
    {
        return '62895410668039';
    }

    public function getPageData(?string $requestedCode = null): array
    {
        $batches = $this->getBatches();
        if ($batches === []) {
            $batches = $this->getDefaultBatches();
        }

        $defaultCode = array_key_exists('ANOM-04-ARG', $batches)
            ? 'ANOM-04-ARG'
            : (string) array_key_first($batches);

        $code = strtoupper(trim((string) ($requestedCode ?? $defaultCode)));
        $activeCode = array_key_exists($code, $batches) ? $code : $defaultCode;
        $initialBatch = $batches[$activeCode];

        return [
            'batches' => $batches,
            'requestedCode' => $code,
            'activeCode' => $activeCode,
            'initialBatch' => $initialBatch,
            'navLinks' => $this->getNavLinks(),
            'quickPickBatches' => $this->getQuickPickBatches(),
            'activeListBatches' => $this->getActiveListBatches(),
            'archiveListBatches' => $this->getArchiveListBatches(),
            'shippingCost' => 10000,
            'adminWhatsapp' => $this->getAdminWhatsapp(),
        ];
    }
}
