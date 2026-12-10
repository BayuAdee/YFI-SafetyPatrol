<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $departments = [
            'Produksi',
            'Maintenance',
            'Quality',
            'PPIC',
            'HRGA',
            'Engineering',
        ];

        foreach ($departments as $dept) {
            DB::table('departments')->updateOrInsert(['name' => $dept]);
        }

        $areas = [
            'PARKIR MOBIL DEPAN, GARDU PLN',
            'TAPPING BELAKANG',
            'PLANT 2 BAGIAN DEPAN',
            'FORMING AREA DEPAN',
            'GUDANG OLI DAN FORMING AREA BELAKANG',
        ];

        foreach ($areas as $area) {
            DB::table('areas')->updateOrInsert(['name' => $area]);
        }

        $now = now();

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@yahata.co.id'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $this->call([
            ContohSeeder::class,
        ]);
    }
}
