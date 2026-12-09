<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Controller untuk pengelolaan audio lagu, termasuk upload, hapus, dan offset backing track.
 *
 * Mengikuti pedoman gaya koding CHORDCUE_RULES.md §2 dengan alur linear.
 */
class SongAudioController extends Controller
{
    /**
     * Mengunggah atau mengganti file audio backing track lagu.
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /songs/{lagu}/backing-track (songs.backing-track.store)
     * - Endpoint API unggah backing track terpisah (teruji di SimpleEditorTest)
     */
    public function store(Request $request, Song $lagu): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('update', $lagu);

        $maksUkuranMb = (int) config('chordcue.backing_track_max_mb', 15);
        $maksUkuranKb = $maksUkuranMb * 1024;

        $inputTervalidasi = $request->validate([
            'backing_track' => [
                'required',
                'file',
                'mimes:mp3',
                'max:' . $maksUkuranKb,
            ],
            'offset' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999.999',
                // 'between:-10.000,10.000', // Batas lama ±10s dinonaktifkan
                'regex:/^\d+(\.\d{1,3})?$/',
            ],
        ], [
            'backing_track.required' => 'Berkas audio backing track wajib dipilih.',
            'backing_track.file'     => 'Unggahan harus berupa berkas yang valid.',
            'backing_track.mimes'    => 'Format backing track harus MP3.',
            'backing_track.max'      => 'Ukuran backing track maksimal ' . $maksUkuranMb . ' MB.',
            'offset.numeric'         => 'Nilai offset harus berupa bilangan angka.',
            'offset.min'             => 'Nilai offset minimal 0 detik.',
            'offset.max'             => 'Nilai offset maksimal 999.999 detik.',
            'offset.regex'           => 'Format presisi offset maksimal 3 angka di belakang koma.',
        ]);

        // 2. Query Database
        if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
            Storage::disk('public')->delete($lagu->backing_track_path);
        }

        $pathTersimpan = $request->file('backing_track')->store('backing-tracks', 'public');
        $offsetBaru = isset($inputTervalidasi['offset'])
            ? round((float) $inputTervalidasi['offset'], 3)
            : ($lagu->backing_track_offset !== null ? (float) $lagu->backing_track_offset : 0.000);

        $lagu->update([
            'backing_track_path'   => $pathTersimpan,
            'backing_track_offset' => $offsetBaru,
        ]);

        // 3. Response / Render View
        return response()->json([
            'success'              => true,
            'message'              => 'Backing track berhasil diunggah.',
            'backing_track_path'   => $pathTersimpan,
            'backing_track_url'    => Storage::disk('public')->url($pathTersimpan),
            'backing_track_offset' => (float) $lagu->backing_track_offset,
        ]);
    }

    /**
     * Menghapus file audio backing track fisik dan mereset offset lagu.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /songs/{lagu}/backing-track (songs.backing-track.destroy)
     * - resources/views/songs/partials/editor-top-panel.blade.php & resources/js/alpine/editor-shared.js
     */
    public function destroy(Song $lagu): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('update', $lagu);

        // 2. Query Database
        if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
            Storage::disk('public')->delete($lagu->backing_track_path);
        }

        $lagu->update([
            'backing_track_path'   => null,
            'backing_track_offset' => null,
        ]);

        // 3. Response / Render View
        return response()->json([
            'success'              => true,
            'message'              => 'Backing track berhasil dihapus.',
            'backing_track_path'   => null,
            'backing_track_url'    => null,
            'backing_track_offset' => 0.0,
        ]);
    }
    /**
     * Memperbarui nilai offset backing track lagu (dalam detik, presisi milidetik).
     *
     * Fungsi ini digunakan pada:
     * - Route: PATCH /songs/{lagu}/backing-track/offset
     * - Bilah Backing Track pada Editor Simple & Editor Beat
     */
    public function updateOffset(Request $request, Song $lagu): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('update', $lagu);

        $inputTervalidasi = $request->validate([
            'offset' => [
                'required',
                'numeric',
                'min:0',
                'max:999.999',
                // 'between:-10.000,10.000', // Batas lama ±10s dinonaktifkan
                'regex:/^\d+(\.\d{1,3})?$/',
            ],
        ], [
            'offset.required' => 'Nilai offset backing track wajib diisi.',
            'offset.numeric'  => 'Nilai offset harus berupa bilangan angka.',
            'offset.min'      => 'Nilai offset minimal 0 detik (offset negatif tidak diperbolehkan).',
            'offset.max'      => 'Nilai offset maksimal 999.999 detik.',
            // 'offset.between'  => 'Nilai offset harus berada dalam rentang -10.000 hingga +10.000 detik.',
            'offset.regex'    => 'Format presisi offset maksimal 3 angka di belakang koma (milidetik).',
        ]);

        // 2. Query Database
        $offsetBaru = round((float) $inputTervalidasi['offset'], 3);
        $lagu->update([
            'backing_track_offset' => $offsetBaru,
        ]);

        // 3. Response / Render View
        return response()->json([
            'success'              => true,
            'message'              => 'Offset backing track berhasil diperbarui.',
            'backing_track_offset' => (float) $lagu->backing_track_offset,
        ]);
    }
}

