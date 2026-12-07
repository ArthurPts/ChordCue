<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class DummyChordPlacementSeeder extends Seeder
{
    /**
     * Mengisi data dummy `chord_placements` dan memperbarui `default_key` lagu target
     * dengan mengeksekusi script SQL pada database/seeders/sql/dummy_chord_placements.sql.
     *
     * Fungsi ini digunakan pada:
     * - DatabaseSeeder::run()
     * - Perintah artisan: php artisan db:seed --class=DummyChordPlacementSeeder
     */
    public function run(): void
    {
        $pathBerkasSql = database_path('seeders/sql/dummy_chord_placements.sql');

        if (! File::exists($pathBerkasSql)) {
            throw new RuntimeException("File SQL dummy chord placement tidak ditemukan: {$pathBerkasSql}");
        }

        $isiSql = File::get($pathBerkasSql);
        $namaDriver = DB::connection()->getDriverName();

        if ($namaDriver === 'sqlite') {
            $isiSql = str_replace(['START TRANSACTION;', 'COMMIT;'], '', $isiSql);
        }

        DB::unprepared($isiSql);

        $this->command?->info('OK: Dummy chord_placements untuk Sempurna & Dummy Waltz berhasil dijalankan.');
    }
}

