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
        private ChordTransposer $transposer,
        private PronunciationGenerator $pronunciationGenerator
    ) {
    }

    /**
     * Mengambil struktur timeline lagu beserta section, baris, dan placement chord berposisi.
     * Chord yang sudah memiliki `position` tetap ditampilkan di Player meski `start_beat` masih null;
     * `start_beat` hanya dipakai oleh mesin audio sebagai penjadwalan ketukan & aba-aba.
     * Mendukung pergeseran nada (transpose) read-only (-11 s/d +11 semitone).
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /songs/{song}/timeline?transpose=N
     * - resources/views/songs/player.blade.php
     * - resources/js/audio/audio-engine.js
     */
    public function show(Request $request, Song $song): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('view', $song);

        $validatedInput = $request->validate([
            'transpose' => ['nullable', 'integer', 'between:-11,11'],
        ], [
            'transpose.integer' => 'Nilai transpose harus berupa angka bulat.',
            'transpose.between' => 'Nilai transpose harus berada di antara -11 sampai +11 semitone.',
        ]);

        $transposeSteps = isset($validatedInput['transpose']) ? (int) $validatedInput['transpose'] : 0;

        // 2. Query Database
        $song->loadMissing(['artist', 'sections' => function ($sectionQuery) {
            $sectionQuery->orderBy('sequence');
            $sectionQuery->with(['lines' => function ($lineQuery) {
                $lineQuery->orderBy('line_number');
                $lineQuery->with(['placements' => function ($placementQuery) {
                    // Tampilkan semua placement yang sudah memiliki position di lirik (walau start_beat belum diatur)
                    $placementQuery->whereNotNull('position')
                        ->orderBy('position')
                        ->orderByRaw('CASE WHEN start_beat IS NULL THEN 1 ELSE 0 END')
                        ->orderBy('start_beat')
                        ->with('chord');
                }]);
            }]);
        }]);

        // Pergeseran nada dasar lagu jika formatnya dapat diurai (§5.7)
        $transposedKey = ($song->default_key !== null && trim((string) $song->default_key) !== '')
            ? $song->default_key
            : null;
        if ($transposedKey && $transposeSteps !== 0) {
            $transposedKey = $this->transposer->transpose($transposedKey, $transposeSteps);
        }

        // Susun data backing track
        $backingTrackData = null;
        if ($song->backing_track_path && Storage::disk('public')->exists($song->backing_track_path)) {
            $backingTrackData = [
                'url'    => Storage::disk('public')->url($song->backing_track_path),
                'offset' => (float) $song->backing_track_offset,
            ];
        }

        // Cache chord hasil transpose agar tidak melakukan query/create berulang pada placement yang sama
        $chordCache = [];
        $distinctChordIds = [];
        $sectionsData = [];

        foreach ($song->sections as $section) {
            $linesData = [];

            foreach ($section->lines as $line) {
                $placementsData = [];

                foreach ($line->placements as $placement) {
                    $originalChord = $placement->chord;
                    $targetChordName = $originalChord ? $originalChord->name : '';

                    if ($transposeSteps !== 0 && $targetChordName !== '') {
                        $targetChordName = $this->transposer->transpose($targetChordName, $transposeSteps);
                    }

                    if (!isset($chordCache[$targetChordName])) {
                        if ($targetChordName === ($originalChord ? $originalChord->name : '')) {
                            $chordModel = $originalChord;
                        } else {
                            // Cari atau buat chord baru secara aman terhadap race condition (§7.5 no. 6)
                            $pronunciation = $this->pronunciationGenerator->generate($targetChordName);
                            try {
                                $chordModel = Chord::firstOrCreate(
                                    ['name' => $targetChordName],
                                    [
                                        'pronunciation' => $pronunciation,
                                        'file_path'     => null,
                                    ]
                                );
                            } catch (UniqueConstraintViolationException) {
                                $chordModel = Chord::where('name', $targetChordName)->firstOrFail();
                            }
                        }

                        // Jika chord (baik yang baru dibuat maupun yang sudah ada di DB) belum memiliki audio di disk,
                        // jalankan/antrikan pembuatan audio TTS dan muat ulang model agar file_path terbaru terbaca
                        if ($chordModel !== null && $chordModel->audio_url === null && config('tts.enabled', true)) {
                            try {
                                GenerateChordAudio::dispatch($chordModel->id);
                                $chordModel->refresh();
                            } catch (\Throwable $exception) {
                                Log::warning("Gagal membuat audio TTS untuk chord {$chordModel->name}: " . $exception->getMessage());
                            }
                        }

                        $chordCache[$targetChordName] = $chordModel;
                    }

                    $resolvedChord = $chordCache[$targetChordName];
                    // Kesiapan audio TTS hanya wajib untuk placement yang memiliki start_beat (dijadwalkan di AudioEngine)
                    if ($resolvedChord && $placement->start_beat !== null) {
                        $distinctChordIds[$resolvedChord->id] = $resolvedChord;
                    }

                    $placementsData[] = [
                        'id'         => $placement->id,
                        'chord'      => [
                            'name'      => $resolvedChord ? $resolvedChord->name : $targetChordName,
                            'audio_url' => $resolvedChord ? $resolvedChord->audio_url : null,
                        ],
                        'position'   => $placement->position,
                        'start_beat' => $placement->start_beat,
                    ];
                }

                $linesData[] = [
                    'id'         => $line->id,
                    'content'    => $line->content,
                    'placements' => $placementsData,
                ];
            }

            $sectionsData[] = [
                'name'  => $section->name,
                'lines' => $linesData,
            ];
        }

        // Periksa kesiapan audio untuk seluruh chord yang digunakan pada lagu
        $pendingChordsCount = 0;
        foreach ($distinctChordIds as $chordItem) {
            if ($chordItem->audio_url === null) {
                $pendingChordsCount++;
            }
        }

        $audioReady = ($pendingChordsCount === 0);

        // 3. Response / Render View (Mengikuti Skema §9.3 dan Ketetapan Offset)
        return response()->json([
            'song' => [
                'id'                   => $song->id,
                'title'                => $song->title,
                'artist'               => ($song->artist && trim((string) $song->artist->name) !== '') ? $song->artist->name : null,
                'key'                  => $transposedKey,
                'bpm'                  => $song->bpm,
                'time_signature'       => [
                    'numerator'   => $song->time_signature_numerator,
                    'denominator' => $song->time_signature_denominator,
                ],
                'backing_track'        => $backingTrackData,
                'backing_track_offset' => $song->backing_track_offset !== null ? (float) $song->backing_track_offset : null,
            ],
            'transpose'      => $transposeSteps,
            'audio_ready'    => $audioReady,
            'pending_chords' => $pendingChordsCount,
            'sections'       => $sectionsData,
        ]);
    }
}

