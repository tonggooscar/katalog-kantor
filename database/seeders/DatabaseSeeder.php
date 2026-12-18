<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Admin (firstOrCreate agar seeder aman dijalankan ulang
        // tanpa menimpa password yang mungkin sudah diganti).
        User::firstOrCreate(
            ['email' => 'admin@kantor.com'],
            [
                'name' => 'Admin Kantor',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ],
        );

        // Akun Viewer
        User::firstOrCreate(
            ['email' => 'viewer@kantor.com'],
            [
                'name' => 'Staff Viewer',
                'password' => Hash::make('password'),
                'role' => 'viewer',
            ],
        );

        // Data Kategori Awal
        $categories = [
            'Elektronik & Komputer',
            'Furnitur Kantor',
            'Alat Tulis Kantor (ATK)',
            'Jaringan & Komunikasi',

        ];
        foreach ($categories as $cat) {
            Category::firstOrCreate(['name' => $cat]);
        }
    }
}
