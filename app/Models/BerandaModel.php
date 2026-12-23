<?php

namespace App\Models;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BerandaModel
{
    public function getNavLinks(): array
    {
        return [
            ['label' => 'Beranda', 'href' => url('/'), 'active' => true],
            ['label' => 'Katalog & Racik', 'href' => '#katalog', 'active' => false],
            ['label' => 'Cara Seduh', 'href' => '#seduh', 'active' => false],
            ['label' => 'Lacak Batch', 'href' => url('/batch'), 'active' => false],
        ];
    }

    public function getHeroTrustItems(): array
    {
        return [
            '100% Petik Ceri Merah',
            '4 Varian & Custom Mix',
            'QR Lacak di Tiap Kemasan',
        ];
    }

    public function getThreeStages(): array
    {
        return [
            [
                'number' => '01',
                'overline' => '01 — PETIK MERAH & JEMUR PARA-PARA',
                'description' => 'Dipanen hanya saat ceri matang sempurna di satu desa di Malang, lalu dijemur di atas para-para bersih (bukan di tanah atau aspal). Bebas biji cacat dan bebas bau tanah.',
                'badge' => 'Sortir Petik Merah 100% • Kadar Air 11%-12%',
                'image' => asset('images/petikmerah.jpeg'),
                'image_alt' => 'Petani menyortir biji kopi petik merah di atas para-para',
                'reverse' => false,
                'has_qr' => false,
            ],
            [
                'number' => '02',
                'overline' => '02 — SANGRAI BATCH KECIL: NIKMAT TUBRUK MAUPUN BARISTA',
                'description' => 'Disangrai segar per batch untuk mengeluarkan manis alami kopi. Mau diseduh praktis sebagai Kopi Tubruk rumahan pakai sendok makan, atau diseduh presisi dengan alat Barista, rasanya tetap bersih dan kaya aroma.',
                'badge' => 'Fresh Micro-Batch • Nyaman untuk Tubruk & Manual Brew',
                'image' => asset('images/sangrai.jpeg'),
                'image_alt' => 'Proses pendinginan biji kopi yang baru disangrai di mesin roaster',
                'reverse' => true,
                'has_qr' => false,
            ],
            [
                'number' => '03',
                'overline' => '03 — KODE LACAK DI TIAP KEMASAN',
                'description' => 'Setiap bungkus Kopi Anom memiliki QR Code identitas batch. Scan langsung dari kemasan fisikmu untuk melihat siapa petaninya, kapan dipanen, dan kapan kopimu disangrai.',
                'badge' => 'Transparansi Fisik: QR Identitas Batch & Petani Malang',
                'image' => asset('images/section 3.jpeg'),
                'image_alt' => 'Kemasan Kopi Anom dengan QR code pelacak batch',
                'reverse' => false,
                'has_qr' => true,
            ],
        ];
    }

    public function getProducts(): array
    {
        if (Schema::hasTable('products')) {
            $records = Product::oldest('id')->get();

            if ($records->isNotEmpty()) {
                return $records->map(fn (Product $product): array => [
                    'id' => (Str::slug($product->name) ?: 'produk').'-'.$product->id,
                    'badge' => $product->category ?: '100% MURNI',
                    'name' => $product->name,
                    'description' => $product->description ?? '',
                    'notes' => $product->getFlavorNotes(),
                    'price' => (int) round((float) $product->price),
                    'weight' => '200g',
                    'image' => $product->getImageUrl(),
                    'default_grind' => 'Halus',
                ])->all();
            }
        }

        return $this->getDefaultProducts();
    }

    public function getDefaultProducts(): array
    {
        return [
            [
                'id' => 'robusta',
                'badge' => '100% MURNI',
                'name' => 'Robusta',
                'description' => 'Kopi robusta pilihan lereng Malang dengan body tebal, cokelat pekat, dan karakter kuat untuk tubruk maupun kopi susu.',
                'notes' => ['Dark Cocoa', 'Bold'],
                'price' => 65000,
                'weight' => '200g',
                'image' => asset('images/robusta.jpeg'),
                'default_grind' => 'Halus',
            ],
            [
                'id' => 'arabica',
                'badge' => '100% MURNI',
                'name' => 'Arabica',
                'description' => 'Kopi arabika dataran tinggi Malang dengan aroma gula aren, sentuhan citrus segar, dan aftertaste yang bersih.',
                'notes' => ['Brown Sugar', 'Citrus'],
                'price' => 85000,
                'weight' => '200g',
                'image' => asset('images/arabica.jpeg'),
                'default_grind' => 'Halus',
            ],
            [
                'id' => 'excelsa',
                'badge' => '100% MURNI',
                'name' => 'Excelsa #2',
                'description' => 'Varian excelsa khas lereng Malang dengan aroma nangka matang yang eksotis dan rasa manis-asam yang seimbang.',
                'notes' => ['Jackfruit Aroma', 'Sweet Tart'],
                'price' => 90000,
                'weight' => '200g',
                'image' => asset('images/exelsav2.jpeg'),
                'default_grind' => 'Halus',
            ],
            [
                'id' => 'wine',
                'badge' => '100% MURNI',
                'name' => 'Wine #2',
                'description' => 'Diproses lewat fermentasi panjang untuk menghasilkan aroma buah tropis yang kompleks dan sensasi red winey yang mewah.',
                'notes' => ['Red Winey', 'Tropical Fruit'],
                'price' => 115000,
                'weight' => '200g',
                'image' => asset('images/winev2.jpeg'),
                'default_grind' => 'Halus',
            ],
        ];
    }

