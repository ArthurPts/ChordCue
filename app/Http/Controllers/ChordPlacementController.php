<?php

namespace App\Http\Controllers;

use App\Models\ChordPlacement;
use App\Models\LyricLine;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Controller AJAX untuk mengelola penempatan chord (placement) pada baris lirik.
 * Menjamin keunikan atomik position/start_beat dan independensi antar editor (§5.4 & §7.3).
 */
class ChordPlacementController extends Controller
{
    /**
     * Menempatkan chord baru pada baris lirik dengan position atau start_beat.
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /lines/{baris}/placements (lines.placements.store)
     * - resources/views/songs/editor-simple.blade.php
     * - resources/views/songs/editor-beat.blade.php
     */
    public function store(Request $request, LyricLine $baris): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $baris->loadMissing('section.song');
        $laguInduk = $baris->section->song;
        Gate::authorize('update', $laguInduk);

        $inputTervalidasi = $request->validate([
            'chord_id'   => ['required', 'integer', 'exists:chords,id'],
            'position'   => ['nullable', 'integer', 'min:0'],
            'start_beat' => ['nullable', 'integer', 'min:1'],
            'force'      => ['sometimes', 'boolean'],
        ], [
            'chord_id.required'  => 'Chord wajib dipilih.',
            'chord_id.exists'    => 'Chord yang dipilih tidak valid.',
            'position.integer'   => 'Posisi huruf harus berupa angka bulat.',
            'position.min'       => 'Posisi huruf minimal 0.',
            'start_beat.integer' => 'Beat harus berupa angka bulat.',
            'start_beat.min'     => 'Beat minimal 1.',
        ]);

        $posisiKarakter = array_key_exists('position', $inputTervalidasi) && $inputTervalidasi['position'] !== null
            ? (int) $inputTervalidasi['position']
            : null;
        $beatAwal = array_key_exists('start_beat', $inputTervalidasi) && $inputTervalidasi['start_beat'] !== null
            ? (int) $inputTervalidasi['start_beat']
            : null;
        $paksaTimpa = (bool) ($inputTervalidasi['force'] ?? false);

        if ($posisiKarakter === null && $beatAwal === null) {
            return response()->json([
                'message' => 'Minimal satu koordinat (position atau start_beat) wajib diisi.',
                'errors'  => ['position' => ['Minimal satu koordinat wajib diisi.']],
            ], 422);
        }

        $panjangBaris = mb_strlen($baris->content, 'UTF-8');
        if ($posisiKarakter !== null && $posisiKarakter >= $panjangBaris) {
            return response()->json([
                'message' => 'Posisi huruf melebihi panjang teks baris lirik.',
                'errors'  => ['position' => ['Posisi huruf di luar panjang teks baris.']],
            ], 422);
        }

        // 2. Query Database
        $hasilTransaksi = DB::transaction(function () use ($laguInduk, $baris, $inputTervalidasi, $posisiKarakter, $beatAwal, $paksaTimpa) {
            Song::where('id', $laguInduk->id)->lockForUpdate()->first();

            $petaKonflik = [];

            if ($posisiKarakter !== null) {
                $konflikPosisi = ChordPlacement::where('lyric_line_id', $baris->id)
                    ->where('position', $posisiKarakter)
                    ->with('chord')
                    ->first();

                if ($konflikPosisi !== null) {
                    $petaKonflik[$konflikPosisi->id] = $konflikPosisi;
                }
            }

            if ($beatAwal !== null) {
                $konflikBeat = ChordPlacement::where('start_beat', $beatAwal)
                    ->whereHas('lyricLine.section', function ($querySection) use ($laguInduk) {
                        $querySection->where('song_id', $laguInduk->id);
                    })
                    ->with('chord')
                    ->first();

                if ($konflikBeat !== null) {
                    $petaKonflik[$konflikBeat->id] = $konflikBeat;
                }
            }

            $daftarKonflik = array_values($petaKonflik);

            if ($daftarKonflik !== [] && !$paksaTimpa) {
                return [
                    'status'    => 409,
                    'conflicts' => $daftarKonflik,
                ];
            }

            if ($daftarKonflik !== [] && $paksaTimpa) {
                foreach ($daftarKonflik as $penempatanKonflik) {
                    $penempatanKonflik->delete();
                }
            }

            $penempatanBaru = ChordPlacement::create([
                'lyric_line_id' => $baris->id,
                'chord_id'      => (int) $inputTervalidasi['chord_id'],
                'position'      => $posisiKarakter,
                'start_beat'    => $beatAwal,
            ]);
            $penempatanBaru->load('chord');

            return [
                'status'    => 201,
                'placement' => $penempatanBaru,
            ];
        });

