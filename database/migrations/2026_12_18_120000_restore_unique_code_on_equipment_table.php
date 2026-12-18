<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode peralatan adalah identitas unik, termasuk untuk data yang sudah
     * di-soft delete. Index biasa dari migration sebelumnya dikembalikan
     * menjadi unique index agar database ikut menjamin keunikan.
     */
    public function up(): void
    {
        $duplicates = DB::table('equipment')
            ->select('code')
            ->groupBy('code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('code');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Tidak dapat membuat unique index: kode duplikat ditemukan -> '.$duplicates->implode(', ').
                '. Bersihkan atau ubah kode duplikat terlebih dahulu.'
            );
        }

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropIndex(['code']);
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->index('code');
        });
    }
};
