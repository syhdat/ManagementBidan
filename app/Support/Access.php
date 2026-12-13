<?php

namespace App\Support;

/**
 * Daftar modul & aksi untuk permission berbasis hak akses (spatie/laravel-permission).
 * Nama permission: "{modul}.{aksi}", mis. "patients.create".
 */
class Access
{
    public const MODULES = [
        'patients' => 'Data Pasien',
        'general_exams' => 'Pemeriksaan Umum',
        'anc' => 'Pemeriksaan Kehamilan (ANC)',
        'deliveries' => 'Persalinan',
        'postnatal' => 'Nifas',
        'family_planning' => 'Keluarga Berencana',
        'babies' => 'Data Bayi',
        'baby_checkups' => 'Pemeriksaan Bayi',
        'immunizations' => 'Imunisasi',
        'growth' => 'Tumbuh Kembang',
        'medical_records' => 'Rekam Medis',
        'appointments' => 'Jadwal & Antrean',
        'medicines' => 'Data Obat',
        'medicine_stock' => 'Stok & Mutasi Obat',
        'transactions' => 'Transaksi & Pembayaran',
        'tariffs' => 'Tarif & Kategori Pelayanan',
        'reports' => 'Laporan',
        'users' => 'Manajemen User & Role',
        'settings' => 'Pengaturan Sistem',
        'audit' => 'Audit Log',
    ];

    public const ACTIONS = ['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus'];

    public const CLINICAL = ['general_exams', 'anc', 'deliveries', 'postnatal', 'family_planning', 'babies', 'baby_checkups', 'immunizations', 'growth'];

    public static function all(): array
    {
        $out = [];
        foreach (array_keys(self::MODULES) as $m) {
            foreach (array_keys(self::ACTIONS) as $a) {
                $out[] = "$m.$a";
            }
        }

        return $out;
    }

    /** Peta role bawaan sesuai SRS bagian 10. Super Admin lolos semua via Gate::before. */
    public static function defaultRoles(): array
    {
        $crud = fn (array $modules, array $actions = ['view', 'create', 'update']) => collect($modules)
            ->flatMap(fn ($m) => array_map(fn ($a) => "$m.$a", $actions))->all();

        return [
            'Super Admin' => [],
            'Bidan' => array_merge(
                $crud(['patients']),
                $crud(self::CLINICAL),
                $crud(['medical_records'], ['view']),
                $crud(['appointments'], ['view', 'update']),
                $crud(['medicines'], ['view']),
                $crud(['reports'], ['view']),
            ),
            'Admin/Resepsionis' => array_merge(
                $crud(['patients']),
                $crud(['appointments'], ['view', 'create', 'update', 'delete']),
                $crud(['transactions']),
                $crud(['tariffs'], ['view']),
                $crud(['babies'], ['view']),
                $crud(['medicines'], ['view']),
                $crud(['reports'], ['view']),
            ),
            'Petugas Farmasi' => array_merge(
                $crud(['medicines'], ['view', 'create', 'update', 'delete']),
                $crud(['medicine_stock'], ['view', 'create', 'update', 'delete']),
                $crud(['reports'], ['view']),
            ),
        ];
    }

    public static function can(string $module, string $action = 'view'): bool
    {
        return (bool) auth()->user()?->can("$module.$action");
    }
}