        // 3. Response / Render View
        if ($hasilTransaksi['status'] === 409) {
            $daftarKonflik = $hasilTransaksi['conflicts'];

            $payloadKonflik = [];
            foreach ($daftarKonflik as $itemKonflik) {
                $payloadKonflik[] = [
                    'id'         => $itemKonflik->id,
                    'chord_id'   => $itemKonflik->chord_id,
                    'chord_name' => $itemKonflik->chord ? $itemKonflik->chord->name : '',
                    'position'   => $itemKonflik->position,
                    'start_beat' => $itemKonflik->start_beat,
                ];
            }

            return response()->json([
                'message'   => 'Koordinat target sudah digunakan oleh chord lain.',
                'conflict'  => $payloadKonflik[0],
                'conflicts' => $payloadKonflik,
            ], 409);
        }

        $penempatanBaru = $hasilTransaksi['placement'];

        return response()->json([
            'success'   => true,
            'message'   => 'Chord berhasil ditempatkan.',
            'placement' => [
                'id'            => $penempatanBaru->id,
                'lyric_line_id' => $penempatanBaru->lyric_line_id,
                'chord_id'      => $penempatanBaru->chord_id,
                'chord_name'    => $penempatanBaru->chord ? $penempatanBaru->chord->name : '',
                'position'      => $penempatanBaru->position,
                'start_beat'    => $penempatanBaru->start_beat,
            ],
        ], 201);
    }

    /**
     * Memindahkan satu koordinat placement (position atau start_beat) secara independen.
     * Mengubah position tidak akan menyentuh start_beat, demikian sebaliknya.
     *
     * Fungsi ini digunakan pada:
     * - Route: PATCH /placements/{penempatan} (placements.update)
     * - resources/views/songs/editor-simple.blade.php
     * - resources/views/songs/editor-beat.blade.php
     */
    public function update(Request $request, ChordPlacement $penempatan): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $penempatan->loadMissing('lyricLine.section.song');
        $barisInduk = $penempatan->lyricLine;
        $laguInduk = $barisInduk->section->song;
        Gate::authorize('update', $laguInduk);

        $inputTervalidasi = $request->validate([
            'position'   => ['sometimes', 'required', 'integer', 'min:0'],
            'start_beat' => ['sometimes', 'required', 'integer', 'min:1'],
            'force'      => ['sometimes', 'boolean'],
        ], [
            'position.integer'   => 'Posisi huruf harus berupa angka bulat.',
            'position.min'       => 'Posisi huruf minimal 0.',
            'start_beat.integer' => 'Beat harus berupa angka bulat.',
            'start_beat.min'     => 'Beat minimal 1.',
        ]);

        $adaPosisi = array_key_exists('position', $inputTervalidasi);
        $adaBeatAwal = array_key_exists('start_beat', $inputTervalidasi);

        if (!$adaPosisi && !$adaBeatAwal) {
            return response()->json([
                'message' => 'Koordinat position atau start_beat wajib dikirim.',
                'errors'  => ['position' => ['Koordinat target wajib diisi.']],
            ], 422);
        }

        if ($adaPosisi) {
            $posisiBaru = (int) $inputTervalidasi['position'];
            $panjangBaris = mb_strlen($barisInduk->content, 'UTF-8');
            if ($posisiBaru >= $panjangBaris) {
                return response()->json([
                    'message' => 'Posisi huruf melebihi panjang teks baris lirik.',
                    'errors'  => ['position' => ['Posisi huruf di luar panjang teks baris.']],
                ], 422);
            }
        }

        $paksaTimpa = (bool) ($inputTervalidasi['force'] ?? false);

        // 2. Query Database
        $hasilTransaksi = DB::transaction(function () use ($laguInduk, $barisInduk, $penempatan, $inputTervalidasi, $adaPosisi, $adaBeatAwal, $paksaTimpa) {
            Song::where('id', $laguInduk->id)->lockForUpdate()->first();

            $petaKonflik = [];

            if ($adaPosisi) {
                $posisiBaru = (int) $inputTervalidasi['position'];
                $konflikPosisi = ChordPlacement::where('lyric_line_id', $barisInduk->id)
                    ->where('position', $posisiBaru)
                    ->where('id', '!=', $penempatan->id)
                    ->with('chord')
                    ->first();

                if ($konflikPosisi !== null) {
                    $petaKonflik[$konflikPosisi->id] = $konflikPosisi;
                }
            }

            if ($adaBeatAwal) {
                $beatAwalBaru = (int) $inputTervalidasi['start_beat'];
                $konflikBeat = ChordPlacement::where('start_beat', $beatAwalBaru)
                    ->where('id', '!=', $penempatan->id)
                    ->whereHas('lyricLine.section', function ($querySection) use ($laguInduk) {
                        $querySection->where('song_id', $laguInduk->id);
                    })
                    ->with('chord')
                    ->first();

                if ($konflikBeat !== null) {
                    $petaKonflik[$konflikBeat->id] = $konflikBeat;
                }
            }

            $daftarKonflik = array_values($petaKonflik);

            if ($daftarKonflik !== [] && !$paksaTimpa) {
                return [
                    'status'    => 409,
                    'conflicts' => $daftarKonflik,
                ];
            }

            if ($daftarKonflik !== [] && $paksaTimpa) {
                foreach ($daftarKonflik as $penempatanKonflik) {
                    $penempatanKonflik->delete();
                }
            }

            if ($adaPosisi) {
                $penempatan->position = (int) $inputTervalidasi['position'];
            }
            if ($adaBeatAwal) {
                $penempatan->start_beat = (int) $inputTervalidasi['start_beat'];
            }
            $penempatan->save();
            $penempatan->load('chord');

            return [
                'status'    => 200,
                'placement' => $penempatan,
            ];
        });

        // 3. Response / Render View
        if ($hasilTransaksi['status'] === 409) {
            $daftarKonflik = $hasilTransaksi['conflicts'];

            $payloadKonflik = [];
            foreach ($daftarKonflik as $itemKonflik) {
                $payloadKonflik[] = [
                    'id'         => $itemKonflik->id,
                    'chord_id'   => $itemKonflik->chord_id,
                    'chord_name' => $itemKonflik->chord ? $itemKonflik->chord->name : '',
                    'position'   => $itemKonflik->position,
                    'start_beat' => $itemKonflik->start_beat,
                ];
            }

            return response()->json([
                'message'   => 'Koordinat target sudah digunakan oleh chord lain.',
                'conflict'  => $payloadKonflik[0],
                'conflicts' => $payloadKonflik,
            ], 409);
        }

        $penempatanDiperbarui = $hasilTransaksi['placement'];

        return response()->json([
            'success'   => true,
            'message'   => 'Posisi chord berhasil diperbarui.',
            'placement' => [
                'id'            => $penempatanDiperbarui->id,
                'lyric_line_id' => $penempatanDiperbarui->lyric_line_id,
                'chord_id'      => $penempatanDiperbarui->chord_id,
                'chord_name'    => $penempatanDiperbarui->chord ? $penempatanDiperbarui->chord->name : '',
                'position'      => $penempatanDiperbarui->position,
                'start_beat'    => $penempatanDiperbarui->start_beat,
            ],
        ]);
    }

    /**
     * Melepas satu koordinat (position atau start_beat) tanpa mengubah koordinat pasangannya.
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /placements/{penempatan}/release (placements.release)
     * - resources/views/songs/editor-beat.blade.php
     */
    public function release(Request $request, ChordPlacement $penempatan): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $penempatan->loadMissing('lyricLine.section.song');
        Gate::authorize('update', $penempatan->lyricLine->section->song);

        $inputTervalidasi = $request->validate([
            'coordinate' => ['required', 'in:position,start_beat'],
        ], [
            'coordinate.required' => 'Koordinat yang dilepas wajib ditentukan.',
            'coordinate.in'       => 'Koordinat hanya boleh position atau start_beat.',
        ]);

        // 2. Query Database
        $koordinatDilepas = $inputTervalidasi['coordinate'];
        $penempatan->load('chord');
        $penempatan->{$koordinatDilepas} = null;

        $apakahDihapus = ($penempatan->position === null && $penempatan->start_beat === null);
        $dataResponsPlacement = [
            'id'            => $penempatan->id,
            'lyric_line_id' => $penempatan->lyric_line_id,
            'chord_id'      => $penempatan->chord_id,
            'chord_name'    => $penempatan->chord ? $penempatan->chord->name : '',
            'position'      => $penempatan->position,
            'start_beat'    => $penempatan->start_beat,
        ];

        if ($apakahDihapus) {
            $penempatan->delete();
        } else {
            $penempatan->save();
        }

        // 3. Response / Render View
        return response()->json([
            'success'   => true,
            'deleted'   => $apakahDihapus,
            'message'   => $apakahDihapus
                ? 'Placement dihapus karena kedua koordinat sudah kosong.'
                : 'Koordinat placement berhasil dilepas.',
            'placement' => $dataResponsPlacement,
        ]);
    }

    /**
     * Menghapus record placement seutuhnya dari lagu.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /placements/{penempatan} (placements.destroy)
     * - resources/views/songs/editor-simple.blade.php
     * - resources/views/songs/editor-beat.blade.php
     */
    public function destroy(ChordPlacement $penempatan): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $penempatan->loadMissing('lyricLine.section.song');
        Gate::authorize('update', $penempatan->lyricLine->section->song);

        // 2. Query Database
        $penempatan->delete();

        // 3. Response / Render View
        return response()->json([
            'success' => true,
            'message' => 'Chord berhasil dihapus dari baris lirik.',
        ]);
    }
}
