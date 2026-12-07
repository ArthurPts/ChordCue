<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Taruh file ini di database/seeders/ChordcueSeeder.php
 * Taruh file lirik gabungan di database/seeders/lyrics/dummy-lirik.txt
 *
 * Format file (satu file, semua lagu):
 *   [Lirik "Judul Lagu"]
 *   [Verse 1]
 *   baris lirik
 *   [Chorus]
 *   baris lirik
 *   [Lirik "Judul Lagu Berikutnya"]
 *   ...
 *
 * - Blok lirik dipasangkan dengan daftar $daftarLagu BERDASARKAN URUTAN (blok ke-1 = lagu ke-1, dst).
 *   Kalau judul di header berbeda dengan judul di daftar, muncul peringatan (tetap diproses).
 * - Baris kosong diabaikan, CRLF/BOM/kurung tutup yang hilang (mis. "[Verse 1") ditangani.
 * - Section berulang tulis lengkap tiap kali muncul.
 *
 * Jalankan: php artisan db:seed --class=ChordcueSeeder
 */
class ChordcueSeeder extends Seeder
{
    public function run(): void
    {
        $waktuSekarang = now();

        // ---- Admin (pemilik semua lagu) ----
        $idAdmin = DB::table('users')->where('username', 'admin')->value('id');
        if (!$idAdmin) {
            $idAdmin = DB::table('users')->insertGetId([
                'username'   => 'admin',
                'email'      => 'admin@chordcue.test',
                'password'   => Hash::make('password'),
                'role'       => 'admin',
                'song_limit' => 100,
                'created_at' => $waktuSekarang,
                'updated_at' => $waktuSekarang,
            ]);
        }

        // ---- Daftar lagu ----
        // [slug, judul, artis, [kategori nama => tipe]]
        $daftarLagu = [
            ['sempurna', 'Sempurna', 'Andra and the Backbone', ['Pop Rock' => 'genre', 'Romantis' => 'mood', 'Indonesia' => 'location']],
            ['sesi-potret', 'Sesi Potret', 'Ari Lesmana', ['Pop' => 'genre', 'Sendu' => 'mood', 'Indonesia' => 'location']],
            ['kota-ini-tak-sama-tanpamu', 'Kota Ini Tak Sama Tanpamu', 'Nadhif Basalamah', ['Pop' => 'genre', 'Sendu' => 'mood', 'Indonesia' => 'location']],
            ['cantik', 'Cantik', 'Kahitna', ['Pop' => 'genre', 'Romantis' => 'mood', 'Indonesia' => 'location']],
            ['serana', 'Serana', 'For Revenge', ['Pop Rock' => 'genre', 'Sendu' => 'mood', 'Indonesia' => 'location']],
            ['cincin', 'Cincin', 'Hindia', ['Indie Pop' => 'genre', 'Romantis' => 'mood', 'Indonesia' => 'location']],
            ['celengan-rindu', 'Celengan Rindu', 'Fiersa Besari', ['Folk' => 'genre', 'Sendu' => 'mood', 'Indonesia' => 'location']],
            ['akad', 'Akad', 'Payung Teduh', ['Folk' => 'genre', 'Romantis' => 'mood', 'Indonesia' => 'location']],
            ['doremi', 'Doremi', 'Budi Doremi', ['Pop' => 'genre', 'Romantis' => 'mood', 'Indonesia' => 'location']],
            ['everything-u-are', 'Everything U Are', 'Hindia', ['Indie Pop' => 'genre', 'Romantis' => 'mood', 'Indonesia' => 'location']],
            ['i-still-love-you', 'I Still Love You', 'The Overtunes', ['Pop' => 'genre', 'Romantis' => 'mood', 'Indonesia' => 'location']],
            ['one-thing', 'One Thing', 'One Direction', ['Pop' => 'genre', 'Ceria' => 'mood', 'Barat' => 'location']],
            ['what-makes-you-beautiful', 'What Makes You Beautiful', 'One Direction', ['Pop' => 'genre', 'Ceria' => 'mood', 'Barat' => 'location']],
            ['perfect', 'Perfect', 'Ed Sheeran', ['Pop' => 'genre', 'Romantis' => 'mood', 'Barat' => 'location']],
            ['24k-magic', '24K Magic', 'Bruno Mars', ['Funk Pop' => 'genre', 'Ceria' => 'mood', 'Barat' => 'location']],
        ];

        $pathBerkasLirik = database_path('seeders/lyrics/dummy-lirik.txt');
        $daftarBlokLirik = is_file($pathBerkasLirik) ? $this->parseCombined(file_get_contents($pathBerkasLirik)) : [];
        if (!$daftarBlokLirik) {
            $this->command?->warn('dummy-lirik.txt tidak ditemukan / kosong, lagu dibuat tanpa lirik.');
        }

        foreach ($daftarLagu as $indeksLagu => [$slugLagu, $judulLagu, $namaArtis, $petaKategori]) {
            // artist
            $idArtis = DB::table('artists')->where('name', $namaArtis)->value('id')
                ?? DB::table('artists')->insertGetId(['name' => $namaArtis]);

            // skip kalau lagu sudah ada
            $apakahSudahAda = DB::table('songs')->where('title', $judulLagu)->where('artist_id', $idArtis)->exists();
            if ($apakahSudahAda) {
                $this->command?->warn("Skip (sudah ada): $judulLagu");
                continue;
            }

            $idLagu = DB::table('songs')->insertGetId([
                'user_id'    => $idAdmin,
                'title'      => $judulLagu,
                'artist_id'  => $idArtis,
                'visibility' => 'public',
                'created_at' => $waktuSekarang,
                'updated_at' => $waktuSekarang,
            ]);

            // categories
            foreach ($petaKategori as $namaKategori => $tipeKategori) {
                $idKategori = DB::table('categories')->where('name', $namaKategori)->value('id')
                    ?? DB::table('categories')->insertGetId(['name' => $namaKategori, 'type' => $tipeKategori]);
                DB::table('category_song')->insertOrIgnore(['category_id' => $idKategori, 'song_id' => $idLagu]);
            }

            // lyrics
            $blokLirik = $daftarBlokLirik[$indeksLagu] ?? null;
            if (!$blokLirik) {
                $this->command?->warn("Blok lirik ke-" . ($indeksLagu + 1) . " tidak ada: $judulLagu");
                continue;
            }
            if ($this->norm($blokLirik['title']) !== $this->norm($judulLagu)) {
                $this->command?->warn("Header lirik \"{$blokLirik['title']}\" dipasangkan dengan \"$judulLagu\" (cek urutan!)");
            }
            $this->seedLyrics($idLagu, $blokLirik['sections']);
            $this->command?->info("OK: $judulLagu");
        }
    }

