<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $promos = [
            [
                'code' => 'NGOPIMALANG',
                'title' => 'Promo Kopi Malang',
                'discount_amount' => 15000,
                'type' => Voucher::TYPE_PROMO,
                'user_id' => null,
                'is_used' => false,
                'used_at' => null,
                'expires_at' => null,
            ],
            [
                'code' => 'ANOMHEMAT',
                'title' => 'Diskon Perkenalan',
                'discount_amount' => 10000,
                'type' => Voucher::TYPE_PROMO,
                'user_id' => null,
                'is_used' => false,
                'used_at' => null,
                'expires_at' => null,
            ],
        ];

        foreach ($promos as $promo) {
            Voucher::updateOrCreate(
                ['code' => $promo['code']],
                $promo
            );
        }
    }
}
