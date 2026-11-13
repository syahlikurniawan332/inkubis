<?php

namespace Database\Seeders;

use App\Models\InkubisStage;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'superadmin@inkubis.test'],
            [
                'name' => 'Super Admin Inkubis',
                'password' => bcrypt('SuperAdmin2026!'),
                'role' => 'super_admin',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin01@example.com'],
            [
                'name' => 'Admin 01',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'tenant01@example.com'],
            [
                'name' => 'Tenant 01',
                'password' => bcrypt('password'),
                'role' => 'tenant',
            ]
        );

        $stages = [
            [
                'tahapan_inkubasi' => 'Pra-Kewirausahaan',
                'deskripsi' => 'Tahap awal untuk mengembangkan ide bisnis.',
            ],
            [
                'tahapan_inkubasi' => 'Pra-Inkubasi',
                'deskripsi' => 'Tahap awal untuk Seleksi Calon Tenant.',
            ],
            [
                'tahapan_inkubasi' => 'Masa-Inkubasi',
                'deskripsi' => 'Tahap Klasikal dan Pembinaan Tenant.',
            ],
            [
                'tahapan_inkubasi' => 'Pasca-Inkubasi',
                'deskripsi' => 'Tahap Monitoring dan Pelepasan menjadi Alumni Tenant.',
            ],
        ];

        foreach ($stages as $stage) {
            InkubisStage::updateOrCreate(
                ['tahapan_inkubasi' => $stage['tahapan_inkubasi']],
                ['deskripsi' => $stage['deskripsi']]
            );
        }

        $this->call(InkubisDemoSeeder::class);
    }
}
