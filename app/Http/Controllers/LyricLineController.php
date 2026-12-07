<?php

namespace App\Http\Controllers;

use App\Models\LyricLine;
use App\Models\Song;
use App\Models\SongSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Controller AJAX untuk mengelola baris lirik lagu pada Simple Editor.
 * Menangani aturan pemendekan teks lirik §5.4 secara atomik.
 */
class LyricLineController extends Controller
{
    /**
     * Menambahkan baris lirik baru ke dalam section lagu.
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /sections/{section}/lines (sections.lines.store)
     * - resources/views/songs/editor-simple.blade.php
     */
    public function store(Request $request, SongSection $section): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $section->loadMissing('song');
        Gate::authorize('update', $section->song);

        $inputTervalidasi = $request->validate([
            'content'     => ['required', 'string', 'max:2000'],
            'line_number' => ['nullable', 'integer', 'min:1'],
        ], [
            'content.required'    => 'Isi teks baris lirik wajib diisi.',
            'content.max'         => 'Panjang baris lirik maksimal 2000 karakter.',
            'line_number.integer' => 'Nomor baris harus berupa angka bulat.',
            'line_number.min'     => 'Nomor baris minimal 1.',
        ]);

        // 2. Query Database
        $barisTersimpan = DB::transaction(function () use ($section, $inputTervalidasi) {
            Song::where('id', $section->song_id)->lockForUpdate()->first();

            $daftarBarisAda = LyricLine::where('song_section_id', $section->id)
                ->orderBy('line_number')
                ->orderBy('id')
                ->get()
                ->all();

            $nomorBarisDiminta = isset($inputTervalidasi['line_number'])
                ? (int) $inputTervalidasi['line_number']
                : count($daftarBarisAda) + 1;
            $nomorBarisTarget = max(1, min($nomorBarisDiminta, count($daftarBarisAda) + 1));

            $barisBaru = LyricLine::create([
                'song_section_id' => $section->id,
                'line_number'     => $nomorBarisTarget,
                'content'         => $inputTervalidasi['content'],
            ]);

            array_splice($daftarBarisAda, $nomorBarisTarget - 1, 0, [$barisBaru]);
            $this->normalizeLineNumbers($daftarBarisAda);

            return $barisBaru->fresh();
        });

