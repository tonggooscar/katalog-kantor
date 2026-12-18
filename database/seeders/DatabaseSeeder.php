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
        // Akun Admin
        User::create([
            'name' => 'Admin Kantor',
            'email' => 'admin@kantor.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Akun Viewer
        User::create([
            'name' => 'Staff Viewer',
            'email' => 'viewer@kantor.com',
            'password' => Hash::make('password'),
            'role' => 'viewer',
        ]);

        // Data Kategori Awal
        $categories = [
            'Elektronik & Komputer',
            'Furnitur Kantor',
            'Alat Tulis Kantor (ATK)',
            'Jaringan & Komunikasi',

            ];
        foreach ($categories as $cat) {
            Category::create(['name' => $cat]);
        }
    }
}
