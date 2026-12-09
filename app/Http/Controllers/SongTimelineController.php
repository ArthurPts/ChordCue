<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateChordAudio;
use App\Models\Chord;
use App\Models\Song;
use App\Services\ChordTransposer;
use App\Services\PronunciationGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Controller untuk menyediakan data timeline lagu bagi Player dan Editor.
 * Mengikuti spesifikasi sistem §9.2 dan §9.3.
 */
class SongTimelineController extends Controller
{
    public function __construct(
        private ChordTransposer $transposerChord,
        private PronunciationGenerator $pembuatPelafalan
    ) {
    }

    /**
     * Mengambil struktur timeline lagu beserta section, baris, dan placement chord berposisi.
     * Chord yang sudah memiliki `position` tetap ditampilkan di Player meski `start_beat` masih null;
     * `start_beat` hanya dipakai oleh mesin audio sebagai penjadwalan ketukan & aba-aba.
     * Mendukung pergeseran nada (transpose) read-only (-11 s/d +11 semitone).
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /songs/{lagu}/timeline?transpose=N
     * - resources/views/songs/player.blade.php
     * - resources/js/alpine/player.js (ambilTimeline & mulaiPollingAudio)
     */
    public function show(Request $request, Song $lagu): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('view', $lagu);

        $inputTervalidasi = $request->validate([
            'transpose' => ['nullable', 'integer', 'between:-11,11'],
        ], [
            'transpose.integer' => 'Nilai transpose harus berupa angka bulat.',
            'transpose.between' => 'Nilai transpose harus berada di antara -11 sampai +11 semitone.',
        ]);

        $langkahTranspose = isset($inputTervalidasi['transpose']) ? (int) $inputTervalidasi['transpose'] : 0;

        // 2. Query Database
        $lagu->loadMissing(['artist', 'sections' => function ($querySection) {
            $querySection->orderBy('sequence');
            $querySection->with(['lines' => function ($queryBaris) {
                $queryBaris->orderBy('line_number');
                $queryBaris->with(['placements' => function ($queryPenempatan) {
                    // Tampilkan semua placement yang sudah memiliki position di lirik (walau start_beat belum diatur)
                    $queryPenempatan->whereNotNull('position')
                        ->orderBy('position')
                        ->orderByRaw('CASE WHEN start_beat IS NULL THEN 1 ELSE 0 END')
                        ->orderBy('start_beat')
                        ->with('chord');
                }]);
            }]);
        }]);

        // Pergeseran nada dasar lagu jika formatnya dapat diurai (§5.7)
        $kunciTranspose = ($lagu->default_key !== null && trim((string) $lagu->default_key) !== '')
            ? $lagu->default_key
            : null;
        if ($kunciTranspose && $langkahTranspose !== 0) {
            $kunciTranspose = $this->transposerChord->transpose($kunciTranspose, $langkahTranspose);
        }

