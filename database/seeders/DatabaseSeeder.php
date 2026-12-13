<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            MasterDataSeeder::class,
        ]);

        // Data contoh untuk demo/pengujian. Jangan jalankan di produksi.
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