        // 3. Response / Render View
        return response()->json([
            'success' => true,
            'message' => 'Baris lirik berhasil ditambahkan.',
            'line'    => [
                'id'              => $barisTersimpan->id,
                'song_section_id' => $barisTersimpan->song_section_id,
                'line_number'     => $barisTersimpan->line_number,
                'content'         => $barisTersimpan->content,
                'placements'      => [],
            ],
        ], 201);
    }

    /**
     * Memperbarui isi teks atau urutan baris lirik.
     * Jika teks dipendekkan sehingga position placement melebihi panjang baris baru,
     * position diset null (atau placement dihapus jika start_beat juga null).
     *
     * Fungsi ini digunakan pada:
     * - Route: PATCH /lines/{baris} (lines.update)
     * - resources/views/songs/editor-simple.blade.php
     */
    public function update(Request $request, LyricLine $baris): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $baris->loadMissing('section.song');
        Gate::authorize('update', $baris->section->song);

        $inputTervalidasi = $request->validate([
            'content'     => ['sometimes', 'required', 'string', 'max:2000'],
            'line_number' => ['sometimes', 'required', 'integer', 'min:1'],
        ], [
            'content.required'    => 'Isi teks baris lirik wajib diisi.',
            'content.max'         => 'Panjang baris lirik maksimal 2000 karakter.',
            'line_number.integer' => 'Nomor baris harus berupa angka bulat.',
            'line_number.min'     => 'Nomor baris minimal 1.',
        ]);

        // 2. Query Database
        $barisDiperbarui = DB::transaction(function () use ($baris, $inputTervalidasi) {
            Song::where('id', $baris->section->song_id)->lockForUpdate()->first();

            if (array_key_exists('content', $inputTervalidasi)) {
                $baris->update(['content' => $inputTervalidasi['content']]);
            }

            if (array_key_exists('line_number', $inputTervalidasi)) {
                $daftarBarisLain = LyricLine::where('song_section_id', $baris->song_section_id)
                    ->where('id', '!=', $baris->id)
                    ->orderBy('line_number')
                    ->orderBy('id')
                    ->get()
                    ->all();

                $nomorBarisTarget = max(1, min((int) $inputTervalidasi['line_number'], count($daftarBarisLain) + 1));
                array_splice($daftarBarisLain, $nomorBarisTarget - 1, 0, [$baris]);
                $this->normalizeLineNumbers($daftarBarisLain);
            }

            if (array_key_exists('content', $inputTervalidasi)) {
                $panjangBaru = mb_strlen($baris->content, 'UTF-8');
                $daftarPenempatan = $baris->placements()->get();

                foreach ($daftarPenempatan as $itemPenempatan) {
                    if ($itemPenempatan->position !== null && (int) $itemPenempatan->position >= $panjangBaru) {
                        if ($itemPenempatan->start_beat === null) {
                            $itemPenempatan->delete();
                        } else {
                            $itemPenempatan->update(['position' => null]);
                        }
                    }
                }
            }

            return $baris->fresh(['placements' => function ($queryPenempatan) {
                $queryPenempatan->orderByRaw('CASE WHEN position IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('position')
                    ->orderBy('id')
                    ->with('chord');
            }]);
        });

        $dataPenempatan = [];
        foreach ($barisDiperbarui->placements as $itemPenempatan) {
            $dataPenempatan[] = [
                'id'            => $itemPenempatan->id,
                'lyric_line_id' => $itemPenempatan->lyric_line_id,
                'chord_id'      => $itemPenempatan->chord_id,
                'chord_name'    => $itemPenempatan->chord ? $itemPenempatan->chord->name : '',
                'position'      => $itemPenempatan->position,
                'start_beat'    => $itemPenempatan->start_beat,
            ];
        }

        // 3. Response / Render View
        return response()->json([
            'success' => true,
            'message' => 'Baris lirik berhasil diperbarui.',
            'line'    => [
                'id'              => $barisDiperbarui->id,
                'song_section_id' => $barisDiperbarui->song_section_id,
                'line_number'     => $barisDiperbarui->line_number,
                'content'         => $barisDiperbarui->content,
                'placements'      => $dataPenempatan,
            ],
        ]);
    }

    /**
     * Menghapus baris lirik beserta seluruh placement chord di baris tersebut.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /lines/{baris} (lines.destroy)
     * - resources/views/songs/editor-simple.blade.php
     */
    public function destroy(LyricLine $baris): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $baris->loadMissing('section.song');
        Gate::authorize('update', $baris->section->song);

        // 2. Query Database
        $idSection = $baris->song_section_id;
        $idLagu = $baris->section->song_id;

        DB::transaction(function () use ($baris, $idSection, $idLagu) {
            Song::where('id', $idLagu)->lockForUpdate()->first();
            $baris->delete();

            $daftarBarisTersisa = LyricLine::where('song_section_id', $idSection)
                ->orderBy('line_number')
                ->orderBy('id')
                ->get()
                ->all();

            $this->normalizeLineNumbers($daftarBarisTersisa);
        });

        // 3. Response / Render View
        return response()->json([
            'success' => true,
            'message' => 'Baris lirik berhasil dihapus.',
        ]);
    }

    /**
     * Menormalkan kolom line_number pada satu section secara berurutan mulai dari 1 tanpa duplikat.
     *
     * Fungsi ini digunakan pada:
     * - LyricLineController::store()
     * - LyricLineController::update()
     * - LyricLineController::destroy()
     *
     * @param  array<int, LyricLine>  $daftarBarisTerurut
     */
    private function normalizeLineNumbers(array $daftarBarisTerurut): void
    {
        $nomorUrutan = 1;
        foreach ($daftarBarisTerurut as $itemBaris) {
            if ((int) $itemBaris->line_number !== $nomorUrutan) {
                $itemBaris->update(['line_number' => $nomorUrutan]);
            }
            $nomorUrutan++;
        }
    }
}
