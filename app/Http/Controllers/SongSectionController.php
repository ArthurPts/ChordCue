<?php

namespace App\Http\Controllers;

use App\Models\Song;
use App\Models\SongSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Controller AJAX untuk mengelola section lagu pada Simple Editor.
 * Mengikuti pedoman gaya koding CHORDCUE_RULES.md §2 dengan alur linear.
 */
class SongSectionController extends Controller
{
    /**
     * Menambahkan section baru ke dalam lagu.
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /songs/{lagu}/sections (songs.sections.store)
     * - resources/views/songs/editor-simple.blade.php
     */
    public function store(Request $request, Song $lagu): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('update', $lagu);

        $inputTervalidasi = $request->validate([
            'name'     => ['required', 'string', 'max:120'],
            'sequence' => ['nullable', 'integer', 'min:1'],
        ], [
            'name.required'    => 'Nama section wajib diisi.',
            'name.max'         => 'Nama section maksimal 120 karakter.',
            'sequence.integer' => 'Urutan section harus berupa angka bulat.',
            'sequence.min'     => 'Urutan section minimal 1.',
        ]);

        // 2. Query Database
        $sectionTersimpan = DB::transaction(function () use ($lagu, $inputTervalidasi) {
            Song::where('id', $lagu->id)->lockForUpdate()->first();

            $daftarSectionAda = SongSection::where('song_id', $lagu->id)
                ->orderBy('sequence')
                ->orderBy('id')
                ->get()
                ->all();

            $urutanDiminta = isset($inputTervalidasi['sequence'])
                ? (int) $inputTervalidasi['sequence']
                : count($daftarSectionAda) + 1;
            $urutanTarget = max(1, min($urutanDiminta, count($daftarSectionAda) + 1));

            $sectionBaru = SongSection::create([
                'song_id'  => $lagu->id,
                'name'     => trim($inputTervalidasi['name']),
                'sequence' => $urutanTarget,
            ]);

            array_splice($daftarSectionAda, $urutanTarget - 1, 0, [$sectionBaru]);
            $this->normalizeSectionSequences($daftarSectionAda);

            return $sectionBaru->fresh();
        });

        // 3. Response / Render View
        return response()->json([
            'success' => true,
            'message' => 'Section berhasil ditambahkan.',
            'section' => [
                'id'       => $sectionTersimpan->id,
                'song_id'  => $sectionTersimpan->song_id,
                'name'     => $sectionTersimpan->name,
                'sequence' => $sectionTersimpan->sequence,
                'lines'    => [],
            ],
        ], 201);
    }

    /**
     * Memperbarui nama atau urutan section lagu.
     *
     * Fungsi ini digunakan pada:
     * - Route: PATCH /sections/{section} (sections.update)
     * - resources/views/songs/editor-simple.blade.php
     */
    public function update(Request $request, SongSection $section): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $section->loadMissing('song');
        Gate::authorize('update', $section->song);

        $inputTervalidasi = $request->validate([
            'name'     => ['sometimes', 'required', 'string', 'max:120'],
            'sequence' => ['sometimes', 'required', 'integer', 'min:1'],
        ], [
            'name.required'    => 'Nama section wajib diisi.',
            'name.max'         => 'Nama section maksimal 120 karakter.',
            'sequence.integer' => 'Urutan section harus berupa angka bulat.',
            'sequence.min'     => 'Urutan section minimal 1.',
        ]);

        // 2. Query Database
        $sectionDiperbarui = DB::transaction(function () use ($section, $inputTervalidasi) {
            Song::where('id', $section->song_id)->lockForUpdate()->first();

            if (array_key_exists('name', $inputTervalidasi)) {
                $section->update(['name' => trim($inputTervalidasi['name'])]);
            }

            if (array_key_exists('sequence', $inputTervalidasi)) {
                $daftarSectionLain = SongSection::where('song_id', $section->song_id)
                    ->where('id', '!=', $section->id)
                    ->orderBy('sequence')
                    ->orderBy('id')
                    ->get()
                    ->all();

                $urutanTarget = max(1, min((int) $inputTervalidasi['sequence'], count($daftarSectionLain) + 1));
                array_splice($daftarSectionLain, $urutanTarget - 1, 0, [$section]);
                $this->normalizeSectionSequences($daftarSectionLain);
            }

            return $section->fresh();
        });

        // 3. Response / Render View
        return response()->json([
            'success' => true,
            'message' => 'Section berhasil diperbarui.',
            'section' => [
                'id'       => $sectionDiperbarui->id,
                'song_id'  => $sectionDiperbarui->song_id,
                'name'     => $sectionDiperbarui->name,
                'sequence' => $sectionDiperbarui->sequence,
            ],
        ]);
    }

    /**
     * Menghapus section beserta seluruh baris lirik dan placement di dalamnya.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /sections/{section} (sections.destroy)
     * - resources/views/songs/editor-simple.blade.php
     */
    public function destroy(SongSection $section): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        $section->loadMissing('song');
        Gate::authorize('update', $section->song);

        // 2. Query Database
        $idLagu = $section->song_id;

        DB::transaction(function () use ($section, $idLagu) {
            Song::where('id', $idLagu)->lockForUpdate()->first();
            $section->delete();

            $daftarSectionTersisa = SongSection::where('song_id', $idLagu)
                ->orderBy('sequence')
                ->orderBy('id')
                ->get()
                ->all();

            $this->normalizeSectionSequences($daftarSectionTersisa);
        });

        // 3. Response / Render View
        return response()->json([
            'success' => true,
            'message' => 'Section berhasil dihapus.',
        ]);
    }

    /**
     * Menormalkan kolom sequence section secara berurutan mulai dari 1 tanpa duplikat.
     *
     * Fungsi ini digunakan pada:
     * - SongSectionController::store()
     * - SongSectionController::update()
     * - SongSectionController::destroy()
     *
     * @param  array<int, SongSection>  $daftarSectionTerurut
     */
    private function normalizeSectionSequences(array $daftarSectionTerurut): void
    {
        $nomorUrutan = 1;
        foreach ($daftarSectionTerurut as $itemSection) {
            if ((int) $itemSection->sequence !== $nomorUrutan) {
                $itemSection->update(['sequence' => $nomorUrutan]);
            }
            $nomorUrutan++;
        }
    }
}