    private function norm(string $teksMasukan): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($teksMasukan));
    }

    /** Pecah file gabungan menjadi blok per lagu. */
    private function parseCombined(string $teksGabungan): array
    {
        $teksGabungan = preg_replace('/^\xEF\xBB\xBF/', '', $teksGabungan);
        $daftarBlokLirik = [];
        $indeksBlokAktif = null;   // index blok aktif
        $indeksSectionAktif = null;   // index section aktif

        foreach (preg_split('/\R/u', $teksGabungan) as $barisMentah) {
            $barisLirik = trim($barisMentah);
            if ($barisLirik === '') {
                continue;
            }
            if ($barisLirik[0] === '[') {
                $labelHeader = trim(rtrim(substr($barisLirik, 1), ']'));
                if (stripos($labelHeader, 'Lirik') === 0) {
                    $judulLagu = trim(preg_replace('/^Lirik\s*/iu', '', $labelHeader), " \t\"'\u{201C}\u{201D}");
                    $daftarBlokLirik[] = ['title' => $judulLagu, 'sections' => []];
                    $indeksBlokAktif = count($daftarBlokLirik) - 1;
                    $indeksSectionAktif = null;
                } elseif ($indeksBlokAktif !== null) {
                    $daftarBlokLirik[$indeksBlokAktif]['sections'][] = ['name' => $labelHeader, 'lines' => []];
                    $indeksSectionAktif = count($daftarBlokLirik[$indeksBlokAktif]['sections']) - 1;
                }
                continue;
            }
            if ($indeksBlokAktif === null) {
                continue;
            }
            if ($indeksSectionAktif === null) {
                $daftarBlokLirik[$indeksBlokAktif]['sections'][] = ['name' => 'Verse', 'lines' => []];
                $indeksSectionAktif = 0;
            }
            $daftarBlokLirik[$indeksBlokAktif]['sections'][$indeksSectionAktif]['lines'][] = $barisLirik;
        }
        return $daftarBlokLirik;
    }

    private function seedLyrics(int $idLagu, array $daftarSection): void
    {
        foreach ($daftarSection as $indeksSection => $itemSection) {
            $idSection = DB::table('song_sections')->insertGetId([
                'song_id'  => $idLagu,
                'name'     => $itemSection['name'],
                'sequence' => $indeksSection + 1,
            ]);
            $daftarBarisInsert = [];
            foreach ($itemSection['lines'] as $indeksBaris => $isiBaris) {
                $daftarBarisInsert[] = [
                    'song_section_id' => $idSection,
                    'line_number'     => $indeksBaris + 1,
                    'content'         => $isiBaris,
                ];
            }
            if ($daftarBarisInsert) {
                DB::table('lyric_lines')->insert($daftarBarisInsert);
            }
        }
    }
}