        // Susun data backing track
        $dataBackingTrack = null;
        if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
            $dataBackingTrack = [
                'url'    => Storage::disk('public')->url($lagu->backing_track_path),
                'offset' => (float) $lagu->backing_track_offset,
            ];
        }

        // Cache chord hasil transpose agar tidak melakukan query/create berulang pada placement yang sama
        $cacheChord = [];
        $daftarIdChordUnik = [];
        $dataSection = [];

        foreach ($lagu->sections as $itemSection) {
            $dataBaris = [];

            foreach ($itemSection->lines as $itemBaris) {
                $dataPenempatan = [];

                foreach ($itemBaris->placements as $itemPenempatan) {
                    $chordAsli = $itemPenempatan->chord;
                    $namaChordTarget = $chordAsli ? $chordAsli->name : '';

                    if ($langkahTranspose !== 0 && $namaChordTarget !== '') {
                        $namaChordTarget = $this->transposerChord->transpose($namaChordTarget, $langkahTranspose);
                    }

                    if (!isset($cacheChord[$namaChordTarget])) {
                        if ($namaChordTarget === ($chordAsli ? $chordAsli->name : '')) {
                            $modelChord = $chordAsli;
                        } else {
                            // Cari atau buat chord baru secara aman terhadap race condition (§7.5 no. 6)
                            $pelafalan = $this->pembuatPelafalan->generate($namaChordTarget);
                            try {
                                $modelChord = Chord::firstOrCreate(
                                    ['name' => $namaChordTarget],
                                    [
                                        'pronunciation' => $pelafalan,
                                        'file_path'     => null,
                                    ]
                                );
                            } catch (UniqueConstraintViolationException) {
                                $modelChord = Chord::where('name', $namaChordTarget)->firstOrFail();
                            }
                        }

                        // Jika chord (baik yang baru dibuat maupun yang sudah ada di DB) belum memiliki audio di disk,
                        // jalankan/antrikan pembuatan audio TTS dan muat ulang model agar file_path terbaru terbaca
                        if ($modelChord !== null && $modelChord->audio_url === null && config('tts.enabled', true)) {
                            try {
                                GenerateChordAudio::dispatch($modelChord->id);
                                $modelChord->refresh();
                            } catch (\Throwable $galat) {
                                Log::warning("Gagal membuat audio TTS untuk chord {$modelChord->name}: " . $galat->getMessage());
                            }
                        }

                        $cacheChord[$namaChordTarget] = $modelChord;
                    }

                    $chordTerresolusi = $cacheChord[$namaChordTarget];
                    // Kesiapan audio TTS hanya wajib untuk placement yang memiliki start_beat (dijadwalkan di AudioEngine)
                    if ($chordTerresolusi && $itemPenempatan->start_beat !== null) {
                        $daftarIdChordUnik[$chordTerresolusi->id] = $chordTerresolusi;
                    }

                    $dataPenempatan[] = [
                        'id'         => $itemPenempatan->id,
                        'chord'      => [
                            'name'      => $chordTerresolusi ? $chordTerresolusi->name : $namaChordTarget,
                            'audio_url' => $chordTerresolusi ? $chordTerresolusi->audio_url : null,
                        ],
                        'position'   => $itemPenempatan->position,
                        'start_beat' => $itemPenempatan->start_beat,
                    ];
                }

                $dataBaris[] = [
                    'id'         => $itemBaris->id,
                    'content'    => $itemBaris->content,
                    'placements' => $dataPenempatan,
                ];
            }

            $dataSection[] = [
                'name'  => $itemSection->name,
                'lines' => $dataBaris,
            ];
        }

        // Periksa kesiapan audio untuk seluruh chord yang digunakan pada lagu
        $jumlahChordTertunda = 0;
        foreach ($daftarIdChordUnik as $itemChord) {
            if ($itemChord->audio_url === null) {
                $jumlahChordTertunda++;
            }
        }

        $apakahAudioSiap = ($jumlahChordTertunda === 0);

        // 3. Response / Render View (Mengikuti Skema §9.3 dan Ketetapan Offset)
        return response()->json([
            'song' => [
                'id'                   => $lagu->id,
                'title'                => $lagu->title,
                'artist'               => ($lagu->artist && trim((string) $lagu->artist->name) !== '') ? $lagu->artist->name : null,
                'key'                  => $kunciTranspose,
                'bpm'                  => $lagu->bpm,
                'time_signature'       => [
                    'numerator'   => $lagu->time_signature_numerator,
                    'denominator' => $lagu->time_signature_denominator,
                ],
                'backing_track'        => $dataBackingTrack,
                'backing_track_offset' => $lagu->backing_track_offset !== null ? (float) $lagu->backing_track_offset : null,
            ],
            'transpose'      => $langkahTranspose,
            'audio_ready'    => $apakahAudioSiap,
            'pending_chords' => $jumlahChordTertunda,
            'sections'       => $dataSection,
        ]);
    }
}

