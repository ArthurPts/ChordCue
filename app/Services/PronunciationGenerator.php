<?php

namespace App\Services;

/**
 * Layanan algoritma pembentuk teks pengucapan chord (PronunciationGenerator).
 * Mengonversi notasi simbolik chord menjadi teks pelafalan Bahasa Indonesia
 * berdasarkan seluruh aturan di config/pronunciation.php (tanpa kata hard-coded).
 *
 * Fungsi ini digunakan pada:
 * - SongTimelineController::show (GET /songs/{lagu}/timeline?transpose=N)
 * - GenerateChordAudio::formatTextForTts (lapisan opsional tts_respelling)
 * - RegenerateChordPronunciationCommand::handle
 * - Pembuatan chord otomatis saat transpose
 */
class PronunciationGenerator
{
    /**
     * @param array<string, mixed>|null $configKustom Override konfigurasi kustom (opsional, untuk testing)
     */
    public function __construct(private ?array $configKustom = null)
    {
    }

    /**
     * Menghasilkan teks pengucapan chord sesuai aturan config/pronunciation.php.
     *
     * Contoh (konfigurasi bawaan):
     * - generate('C#')       => 'Cis'
     * - generate('Bb')       => 'Bes'
     * - generate('A#')       => 'A is'
     * - generate('Ab')       => 'A es'
     * - generate('E#')       => 'E is'
     * - generate('Eb')       => 'E es'
     * - generate('F#m7')     => 'Fis minor tujuh'
     * - generate('Cmaj7')    => 'C mayor tujuh'
     * - generate('F#m7b5')   => 'Fis minor tujuh mol lima'
     * - generate('Cmaj7#11') => 'C mayor tujuh kres sebelas'
     * - generate('C#/D')     => 'Cis on D'
     * - generate('G/Bb')     => 'G on Bes'
     *
     * Fungsi ini digunakan pada:
     * - SongTimelineController::show (GET /songs/{lagu}/timeline?transpose=N)
     * - Pengujian unit PronunciationGeneratorTest & MusicServicesTest
     *
     * @param string $namaChord Nama chord (mis. 'A', 'F#m7', 'G/Bb')
     * @return string Kalimat pengucapan chord
     */
    public function generate(string $namaChord): string
    {
        $teksBersih = trim($namaChord);
        if ($teksBersih === '') {
            return '';
        }

        $configAktif = $this->loadConfig();

        // 1. Cek pemisahan slash bass chord (contoh: 'C#/D', 'G/Bb', 'F#m7/C#')
        // Catatan: '6/9' bukan slash bass chord karena setelah '/' berupa angka, bukan nada [A-G]
        $chordUtama = $teksBersih;
        $bagianBas = null;

        if (preg_match('/^(.*?)\/([A-G][#b♯♭]?)$/u', $teksBersih, $cocokGarisMiring)) {
            $chordUtama = $cocokGarisMiring[1];
            $bagianBas = $cocokGarisMiring[2];
        }

        $daftarToken = [];

        // 2. Parse nada akar (root note) dan aksidental pada main chord
        if (preg_match('/^([A-G])([#b♯♭]?)(.*)$/u', $chordUtama, $cocokNadaDasar)) {
            $hurufNadaDasar = $cocokNadaDasar[1];
            $aksidentalNadaDasar = $cocokNadaDasar[2];
            $akhiranChord = $cocokNadaDasar[3];

            $daftarToken[] = $this->buildNoteToken($hurufNadaDasar, $aksidentalNadaDasar, $configAktif);

            // 3. Parse bagian suffix (kualitas, ekstensi, alterasi, angka)
            if (trim($akhiranChord) !== '') {
                $daftarTokenAkhiran = $this->tokenizeSuffix($akhiranChord, $configAktif);
                foreach ($daftarTokenAkhiran as $itemToken) {
                    $daftarToken[] = $itemToken;
                }
            }
        } else {
            // Jika format tidak diawali nada A-G standar, tokenisasi langsung sebagai suffix
            $daftarToken = $this->tokenizeSuffix($chordUtama, $configAktif);
        }

        // 4. Parse bagian bass note jika ada slash chord
        if ($bagianBas !== null) {
            $kataGarisMiring = isset($configAktif['slash']) && is_string($configAktif['slash'])
                ? trim($configAktif['slash'])
                : '';

            if ($kataGarisMiring !== '') {
                $daftarToken[] = $kataGarisMiring;
            }

            if (preg_match('/^([A-G])([#b♯♭]?)$/u', $bagianBas, $cocokBas)) {
                $hurufBas = $cocokBas[1];
                $aksidentalBas = $cocokBas[2];

                $daftarToken[] = $this->buildNoteToken($hurufBas, $aksidentalBas, $configAktif);
            } else {
                $daftarToken[] = $bagianBas;
            }
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $daftarToken)) ?? '');
    }

    /**
     * Menerapkan lapisan respelling fonetik opsional khusus untuk audio TTS.
     * Tidak dipanggil oleh generate() sehingga kolom chords.pronunciation tetap bersih.
     *
     * Fungsi ini digunakan pada:
     * - GenerateChordAudio::formatTextForTts
     * - Pengujian unit PronunciationGeneratorTest
     *
     * @param string $teksPelafalan Teks pengucapan yang tersimpan di database
     * @return string Teks yang siap dikirim ke edge-tts
     */
    public function applyTtsRespelling(string $teksPelafalan): string
    {
        $teksPelafalanBersih = trim($teksPelafalan);
        if ($teksPelafalanBersih === '') {
            return '';
        }

        $configAktif = $this->loadConfig();
        $apakahAktif = (bool) ($configAktif['tts_respelling_enabled'] ?? false);
        $petaEjaanUlang = $configAktif['tts_respelling'] ?? [];

        if (!$apakahAktif || !is_array($petaEjaanUlang) || count($petaEjaanUlang) === 0) {
            return $teksPelafalanBersih;
        }

        // Urutkan kata kunci dari yang terpanjang lebih dulu agar tidak saling menimpa
        uksort($petaEjaanUlang, function (string $kataA, string $kataB): int {
            return mb_strlen($kataB, 'UTF-8') <=> mb_strlen($kataA, 'UTF-8');
        });

        $teksHasil = $teksPelafalanBersih;
        foreach ($petaEjaanUlang as $kataAsal => $kataPengganti) {
            if (!is_string($kataAsal) || !is_string($kataPengganti) || $kataAsal === '') {
                continue;
            }

            $polaRegex = '/(?<!\p{L})' . preg_quote($kataAsal, '/') . '(?!\p{L})/iu';
            $hasilGanti = preg_replace($polaRegex, $kataPengganti, $teksHasil);
            if ($hasilGanti !== null) {
                $teksHasil = $hasilGanti;
            }
        }

        return trim(preg_replace('/\s+/u', ' ', $teksHasil) ?? '');
    }

    /**
     * Membentuk satu token nama nada (root atau bass) beserta aksidentalnya.
     * Contoh: ('C', '#') -> 'Cis', ('E', 'b') -> 'Es' (atau 'Ees' jika irregular flats nonaktif).
     *
     * Fungsi ini digunakan pada:
     * - PronunciationGenerator::generate
     *
     * @param string $hurufNada Huruf nada alami (A-G)
     * @param string $tandaAksidental Simbol aksidental ('', '#', '♯', 'b', '♭')
     * @param array<string, mixed> $configAktif Konfigurasi terpadu
     * @return string Token nama nada tunggal
     */
    private function buildNoteToken(string $hurufNada, string $tandaAksidental, array $configAktif): string
    {
        $petaNada = isset($configAktif['notes']) && is_array($configAktif['notes'])
            ? $configAktif['notes']
            : [];
        $petaAksidental = isset($configAktif['accidentals']) && is_array($configAktif['accidentals'])
            ? $configAktif['accidentals']
            : [];
        $daftarNadaSpasi = isset($configAktif['spaced_accidental_notes']) && is_array($configAktif['spaced_accidental_notes'])
            ? $configAktif['spaced_accidental_notes']
            : [];
        $pakaiMolKhusus = (bool) ($configAktif['use_irregular_flats'] ?? false);
        $daftarMolKhusus = isset($configAktif['irregular_flats']) && is_array($configAktif['irregular_flats'])
            ? $configAktif['irregular_flats']
            : [];

        $nadaTerucap = $petaNada[$hurufNada] ?? $hurufNada;

        if ($tandaAksidental === '') {
            return $nadaTerucap;
        }

        $apakahAksidentalMol = ($tandaAksidental === 'b' || $tandaAksidental === '♭');
        if ($apakahAksidentalMol && $pakaiMolKhusus && isset($daftarMolKhusus[$hurufNada])) {
            return (string) $daftarMolKhusus[$hurufNada];
        }

        $akhiranAksidental = $petaAksidental[$tandaAksidental] ?? $tandaAksidental;

        if (in_array($hurufNada, $daftarNadaSpasi, true)) {
            return $nadaTerucap . ' ' . $akhiranAksidental;
        }

        return $nadaTerucap . $akhiranAksidental;
    }

    /**
     * Memecah suffix chord menjadi token pengucapan menggunakan greedy longest-match,
     * aturan aksidental suffix, aturan minus setelah angka, dan konversi angka.
     *
     * Fungsi ini digunakan pada:
     * - PronunciationGenerator::generate
     *
     * @param string $akhiranChord Bagian setelah nada akar dan aksidental akar
     * @param array<string, mixed> $configAktif Konfigurasi terpadu
     * @return array<int, string>
     */
    private function tokenizeSuffix(string $akhiranChord, array $configAktif): array
    {
        // Bersihkan tanda kurung pengelompokan menjadi spasi
        $akhiranBersih = trim(str_replace(['(', ')', '[', ']'], ' ', $akhiranChord));

        $petaAngkaTerpisah = $this->getSortedSplitNumbersMap($configAktif);
        $simbolMultiKarakter = $this->getSortedSymbolsByLength($configAktif, true);
        $simbolSatuKarakter = $this->getSortedSymbolsByLength($configAktif, false);
        $aksidentalAkhiran = $this->getActiveSuffixAccidentals($configAktif);

        $daftarToken = [];
        $posisiKursor = 0;
        $panjangAkhiran = mb_strlen($akhiranBersih, 'UTF-8');
        $apakahTokenSebelumnyaAngka = false;

        while ($posisiKursor < $panjangAkhiran) {
            $karakter = mb_substr($akhiranBersih, $posisiKursor, 1, 'UTF-8');

            // Lewati spasi tanpa mengubah status apakahTokenSebelumnyaAngka (untuk kasus seperti C7(-5))
            if ($karakter === ' ') {
                $posisiKursor++;
                continue;
            }

            // 1. Cek angka majemuk khusus seperti '6/9' dan '69'
            $cocokAngkaTerpisah = false;
            foreach ($petaAngkaTerpisah as $polaRegex => $daftarBagianAngka) {
                $teksPola = (string) $polaRegex;
                $panjangPola = mb_strlen($teksPola, 'UTF-8');
                if (mb_substr($akhiranBersih, $posisiKursor, $panjangPola, 'UTF-8') === $teksPola) {
                    foreach ($daftarBagianAngka as $itemBagianAngka) {
                        $daftarTokenAngka = $this->formatNumberTokens((string) $itemBagianAngka, $configAktif);
                        foreach ($daftarTokenAngka as $tokenAngka) {
                            $daftarToken[] = $tokenAngka;
                        }
                    }
                    $posisiKursor += $panjangPola;
                    $apakahTokenSebelumnyaAngka = true;
                    $cocokAngkaTerpisah = true;
                    break;
                }
            }

            if ($cocokAngkaTerpisah) {
                continue;
            }

            // 2. Greedy longest-match untuk simbol multi-karakter (mis. half-dim, major, minor, omit, maj, min, sus)
            $cocokSimbolMulti = false;
            foreach ($simbolMultiKarakter as $simbol => $kataUcap) {
                $panjangSimbol = mb_strlen($simbol, 'UTF-8');
                if (mb_substr($akhiranBersih, $posisiKursor, $panjangSimbol, 'UTF-8') === $simbol) {
                    $daftarToken[] = $kataUcap;
                    $posisiKursor += $panjangSimbol;
                    $apakahTokenSebelumnyaAngka = false;
                    $cocokSimbolMulti = true;
                    break;
                }
            }

            if ($cocokSimbolMulti) {
                continue;
            }

            // 3. Aturan khusus tanda minus '-': langsung setelah angka berarti flat (mol), selain itu minor
            if ($karakter === '-' && $apakahTokenSebelumnyaAngka) {
                $kataMol = $aksidentalAkhiran['b'] ?? $aksidentalAkhiran['♭'] ?? '-';
                $daftarToken[] = $kataMol;
                $posisiKursor++;
                $apakahTokenSebelumnyaAngka = false;
                continue;
            }

            // 4. Aksidental di dalam suffix ('#', '♯', 'b', '♭') memakai peta suffix_accidentals
            if (isset($aksidentalAkhiran[$karakter])) {
                $daftarToken[] = $aksidentalAkhiran[$karakter];
                $posisiKursor++;
                $apakahTokenSebelumnyaAngka = false;
                continue;
            }

            // 5. Simbol satu karakter (mis. 'M', 'Δ', 'm', '-', 'o', '°', 'ø', '+')
            if (isset($simbolSatuKarakter[$karakter])) {
                $daftarToken[] = $simbolSatuKarakter[$karakter];
                $posisiKursor++;
                $apakahTokenSebelumnyaAngka = false;
                continue;
            }

            // 6. Rangkaian digit angka (ekstensi seperti 2, 4, 5, 6, 7, 9, 11, 13)
            if (ctype_digit($karakter)) {
                $deretAngka = '';
                while ($posisiKursor < $panjangAkhiran) {
                    $karakterBerikutnya = mb_substr($akhiranBersih, $posisiKursor, 1, 'UTF-8');
                    if (!ctype_digit($karakterBerikutnya)) {
                        break;
                    }
                    $deretAngka .= $karakterBerikutnya;
                    $posisiKursor++;
                }

                $daftarTokenAngka = $this->formatNumberTokens($deretAngka, $configAktif);
                foreach ($daftarTokenAngka as $tokenAngka) {
                    $daftarToken[] = $tokenAngka;
                }
                $apakahTokenSebelumnyaAngka = true;
                continue;
            }

            // 7. Karakter tidak dikenal dipertahankan sebagai token sendiri
            $daftarToken[] = $karakter;
            $posisiKursor++;
            $apakahTokenSebelumnyaAngka = false;
        }

        return $daftarToken;
    }

    /**
     * Mengonversi rangkaian digit menjadi kata bilangan Indonesia atau digit mentah
     * sesuai flag numbers_as_words dan tabel numbers di konfigurasi.
     *
     * Fungsi ini digunakan pada:
     * - PronunciationGenerator::tokenizeSuffix
     *
     * @param string $deretAngka Rangkaian karakter angka (mis. '7', '11', '13', '25')
     * @param array<string, mixed> $configAktif Konfigurasi terpadu
     * @return array<int, string>
     */
    private function formatNumberTokens(string $deretAngka, array $configAktif): array
    {
        $apakahAngkaSebagaiKata = (bool) ($configAktif['numbers_as_words'] ?? true);
        if (!$apakahAngkaSebagaiKata) {
            return [$deretAngka];
        }

        $petaAngka = isset($configAktif['numbers']) && is_array($configAktif['numbers'])
            ? $configAktif['numbers']
            : [];

        // Prioritaskan kecocokan angka penuh (mis. '11' -> 'sebelas', '13' -> 'tiga belas')
        if (isset($petaAngka[$deretAngka])) {
            return [(string) $petaAngka[$deretAngka]];
        }

        // Fallback per digit untuk angka multi-digit yang belum ada di tabel
        $daftarTokenDigit = [];
        $panjangDeretAngka = strlen($deretAngka);
        for ($indeks = 0; $indeks < $panjangDeretAngka; $indeks++) {
            $angkaTunggal = $deretAngka[$indeks];
            $daftarTokenDigit[] = isset($petaAngka[$angkaTunggal])
                ? (string) $petaAngka[$angkaTunggal]
                : $angkaTunggal;
        }

        return $daftarTokenDigit;
    }

    /**
     * Mengambil pemetaan split_numbers terurut dari kunci terpanjang lebih dulu.
     *
     * Fungsi ini digunakan pada:
     * - PronunciationGenerator::tokenizeSuffix
     *
     * @param array<string, mixed> $configAktif
     * @return array<int|string, array<int, string>>
     */
    private function getSortedSplitNumbersMap(array $configAktif): array
    {
        $petaMentah = isset($configAktif['split_numbers']) && is_array($configAktif['split_numbers'])
            ? $configAktif['split_numbers']
            : [];

        $petaTersaring = [];
        foreach ($petaMentah as $kunci => $daftarBagian) {
            $teksKunci = (string) $kunci;
            if ($teksKunci !== '' && is_array($daftarBagian)) {
                $petaTersaring[$teksKunci] = $daftarBagian;
            }
        }

        uksort($petaTersaring, function (int|string $kataA, int|string $kataB): int {
            return mb_strlen((string) $kataB, 'UTF-8') <=> mb_strlen((string) $kataA, 'UTF-8');
        });

        return $petaTersaring;
    }

    /**
     * Mengambil pemetaan simbol (multi-karakter atau satu-karakter) terurut dari terpanjang.
     *
     * Fungsi ini digunakan pada:
     * - PronunciationGenerator::tokenizeSuffix
     *
     * @param array<string, mixed> $configAktif
     * @param bool $hanyaMultiKarakter True untuk panjang >= 2, false untuk panjang === 1
     * @return array<string, string>
     */
    private function getSortedSymbolsByLength(array $configAktif, bool $hanyaMultiKarakter): array
    {
        $daftarSimbol = isset($configAktif['symbols']) && is_array($configAktif['symbols'])
            ? $configAktif['symbols']
            : [];

        $petaTersaring = [];
        foreach ($daftarSimbol as $simbol => $kataUcap) {
            $kunciSimbol = (string) $simbol;
            $panjangKunciSimbol = mb_strlen($kunciSimbol, 'UTF-8');

            if ($hanyaMultiKarakter && $panjangKunciSimbol >= 2) {
                $petaTersaring[$kunciSimbol] = (string) $kataUcap;
            } elseif (!$hanyaMultiKarakter && $panjangKunciSimbol === 1) {
                $petaTersaring[$kunciSimbol] = (string) $kataUcap;
            }
        }

        uksort($petaTersaring, function (string $kataA, string $kataB): int {
            return mb_strlen($kataB, 'UTF-8') <=> mb_strlen($kataA, 'UTF-8');
        });

        return $petaTersaring;
    }

    /**
     * Mengambil peta aksidental suffix sesuai nilai suffix_accidental_style yang aktif.
     *
     * Fungsi ini digunakan pada:
     * - PronunciationGenerator::tokenizeSuffix
     *
     * @param array<string, mixed> $configAktif
     * @return array<string, string>
     */
    private function getActiveSuffixAccidentals(array $configAktif): array
    {
        $petaGaya = isset($configAktif['suffix_accidentals']) && is_array($configAktif['suffix_accidentals'])
            ? $configAktif['suffix_accidentals']
            : [];
        $gayaTerpilih = isset($configAktif['suffix_accidental_style']) && is_string($configAktif['suffix_accidental_style'])
            ? $configAktif['suffix_accidental_style']
            : 'indonesian';

        if (isset($petaGaya[$gayaTerpilih]) && is_array($petaGaya[$gayaTerpilih])) {
            return $petaGaya[$gayaTerpilih];
        }

        return [];
    }

    /**
     * Memuat konfigurasi dasar dari config helper atau file config/pronunciation.php,
     * lalu menimpanya dengan override konstruktor jika diberikan (untuk testing).
     *
     * Fungsi ini digunakan pada:
     * - PronunciationGenerator::generate
     * - PronunciationGenerator::applyTtsRespelling
     *
     * @return array<string, mixed>
     */
    private function loadConfig(): array
    {
        $configDasar = [];

        if (function_exists('config')) {
            try {
                $configAplikasi = config('pronunciation');
                if (is_array($configAplikasi)) {
                    $configDasar = $configAplikasi;
                }
            } catch (\Throwable) {
                // Abaikan jika kontainer config Laravel belum diboot
            }
        }

        if ($configDasar === []) {
            $pathConfig = __DIR__ . '/../../config/pronunciation.php';
            if (file_exists($pathConfig)) {
                /** @var array<string, mixed> $aturanBerkas */
                $aturanBerkas = require $pathConfig;
                $configDasar = $aturanBerkas;
            }
        }

        if ($this->configKustom !== null) {
            return array_merge($configDasar, $this->configKustom);
        }

        return $configDasar;
    }
}
