<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Supplier;
use App\Models\Vaccine;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'UMUM' => ['Pemeriksaan Umum', [['Konsultasi & pemeriksaan umum', 35000], ['Cek tekanan darah', 10000], ['Perawatan luka', 50000]]],
            'ANC' => ['Pemeriksaan Kehamilan', [['Pemeriksaan ANC', 50000], ['Tes kehamilan (PP test)', 20000], ['Cek Hb', 25000]]],
            'PERSALINAN' => ['Persalinan', [['Persalinan normal', 1500000], ['Perawatan bayi baru lahir', 150000], ['Rawat inap per hari', 200000]]],
            'NIFAS' => ['Nifas', [['Kunjungan nifas', 40000], ['Konseling menyusui', 25000]]],
            'KB' => ['Keluarga Berencana', [['KB suntik 1 bulan', 25000], ['KB suntik 3 bulan', 30000], ['KB pil (1 siklus)', 15000], ['Pemasangan implan', 350000], ['Pemasangan IUD', 300000], ['Pelepasan implan/IUD', 150000]]],
            'BAYI' => ['Bayi & Anak', [['Pemeriksaan bayi/balita', 30000], ['Imunisasi', 20000], ['Pemantauan tumbuh kembang', 20000]]],
        ];

        foreach ($categories as $code => [$name, $services]) {
            $cat = ServiceCategory::updateOrCreate(['code' => $code], ['name' => $name]);
            foreach ($services as $i => [$svc, $price]) {
                Service::updateOrCreate(
                    ['code' => $code.'-'.str_pad($i + 1, 2, '0', STR_PAD_LEFT)],
                    ['service_category_id' => $cat->id, 'name' => $svc, 'price' => $price, 'is_active' => true],
                );
            }
        }

        // Jadwal imunisasi dasar (acuan program imunisasi nasional, dapat disesuaikan bidan)
        $vaccines = [
            ['Hepatitis B (HB-0)', 0, 1], ['BCG', 1, 1], ['Polio tetes (OPV)', 1, 4],
            ['DPT-HB-Hib', 2, 3], ['PCV', 2, 3], ['Rotavirus', 2, 3], ['Polio suntik (IPV)', 4, 2],
            ['Campak-Rubela (MR)', 9, 2], ['JE (Japanese Encephalitis)', 10, 1],
        ];
        foreach ($vaccines as [$name, $age, $doses]) {
            Vaccine::updateOrCreate(['name' => $name], ['recommended_age_months' => $age, 'total_doses' => $doses]);
        }

        foreach (['Vitamin & Suplemen', 'Analgesik & Antipiretik', 'Antibiotik', 'Uterotonika', 'Kontrasepsi', 'Bahan Habis Pakai', 'Vaksin'] as $c) {
            MedicineCategory::firstOrCreate(['name' => $c]);
        }

        Supplier::firstOrCreate(['name' => 'PT Kimia Farma Trading & Distribution'], ['phone' => '021-0000000']);
        Supplier::firstOrCreate(['name' => 'Apotek Sehat Sentosa'], ['phone' => '0812-0000-0000']);
    }
}
