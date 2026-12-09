<?php

namespace App\Services;

/**
 * Layanan kalkulasi grid birama berlapis per baris lirik untuk Editor Beat (§7.2).
 * Seluruh penomoran beat tetap bersifat global (mulai dari 1) dan tidak bergantung pada offset audio.
 */
class BeatGridBuilder
{
    /**
     * Menghitung nomor bar global (1-indexed) yang memuat suatu nomor beat global.
     *
     * Fungsi ini digunakan pada:
     * - BeatGridBuilder::buildForSections()
     */
    public function barOfBeat(int $nomorBeat, int $beatPerBar): int
    {
        $beatPerBarAman = max(1, $beatPerBar);

        return (int) ceil($nomorBeat / $beatPerBarAman);
    }

    /**
     * Menyusun struktur bar dan sel beat untuk seluruh baris lirik lagu sesuai spesifikasi §7.2.
     *
     * Fungsi ini digunakan pada:
     * - SongController::editorBeat() (GET /songs/{lagu}/editor/beat)
     * - tests/Feature/BeatEditorTest.php
     *
     * @param  array<int, array<string, mixed>>  $dataSection
     * @return array<int, array<string, mixed>> Map [lineId => struktur grid baris]
     */
    public function buildForSections(array $dataSection, int $beatPerBar): array
    {
        $beatPerBarAman = max(1, $beatPerBar);
        $barTertinggiTerpakai = 0;
        $petaGridBaris = [];

        foreach ($dataSection as $itemSection) {
            foreach ($itemSection['lines'] as $itemBaris) {
                $penempatanPerBeat = [];

                foreach ($itemBaris['placements'] as $itemPenempatan) {
                    if ($itemPenempatan['start_beat'] !== null) {
                        $angkaBeat = (int) $itemPenempatan['start_beat'];
                        $penempatanPerBeat[$angkaBeat] = $itemPenempatan;
                    }
                }

                if (count($penempatanPerBeat) > 0) {
                    $daftarKunciBeat = array_keys($penempatanPerBeat);
                    $beatMinimum = min($daftarKunciBeat);
                    $beatMaksimum = max($daftarKunciBeat);
                    $barAwal = $this->barOfBeat($beatMinimum, $beatPerBarAman);
                    $barAkhirTerpakai = $this->barOfBeat($beatMaksimum, $beatPerBarAman);
                } else {
                    $barAwal = $barTertinggiTerpakai + 1;
                    $barAkhirTerpakai = $barAwal - 1;
                }

                $daftarBar = [];
                $barAkhirTampil = $barAkhirTerpakai + 1;

                for ($barGlobal = $barAwal; $barGlobal <= $barAkhirTampil; $barGlobal++) {
                    $barLokal = $barGlobal - $barAwal + 1;
                    $daftarBeat = [];

                    for ($beatDalamBar = 1; $beatDalamBar <= $beatPerBarAman; $beatDalamBar++) {
                        $beatGlobal = ($barGlobal - 1) * $beatPerBarAman + $beatDalamBar;
                        $daftarBeat[] = [
                            'beat_global' => $beatGlobal,
                            'beat_in_bar' => $beatDalamBar,
                            'is_downbeat' => $beatDalamBar === 1,
                            'placement'   => $penempatanPerBeat[$beatGlobal] ?? null,
                        ];
                    }

                    $daftarBar[] = [
                        'bar_global'        => $barGlobal,
                        'bar_lokal'         => $barLokal,
                        'is_empty_trailing' => $barGlobal === $barAkhirTampil,
                        'beats'             => $daftarBeat,
                    ];
                }

                if ($barAkhirTerpakai > $barTertinggiTerpakai) {
                    $barTertinggiTerpakai = $barAkhirTerpakai;
                }

                $petaGridBaris[(int) $itemBaris['id']] = [
                    'bar_awal'           => $barAwal,
                    'bar_akhir_terpakai' => $barAkhirTerpakai,
                    'bars'               => $daftarBar,
                ];
            }
        }

        return $petaGridBaris;
    }
}
