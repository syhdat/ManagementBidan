<?php

namespace Database\Seeders;

use App\Models\AncVisit;
use App\Models\Appointment;
use App\Models\Baby;
use App\Models\BabyCheckup;
use App\Models\Delivery;
use App\Models\FamilyPlanningVisit;
use App\Models\GeneralExamination;
use App\Models\Immunization;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineTransaction;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PostnatalVisit;
use App\Models\Pregnancy;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vaccine;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh (fiktif) agar dashboard, laporan dan grafik dapat dicoba.
 * Semua nama, NIK dan nomor telepon dibuat acak oleh Faker.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Patient::exists()) {
            return;
        }

        activity()->disableLogging();
        $faker = Faker::create('id_ID');
        $faker->seed(2026);
        $midwife = User::where('email', 'bidan@bidan.test')->first();
        $today = now()->startOfDay();

        // --- Obat & stok awal (lewat mutasi masuk agar riwayat lengkap) ---
        $cat = MedicineCategory::pluck('id', 'name');
        $supplier = Supplier::first();
        $meds = [
            ['TTD-01', 'Tablet tambah darah (Fe)', 'Vitamin & Suplemen', 'tablet', 300, 500, 400, 50, 400],
            ['ASF-01', 'Asam folat 400 mcg', 'Vitamin & Suplemen', 'tablet', 200, 400, 300, 50, 300],
            ['KAL-01', 'Kalsium laktat 500 mg', 'Vitamin & Suplemen', 'tablet', 250, 500, 18, 40, 200],
            ['PCT-01', 'Parasetamol 500 mg', 'Analgesik & Antipiretik', 'tablet', 150, 300, 250, 50, 500],
            ['AMX-01', 'Amoksisilin 500 mg', 'Antibiotik', 'kapsul', 400, 800, 12, 30, 150],
            ['OKS-01', 'Oksitosin 10 IU', 'Uterotonika', 'ampul', 8000, 15000, 25, 10, 60],
            ['DMP-01', 'Depo medroksiprogesteron 150 mg', 'Kontrasepsi', 'vial', 12000, 30000, 30, 10, 45],
            ['CYC-01', 'Suntik KB 1 bulan', 'Kontrasepsi', 'vial', 10000, 25000, 6, 10, 20],
            ['PIL-01', 'Pil KB kombinasi', 'Kontrasepsi', 'strip', 5000, 15000, 40, 10, 60],
            ['VTK-01', 'Vitamin K1 injeksi', 'Vaksin', 'ampul', 6000, 12000, 20, 10, 30],
            ['SRG-01', 'Spuit 3 cc', 'Bahan Habis Pakai', 'pcs', 1500, 3000, 150, 50, 300],
            ['KAS-01', 'Kasa steril', 'Bahan Habis Pakai', 'pcs', 2000, 4000, 80, 30, 120],
        ];
        foreach ($meds as $i => [$code, $name, $c, $unit, $buy, $sell, $stockTarget, $min, $initial]) {
            $m = Medicine::create([
                'code' => $code, 'name' => $name, 'medicine_category_id' => $cat[$c] ?? null,
                'supplier_id' => $supplier?->id, 'unit' => $unit, 'purchase_price' => $buy,
                'selling_price' => $sell, 'minimum_stock' => $min,
            ]);
            // Beberapa obat sengaja mendekati kedaluwarsa untuk demo notifikasi.
            $expiry = in_array($code, ['AMX-01', 'VTK-01', 'CYC-01']) ? $today->copy()->addDays(20 + $i * 3) : $today->copy()->addMonths(10 + $i);
            MedicineTransaction::create([
                'medicine_id' => $m->id, 'supplier_id' => $supplier?->id, 'type' => 'in', 'reason' => 'pembelian',
                'quantity' => $initial, 'unit_price' => $buy, 'transaction_date' => $today->copy()->subDays(75),
                'batch_number' => 'B'.$faker->numerify('#####'), 'expiry_date' => $expiry,
            ]);
            $use = $initial - $stockTarget;
            if ($use > 0) {
                MedicineTransaction::create([
                    'medicine_id' => $m->id, 'type' => 'out', 'reason' => 'pemakaian', 'quantity' => $use,
                    'unit_price' => $sell, 'transaction_date' => $today->copy()->subDays(rand(1, 40)),
                    'notes' => 'Pemakaian pelayanan (data awal)',
                ]);
            }
        }

        // --- Pasien ---
        $occupations = ['Ibu rumah tangga', 'Guru', 'Pedagang', 'Karyawan swasta', 'PNS', 'Wiraswasta', 'Perawat', 'Petani'];
        $patients = collect();
        for ($i = 0; $i < 48; $i++) {
            $created = $today->copy()->subDays($i < 9 ? rand(0, 25) : rand(30, 330));
            $p = new Patient([
                'nik' => '3273'.$faker->unique()->numerify('############'),
                'name' => $faker->firstNameFemale().' '.$faker->lastName(),
                'birth_place' => $faker->randomElement(['Bandung', 'Cimahi', 'Garut', 'Sumedang', 'Bogor', 'Tasikmalaya']),
                'birth_date' => $faker->dateTimeBetween('-40 years', '-19 years'),
                'gender' => 'P',
                'address' => $faker->streetAddress().', '.$faker->randomElement(['Kel. Cibeunying', 'Kel. Sukaluyu', 'Kel. Antapani', 'Kel. Arcamanik']).', Bandung',
                'phone' => '08'.$faker->numerify('##########'),
                'blood_type' => $faker->randomElement(['A', 'B', 'AB', 'O', 'O', '-']),
                'occupation' => $faker->randomElement($occupations),
                'family_name' => $faker->firstNameMale().' '.$faker->lastName(),
                'emergency_contact_name' => $faker->firstNameMale(),
                'emergency_contact_phone' => '08'.$faker->numerify('##########'),
            ]);
            $p->created_at = $created;
            $p->save();
            $patients->push($p);
        }

        // --- Kehamilan & ANC ---
        $presentations = ['Kepala', 'Kepala', 'Kepala', 'Sungsang', 'Belum teraba'];
        foreach ($patients->take(18) as $k => $p) {
            $lmp = $today->copy()->subDays(rand(60, 270));
            $preg = Pregnancy::create([
                'patient_id' => $p->id, 'gravida' => rand(1, 3), 'para' => rand(0, 2), 'abortus' => rand(0, 1) ? 0 : rand(0, 1),
                'lmp_date' => $lmp, 'risk_level' => $k % 7 === 0 ? 'tinggi' : 'rendah',
            ]);
            $visitDate = $lmp->copy()->addDays(rand(56, 70));
            while ($visitDate->lt($today)) {
                $ga = $lmp->diffInDays($visitDate);
                AncVisit::create([
                    'pregnancy_id' => $preg->id, 'midwife_id' => $midwife?->id, 'visit_date' => $visitDate,
                    'systolic' => rand(100, 130), 'diastolic' => rand(65, 85), 'weight' => 50 + $ga / 14 + rand(0, 8),
                    'fundal_height' => $ga > 140 ? round($ga / 7 - rand(0, 2), 1) : null,
                    'muac' => rand(235, 290) / 10, 'fetal_heart_rate' => $ga > 84 ? rand(125, 155) : null,
                    'fetal_presentation' => $ga > 196 ? $faker->randomElement($presentations) : 'Belum teraba',
                    'complaint' => $faker->randomElement(['Tidak ada keluhan', 'Mual di pagi hari', 'Pegal pinggang', 'Sering buang air kecil', 'Kaki bengkak ringan']),
                    'examination_result' => 'Keadaan umum baik, kesadaran compos mentis.',
                    'diagnosis' => 'G'.$preg->gravida.'P'.$preg->para.'A'.$preg->abortus.' hamil '.intdiv($ga, 7).' minggu, janin tunggal hidup',
                    'action' => 'Pemberian tablet Fe, KIE gizi seimbang dan tanda bahaya kehamilan',
                    'next_visit_date' => $visitDate->copy()->addDays($ga > 196 ? 14 : 28),
                ]);
                $visitDate->addDays($ga > 196 ? 14 : 28);
            }
        }

        // --- Persalinan, bayi, imunisasi, nifas ---
        $vaccines = Vaccine::orderBy('recommended_age_months')->get();
        foreach ($patients->slice(18, 8)->values() as $k => $p) {
            $deliveredAt = $today->copy()->subDays($k < 3 ? rand(1, 25) : rand(40, 300))->setTime(rand(0, 23), rand(0, 59));
            $preg = Pregnancy::create([
                'patient_id' => $p->id, 'gravida' => rand(1, 3), 'para' => 0, 'abortus' => 0,
                'lmp_date' => $deliveredAt->copy()->subDays(rand(266, 285)), 'status' => 'aktif',
            ]);
            $delivery = Delivery::create([
                'pregnancy_id' => $preg->id, 'patient_id' => $p->id, 'midwife_id' => $midwife?->id,
                'delivered_at' => $deliveredAt, 'delivery_type' => $k === 5 ? 'rujuk_sc' : 'spontan',
                'birth_attendant' => $midwife?->name, 'mother_condition' => 'Baik, perdarahan dalam batas normal',
                'baby_condition' => 'Lahir hidup, menangis kuat, gerak aktif', 'complications' => $k === 5 ? 'Partus lama, dirujuk ke RS' : 'Tidak ada',
                'medical_actions' => 'Manajemen aktif kala III, IMD 1 jam',
            ]);
            $gender = $faker->randomElement(['L', 'P']);
            $baby = Baby::create([
                'name' => 'By. Ny. '.explode(' ', $p->name)[0], 'mother_id' => $p->id, 'delivery_id' => $delivery->id,
                'birth_date' => $deliveredAt, 'gender' => $gender, 'birth_weight' => rand(2600, 3800),
                'birth_length' => rand(470, 520) / 10, 'head_circumference' => rand(320, 350) / 10,
                'birth_condition' => 'Sehat, APGAR 8/9',
            ]);
            // Pemeriksaan bayi bulanan -> otomatis mengisi tumbuh kembang
            $weight = $baby->birth_weight / 1000;
            $len = $baby->birth_length;
            for ($m = 1; $deliveredAt->copy()->addMonths($m)->lt($today); $m++) {
                $weight += $m < 4 ? 0.8 : 0.5;
                $len += $m < 4 ? 3.2 : 1.8;
                BabyCheckup::create([
                    'baby_id' => $baby->id, 'midwife_id' => $midwife?->id, 'checkup_date' => $deliveredAt->copy()->addMonths($m),
                    'weight' => round($weight + rand(-2, 2) / 10, 2), 'length' => round($len, 1),
                    'head_circumference' => round($baby->head_circumference + $m * 1.2, 1),
                    'health_condition' => 'Sehat', 'complaint' => null, 'notes' => 'Menyusu kuat, perkembangan sesuai usia',
                ]);
            }
            foreach ($vaccines as $v) {
                $due = $deliveredAt->copy()->addMonths($v->recommended_age_months)->startOfDay();
                $given = $due->lt($today->copy()->subDays(3));
                Immunization::create([
                    'baby_id' => $baby->id, 'vaccine_id' => $v->id, 'dose_number' => 1,
                    'scheduled_date' => $due, 'given_date' => $given ? $due : null,
                    'status' => $given ? 'diberikan' : 'terjadwal', 'administered_by' => $given ? $midwife?->id : null,
                ]);
            }
            foreach (['KF1' => 1, 'KF2' => 5, 'KF3' => 15] as $stage => $d) {
                $date = $deliveredAt->copy()->addDays($d);
                if ($date->gt($today)) {
                    break;
                }
                PostnatalVisit::create([
                    'patient_id' => $p->id, 'delivery_id' => $delivery->id, 'midwife_id' => $midwife?->id,
                    'visit_date' => $date, 'visit_stage' => $stage, 'systolic' => rand(105, 125), 'diastolic' => rand(70, 82),
                    'temperature' => 36.5, 'general_condition' => 'Baik', 'wound_condition' => 'Kering, tidak ada tanda infeksi',
                    'uterine_involution' => 'TFU sesuai masa nifas, kontraksi baik', 'bleeding' => $d < 7 ? 'Lokia rubra, normal' : 'Lokia serosa',
                    'breastfeeding_counseling' => true, 'counseling_notes' => 'Posisi dan perlekatan menyusui sudah benar',
                    'next_control_date' => $date->copy()->addDays(10),
                ]);
            }
        }

        // --- KB ---
        foreach ($patients->slice(26, 12)->values() as $k => $p) {
            $type = ['suntik_3_bulan', 'suntik_1_bulan', 'pil', 'implan', 'iud'][$k % 5];
            $date = $today->copy()->subDays(rand(5, 80));
            FamilyPlanningVisit::create([
                'patient_id' => $p->id, 'midwife_id' => $midwife?->id, 'contraception_type' => $type,
                'service_type' => $k % 3 ? 'kunjungan_ulang' : 'pemasangan', 'service_date' => $date,
                'next_control_date' => match ($type) {
                    'suntik_3_bulan' => $date->copy()->addDays(84), 'suntik_1_bulan', 'pil' => $date->copy()->addDays(28),
                    default => $date->copy()->addMonths(6)
                },
                'complaint' => $k % 4 === 0 ? 'Haid tidak teratur' : null,
                'side_effects' => $k % 4 === 0 ? 'Spotting ringan' : null,
            ]);
        }

        // --- Pemeriksaan umum ---
        for ($i = 0; $i < 40; $i++) {
            $p = $patients->random();
            GeneralExamination::create([
                'patient_id' => $p->id, 'midwife_id' => $midwife?->id, 'exam_date' => $today->copy()->subDays(rand(0, 170)),
                'complaint' => $faker->randomElement(['Demam 2 hari', 'Pusing', 'Batuk pilek', 'Nyeri perut bawah', 'Keputihan']),
                'systolic' => rand(100, 140), 'diastolic' => rand(65, 90), 'pulse' => rand(70, 100), 'respiration' => rand(16, 22),
                'temperature' => rand(363, 385) / 10, 'weight' => rand(45, 75),
                'examination_result' => 'Keadaan umum baik', 'diagnosis' => $faker->randomElement(['Febris', 'Cephalgia', 'ISPA', 'Dismenore', 'Fluor albus']),
                'action' => 'Pemberian obat simptomatik dan edukasi',
            ]);
        }

        // --- Jadwal & antrean hari ini, dan beberapa hari ke depan ---
        $cats = ServiceCategory::pluck('id', 'code');
        $statuses = ['completed', 'completed', 'completed', 'in_progress', 'waiting', 'waiting', 'waiting', 'scheduled', 'scheduled', 'scheduled', 'cancelled'];
        foreach ($statuses as $i => $status) {
            $at = $today->copy()->setTime(8, 0)->addMinutes($i * 30);
            Appointment::create([
                'patient_id' => $patients[$i]->id, 'service_category_id' => $cats[['ANC', 'UMUM', 'KB', 'BAYI', 'NIFAS'][$i % 5]] ?? null,
                'midwife_id' => $midwife?->id, 'scheduled_at' => $at, 'status' => $status,
                'queue_number' => in_array($status, ['completed', 'in_progress', 'waiting']) ? $i + 1 : null,
                'checked_in_at' => in_array($status, ['completed', 'in_progress', 'waiting']) ? $at->copy()->subMinutes(10) : null,
                'notes' => $status === 'cancelled' ? null : 'Kontrol rutin',
                'cancel_reason' => $status === 'cancelled' ? 'Pasien berhalangan' : null,
            ]);
        }
        for ($d = 1; $d <= 21; $d++) {
            foreach (range(1, rand(1, 4)) as $n) {
                Appointment::create([
                    'patient_id' => $patients->random()->id, 'service_category_id' => $cats->random(),
                    'midwife_id' => $midwife?->id, 'scheduled_at' => $today->copy()->addDays($d)->setTime(rand(8, 15), [0, 30][rand(0, 1)]),
                    'status' => 'scheduled', 'notes' => 'Kontrol',
                ]);
            }
        }

        // --- Transaksi & pembayaran 120 hari terakhir ---
        $services = Service::all();
        $sellable = Medicine::whereIn('code', ['TTD-01', 'PCT-01', 'ASF-01'])->get();
        for ($i = 0; $i < 140; $i++) {
            $date = $today->copy()->subDays((int) floor(pow(rand(0, 1000) / 1000, 1.6) * 120));
            $tx = Transaction::create(['patient_id' => $patients->random()->id, 'transaction_date' => $date, 'discount' => rand(0, 6) === 0 ? 5000 : 0]);
            $svc = $services->random();
            $tx->items()->create(['item_type' => 'service', 'service_id' => $svc->id, 'description' => $svc->name, 'quantity' => 1, 'unit_price' => $svc->price]);
            if (rand(0, 1)) {
                $med = $sellable->random();
                // stock_deducted: anggap obat sudah tercatat keluar di data awal
                $tx->items()->create(['item_type' => 'medicine', 'medicine_id' => $med->id, 'description' => $med->name, 'quantity' => rand(5, 10), 'unit_price' => $med->selling_price, 'stock_deducted' => true]);
            }
            $tx->refresh();
            if ($date->lt($today->copy()->subDays(2)) || rand(0, 3)) {
                Payment::create([
                    'transaction_id' => $tx->id, 'amount' => $tx->total, 'method' => rand(0, 2) ? 'tunai' : 'transfer',
                    'paid_at' => $date->copy()->setTime(rand(8, 16), rand(0, 59)),
                ]);
            }
        }

        activity()->enableLogging();
    }
}