    public function getGrindOptions(): array
    {
        return [
            'Biji Utuh',
            'Halus',
            'Kasar',
        ];
    }

    public function getBlendPresets(): array
    {
        return [
            ['arabica' => 80, 'label' => '80:20'],
            ['arabica' => 50, 'label' => '50:50'],
            ['arabica' => 30, 'label' => '30:70'],
        ];
    }

    public function getBrewingRituals(): array
    {
        return [
            [
                'saran' => 'SARAN KATALOG: PILIH GILING HALUS',
                'badge_top' => null,
                'image' => 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?auto=format&fit=crop&w=800&q=80',
                'image_alt' => 'Kopi Tubruk bersih dalam gelas kaca',
                'title' => '1. Kopi Tubruk Bersih (Tanpa Alat)',
                'description' => 'Serat biji petik merah kami padat dan segar. Cukup seduh 1,5 sendok makan dengan 200ml air panas (tunggu 1 menit setelah mendidih) lalu aduk. Dalam 4 menit, ampas otomatis turun rapat ke dasar gelas tanpa rasa sepat.',
                'best_pair' => 'Robusta & Custom Mix 50:50',
                'recommended_targets' => ['robusta', 'blend-50'],
                'cta' => '↑ Pilih Kopi Giling Halus di Atas',
                'cta_grind' => 'Halus',
                'dark' => false,
            ],
            [
                'saran' => 'SARAN KATALOG: PILIH GILING HALUS',
                'badge_top' => null,
                'image' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=800&q=80',
                'image_alt' => 'Es Kopi Susu sekelas kafe dengan gula aren',
                'title' => '2. Es Kopi Susu Sekelas Kafe',
                'description' => 'Tidak perlu mesin espresso mahal. Seduh pekat 2 sendok makan kopi dengan sedikit air panas (75ml), saring ampasnya, lalu tuang ke atas es batu, susu segar, dan gula aren. Cokelat pekatnya tetap nendang menembus susu.',
                'best_pair' => 'Custom Mix 30:70',
                'recommended_targets' => ['blend-30'],
                'cta' => '↑ Pilih Kopi untuk Kopi Susu di Atas',
                'cta_grind' => 'Halus',
                'dark' => false,
            ],
            [
                'saran' => 'SARAN KATALOG: PILIH GILING KASAR / BIJI UTUH',
                'badge_top' => 'TINGKAT LANJUT / BARISTA',
                'image' => 'https://images.unsplash.com/photo-1510591509098-f4fdc6d0ff04?auto=format&fit=crop&w=800&q=80',
                'image_alt' => 'Barista menyeduh kopi manual brew V60',
                'title' => '3. Eksplorasi Aroma Ala Barista',
                'description' => 'Untuk mengeluarkan ledakan aroma buah nangka matang dan sensasi red winey, seduh dengan rasio 1:15 (15g kopi : 225ml air suhu 92°C) pada V60, French Press, atau Japanese Iced tanpa gula.',
                'best_pair' => 'Arabica, Excelsa & Wine',
                'recommended_targets' => ['arabica', 'excelsa', 'wine'],
                'cta' => '↑ Pilih Kopi Eksotis di Atas',
                'cta_grind' => 'Biji Utuh',
                'dark' => true,
            ],
        ];
    }

    public function getShippingCost(): int
    {
        return 10000;
    }

    public function getMaxSlotPacks(): int
    {
        return 4;
    }

    public function getAdminWhatsapp(): string
    {
        return '62895410668039';
    }

    public function getAllData(): array
    {
        return [
            'navLinks' => $this->getNavLinks(),
            'heroTrustItems' => $this->getHeroTrustItems(),
            'threeStages' => $this->getThreeStages(),
            'products' => $this->getProducts(),
            'grindOptions' => $this->getGrindOptions(),
            'blendPresets' => $this->getBlendPresets(),
            'brewingRituals' => $this->getBrewingRituals(),
            'shippingCost' => $this->getShippingCost(),
            'maxSlotPacks' => $this->getMaxSlotPacks(),
            'adminWhatsapp' => $this->getAdminWhatsapp(),
        ];
    }
}
