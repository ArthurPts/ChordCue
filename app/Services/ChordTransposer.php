<?php

namespace App\Services;

/**
 * Layanan algoritma musik untuk menggeser nada dasar chord (transpose)
 * dan mengekstrak nada akar chord.
 *
 * Mengacu pada spesifikasi sistem §7.5 dan §5.11.
 *
 * Fungsi ini digunakan pada:
 * - SongTimelineController::show (GET /songs/{lagu}/timeline?transpose=N)
 */
class ChordTransposer
{
    /**
     * Skala kromatik dengan notasi sharp (#).
     *
     * @var array<int, string>
     */
    private array $tanggaNadaKres = [
        0  => 'C',
        1  => 'C#',
        2  => 'D',
        3  => 'D#',
        4  => 'E',
        5  => 'F',
        6  => 'F#',
        7  => 'G',
        8  => 'G#',
        9  => 'A',
        10 => 'A#',
        11 => 'B',
    ];

    /**
     * Skala kromatik dengan notasi flat (b).
     *
     * @var array<int, string>
     */
    private array $tanggaNadaMol = [
        0  => 'C',
        1  => 'Db',
        2  => 'D',
        3  => 'Eb',
        4  => 'E',
        5  => 'F',
        6  => 'Gb',
        7  => 'G',
        8  => 'Ab',
        9  => 'A',
        10 => 'Bb',
        11 => 'B',
    ];

    /**
     * Pemetaan nama nada ke indeks semitone (0-11).
     *
     * @var array<string, int>
     */
    private array $petaIndeksNada = [
        'C'  => 0,  'B#' => 0,
        'C#' => 1,  'Db' => 1,
        'D'  => 2,
        'D#' => 3,  'Eb' => 3,
        'E'  => 4,  'Fb' => 4,
        'F'  => 5,  'E#' => 5,
        'F#' => 6,  'Gb' => 6,
        'G'  => 7,
        'G#' => 8,  'Ab' => 8,
        'A'  => 9,
        'A#' => 10, 'Bb' => 10,
        'B'  => 11, 'Cb' => 11,
    ];

    /**
     * Menggeser nada chord sejumlah semitone (-11 sampai +11).
     *
     * Contoh:
     * - transpose('C', 2)    => 'D'
     * - transpose('Am', 3)   => 'Cm'
     * - transpose('Bb', 2)   => 'C'
     * - transpose('F#m7', 1) => 'Gm7'
     * - transpose('G/B', -2) => 'F/A'
     *
     * @param string $namaChord Nama chord (mis. 'Am', 'F#m7/C#')
     * @param int $jumlahSemitone Jumlah langkah semitone (-11 sampai +11)
     * @return string Nama chord hasil transpose
     */
    public function transpose(string $namaChord, int $jumlahSemitone): string
    {
        $namaBersih = trim($namaChord);
        if ($namaBersih === '' || $jumlahSemitone === 0) {
            return $namaBersih;
        }

        $hasilUrai = $this->parseChord($namaBersih);
        if ($hasilUrai === null) {
            // Jika nama tidak dapat diurai, kembalikan apa adanya (§7.5 no. 5)
            return $namaBersih;
        }

        $nadaDasarTranspose = $this->shiftNote($hasilUrai['root'], $jumlahSemitone);

        $hasilAkhir = $nadaDasarTranspose . $hasilUrai['suffix'];

        if ($hasilUrai['bass'] !== null) {
            $nadaBasTranspose = $this->shiftNote($hasilUrai['bass'], $jumlahSemitone);
            $hasilAkhir .= '/' . $nadaBasTranspose;
        }

        return $hasilAkhir;
    }

    /**
     * Mengekstrak nada akar (root note) dari nama chord.
     * Nada bass pada slash chord diabaikan (§5.11).
     *
     * Contoh:
     * - extractRoot('F#m7') => 'F#'
     * - extractRoot('G/B')  => 'G'
     * - extractRoot('Bb')   => 'Bb'
     *
     * Fungsi ini digunakan pada:
     * - Pengujian unit MusicServicesTest (disiapkan untuk fitur filter nada dasar)
     *
     * @param string $namaChord
     * @return string|null Nada akar (A-G dengan aksidental opsional) atau null jika tidak dapat diurai
     */
    public function extractRoot(string $namaChord): ?string
    {
        $hasilUrai = $this->parseChord(trim($namaChord));
        if ($hasilUrai === null) {
            return null;
        }

        return $hasilUrai['root'];
    }

    /**
     * Mengurai string nama chord menjadi komponen struktur musik.
     *
     * @param string $namaChord
     * @return array{root: string, suffix: string, bass: string|null}|null
     */
    public function parseChord(string $namaChord): ?array
    {
        if ($namaChord === '') {
            return null;
        }

        // Cek pemisah bass slash chord '/'
        $daftarBagianChord = explode('/', $namaChord, 2);
        $chordUtama = $daftarBagianChord[0];
        $bagianBas = isset($daftarBagianChord[1]) && trim($daftarBagianChord[1]) !== '' ? trim($daftarBagianChord[1]) : null;

        // Cocokkan nada akar: Huruf A-G diikuti opsional # atau b
        if (!preg_match('/^([A-G][#b]?)(.*)$/', $chordUtama, $hasilCocok)) {
            return null;
        }

        $nadaDasar = $hasilCocok[1];
        $akhiranChord = $hasilCocok[2];

        // Validasi bass jika ada
        $nadaBas = null;
        if ($bagianBas !== null) {
            if (!preg_match('/^([A-G][#b]?)$/', $bagianBas, $cocokBas)) {
                return null;
            }
            $nadaBas = $cocokBas[1];
        }

        return [
            'root'   => $nadaDasar,
            'suffix' => $akhiranChord,
            'bass'   => $nadaBas,
        ];
    }

    /**
     * Menggeser satu nada spesifik sejumlah semitone.
     *
     * @param string $nada Nama nada tunggal (mis. 'C', 'F#', 'Bb')
     * @param int $jumlahSemitone Jumlah semitone
     * @return string
     */
    private function shiftNote(string $nada, int $jumlahSemitone): string
    {
        if (!isset($this->petaIndeksNada[$nada])) {
            return $nada;
        }

        $indeksSaatIni = $this->petaIndeksNada[$nada];

        // Normalisasi pergeseran semitone dalam modular 12
        $indeksBaru = ($indeksSaatIni + ($jumlahSemitone % 12) + 12) % 12;

        // Memakai flat scale jika nada asal memakai 'b', selain itu sharp scale (§7.5 no. 3)
        $pakaiMol = str_contains($nada, 'b');
        $tanggaNada = $pakaiMol ? $this->tanggaNadaMol : $this->tanggaNadaKres;

        return $tanggaNada[$indeksBaru];
    }
}

