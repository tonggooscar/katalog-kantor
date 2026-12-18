<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama kategori divalidasi unik di FormRequest; unique index menutup
     * celah duplikasi saat dua request berjalan bersamaan.
     */
    public function up(): void
    {
        $duplicates = DB::table('categories')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Tidak dapat membuat unique index: nama kategori duplikat ditemukan -> '.$duplicates->implode(', ').
                '. Bersihkan atau ubah nama duplikat terlebih dahulu.'
            );
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['name']);
        });
    }
};
