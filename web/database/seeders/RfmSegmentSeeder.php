<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 10 sel Matriks Strategi RFM. Rentang: Samidi, Suladi & Kusumaningsih (2023) Tabel 1.
 * Strategi: Robo dkk. (2024) Tabel 5. JANGAN diubah tanpa mengubah notebook.
 * `php artisan setia:sync` menimpa tabel ini dari metadata model aktif (isinya sama).
 */
class RfmSegmentSeeder extends Seeder
{
    public const SOURCE = 'Samidi, Suladi & Kusumaningsih (2023) Tabel 1; strategi: Robo dkk. (2024) Tabel 5';

    public function run(): void
    {
        $rows = [
            ['champions', 'Champions', 'Juara', 5, 5, 4, 5, 'pertahankan', 'Beri hadiah khusus, akses prioritas produk baru, program loyalitas eksklusif'],
            ['loyal_customers', 'Loyal Customers', 'Pelanggan Setia', 3, 4, 4, 5, 'pertahankan', 'Tawaran eksklusif, email personal, bundling produk, program referral'],
            ['potential_loyalists', 'Potential Loyalists', 'Calon Setia', 4, 5, 2, 3, 'kembangkan', 'Diskon pembelian berikutnya, konten edukasi produk, layanan proaktif'],
            ['promising', 'Promising', 'Menjanjikan', 4, 4, 1, 1, 'kembangkan', 'Promo pembelian kedua, upselling dan cross-selling'],
            ['new_customers', 'New Customers', 'Pelanggan Baru', 5, 5, 1, 1, 'kembangkan', 'Promo pembelian kedua, upselling dan cross-selling (mengikuti sel Promising)'],
            ['need_attention', 'Need Attention', 'Perlu Perhatian', 3, 3, 3, 3, 'ingatkan', 'Penawaran terbatas waktu, pengingat produk yang sering dibeli, survei kepuasan'],
            ['about_to_sleep', 'About to Sleep', 'Hampir Tidur', 3, 3, 1, 2, 'ingatkan', 'Diskon besar, kontak personal, email pengingat'],
            ['at_risk', 'At Risk', 'Berisiko', 1, 2, 3, 4, 'selamatkan', 'Survei alasan berhenti, tawaran untuk kembali, layanan khusus'],
            ['cant_lose_them', "Can't Lose Them", 'Jangan Sampai Hilang', 1, 2, 5, 5, 'selamatkan', 'Tawaran pembelian ulang eksklusif, pengingat produk favorit, layanan VIP'],
            ['hibernating', 'Hibernating', 'Tertidur', 1, 2, 1, 2, 'bangunkan', 'Penawaran menarik (diskon besar, bundling), kampanye email pengingat'],
        ];
        DB::table('ml_rfm_segments')->delete();
        foreach ($rows as $i => [$code, $en, $id, $r0, $r1, $f0, $f1, $group, $strategy]) {
            DB::table('ml_rfm_segments')->insert([
                'code' => $code, 'name_en' => $en, 'name_id' => $id, 'r_min' => $r0, 'r_max' => $r1,
                'fm_min' => $f0, 'fm_max' => $f1, 'action_group' => $group, 'strategy' => $strategy,
                'source' => self::SOURCE, 'sort_order' => $i + 1,
            ]);
        }
    }
}
