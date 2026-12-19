<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode peralatan hanya wajib unik untuk data yang masih aktif.
     * Baris yang sudah di-soft-delete tidak boleh menghalangi pemakaian ulang
     * kode, tetapi duplikat antar data aktif tetap dijaga database.
     */
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropUnique(['code']);
        });

        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite' || $driver === 'pgsql') {
            DB::statement(
                'CREATE UNIQUE INDEX equipment_code_active_unique ON equipment (code) WHERE deleted_at IS NULL'
            );

            return;
        }

        // MySQL 8.0.13+ mendukung functional key part. Baris terhapus
        // menghasilkan NULL, dan NULL boleh berulang di unique index.
        DB::statement(
            'CREATE UNIQUE INDEX equipment_code_active_unique ON equipment ((CASE WHEN deleted_at IS NULL THEN code ELSE NULL END))'
        );
    }

    public function down(): void
    {
        $duplicates = DB::table('equipment')
            ->select('code')
            ->groupBy('code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('code');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Tidak dapat mengembalikan unique index global: kode duplikat ditemukan -> '.$duplicates->implode(', ').
                '. Hapus data terhapus yang memakai kode sama terlebih dahulu.'
            );
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('DROP INDEX equipment_code_active_unique ON equipment');
        } else {
            DB::statement('DROP INDEX equipment_code_active_unique');
        }

        Schema::table('equipment', function (Blueprint $table) {
            $table->unique('code');
        });
    }
};
