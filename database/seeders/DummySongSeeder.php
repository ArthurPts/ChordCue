<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Lagu dummy fiktif (BUKAN lagu asli) dengan lirik placeholder buatan sendiri.
 * Berguna untuk menguji variasi BPM, key, time signature, visibility, dan pemilik lagu.
 * Chord belum dipasang (chord_placements kosong).
 */
class DummySongSeeder extends Seeder
{
    public function run(): void
    {
        $waktuSekarang = now();

        // [judul, artis, owner, key, bpm, num, den, visibility, [kategori]]
        $daftarLagu = [
            ['Contoh Lagu Pagi', 'Band Contoh', 'budi', 'G', 96, 4, 4, 'public', ['Pop', 'Ceria', 'Indonesia']],
            ['Contoh Lagu Hujan', 'Solois Contoh', 'sari', 'Am', 68, 4, 4, 'public', ['Ballad', 'Sendu', 'Indonesia']],
            ['Dummy Waltz', 'Duo Dummy', 'andi', 'C', 90, 3, 4, 'public', ['Folk', 'Santai', 'Barat']],
            ['Dummy Rock Anthem', 'Band Contoh', 'dewi', 'E', 132, 4, 4, 'public', ['Rock', 'Semangat', 'Barat']],
            ['Dummy Reggae Sore', 'Solois Contoh', 'rudi', 'D', 78, 4, 4, 'private', ['Reggae', 'Santai', 'Indonesia']],
            ['Dummy Jazz Malam', 'Duo Dummy', 'maya', 'F', 104, 4, 4, 'public', ['Jazz', 'Romantis', 'Barat']],
            ['Contoh Lagu Galau', 'Band Contoh', 'fajar', 'Em', 72, 6, 8, 'private', ['Pop Rock', 'Galau', 'Indonesia']],
            ['Dummy Acoustic Draft', 'Solois Contoh', 'lina', 'D', 84, 4, 4, 'private', ['Acoustic', 'Santai', 'Barat']],
        ];

        // Struktur section + jumlah baris placeholder
        $strukturSection = [
            ['Intro', 2], ['Verse 1', 4], ['Chorus', 4], ['Verse 2', 4], ['Chorus', 4], ['Bridge', 3], ['Outro', 2],
        ];

        foreach ($daftarLagu as [$judulLagu, $namaArtis, $namaPemilik, $kunciDasar, $nilaiBpm, $pembilangBar, $penyebutBar, $visibilitasLagu, $daftarNamaKategori]) {
            $idPengguna = DB::table('users')->where('username', $namaPemilik)->value('id');
            $idArtis = DB::table('artists')->where('name', $namaArtis)->value('id');
            if (!$idPengguna || !$idArtis) {
                $this->command?->warn("Lewati $judulLagu (jalankan UserSeeder & ArtistSeeder dulu)");
                continue;
            }
            if (DB::table('songs')->where('title', $judulLagu)->where('artist_id', $idArtis)->exists()) {
                continue;
            }

            $idLagu = DB::table('songs')->insertGetId([
                'user_id'                    => $idPengguna,
                'title'                      => $judulLagu,
                'artist_id'                  => $idArtis,
                'default_key'                => $kunciDasar,
                'bpm'                        => $nilaiBpm,
                'time_signature_numerator'   => $pembilangBar,
                'time_signature_denominator' => $penyebutBar,
                'visibility'                 => $visibilitasLagu,
                'created_at'                 => $waktuSekarang,
                'updated_at'                 => $waktuSekarang,
            ]);

            foreach ($daftarNamaKategori as $namaKategori) {
                $idKategori = DB::table('categories')->where('name', $namaKategori)->value('id');
                if ($idKategori) {
                    DB::table('category_song')->insertOrIgnore(['category_id' => $idKategori, 'song_id' => $idLagu]);
                }
            }

            foreach ($strukturSection as $indeksSection => [$namaSection, $jumlahBaris]) {
                $idSection = DB::table('song_sections')->insertGetId([
                    'song_id'  => $idLagu,
                    'name'     => $namaSection,
                    'sequence' => $indeksSection + 1,
                ]);
                $daftarBaris = [];
                for ($nomorBaris = 1; $nomorBaris <= $jumlahBaris; $nomorBaris++) {
                    $daftarBaris[] = [
                        'song_section_id' => $idSection,
                        'line_number'     => $nomorBaris,
                        'content'         => "Contoh baris lirik $nomorBaris ($namaSection)",
                    ];
                }
                DB::table('lyric_lines')->insert($daftarBaris);
            }
            $this->command?->info("OK (dummy): $judulLagu");
        }
    }
}
