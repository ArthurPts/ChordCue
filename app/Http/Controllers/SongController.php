<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Chord;
use App\Models\Song;
use App\Models\User;
use App\Services\BeatGridBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SongController extends Controller
{
    /**
     * Menampilkan halaman Player latihan untuk sebuah lagu.
     * Mengikuti otorisasi SongPolicy: lagu publik terbuka untuk siapa saja (termasuk Guest),
     * sedangkan lagu privat hanya dapat diakses oleh pemilik atau administrator.
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /songs/{lagu} (songs.show)
     * - resources/views/welcome.blade.php (klik kartu lagu)
     * - resources/views/my-songs.blade.php (klik tombol Putar)
     */
    public function show(Song $lagu): View
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('view', $lagu);

        // 2. Query Database
        $lagu->loadMissing([
            'artist',
            'categories',
            'sections' => function ($querySection) {
                $querySection->orderBy('sequence');
                $querySection->with([
                    'lines' => function ($queryBaris) {
                        $queryBaris->orderBy('line_number');
                        $queryBaris->with('placements.chord');
                    },
                ]);
            },
        ]);

        // 3. Response / Render View
        return view('songs.player', [
            'lagu' => $lagu,
        ]);
    }

    /**
     * Simpan lagu baru ke database.
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /songs (songs.store)
     * - resources/views/components/songs/create-song-modal.blade.php
     */
    public function store(Request $request)
    {
        // 1. Otorisasi & Validasi Input
        $inputTervalidasi = $request->validate([
            'title' => 'required|string|max:120',
            'artist' => ['nullable', 'string', 'max:120'],
            'default_key' => ['nullable', 'string', 'max:45'],
            'bpm' => 'required|integer|min:40|max:240',
            'time_signature' => 'required|string|in:4/4,3/4,2/4,6/8',
            'visibility' => 'required|in:public,private',
        ], [
            'title.required' => 'Judul lagu wajib diisi.',
            'title.max' => 'Judul lagu maksimal 120 karakter.',
            'artist.max' => 'Nama artis maksimal 120 karakter.',
            'default_key.max' => 'Nada dasar maksimal 45 karakter.',
            'bpm.required' => 'BPM wajib diisi.',
            'bpm.integer' => 'BPM harus berupa angka.',
            'bpm.min' => 'BPM minimal 40.',
            'bpm.max' => 'BPM maksimal 240.',
            'time_signature.required' => 'Time signature wajib dipilih.',
            'visibility.required' => 'Visibilitas lagu wajib dipilih.',
        ]);

        // 2. Query Database (Transaksi + lockForUpdate pada baris user untuk mencegah race condition kuota)
        $namaArtisBersih = isset($inputTervalidasi['artist']) ? trim($inputTervalidasi['artist']) : '';
        [$pembilangBar, $penyebutBar] = explode('/', $inputTervalidasi['time_signature']);
        $kunciDasarBersih = isset($inputTervalidasi['default_key']) ? trim($inputTervalidasi['default_key']) : '';

        $hasilPembuatan = DB::transaction(function () use ($inputTervalidasi, $namaArtisBersih, $pembilangBar, $penyebutBar, $kunciDasarBersih) {
            $penggunaTerkunci = User::where('id', auth()->id())->lockForUpdate()->firstOrFail();

            if ($penggunaTerkunci->role !== 'admin') {
                $jumlahLaguSaatIni = Song::where('user_id', $penggunaTerkunci->id)->count();
                if ($jumlahLaguSaatIni >= $penggunaTerkunci->song_limit) {
                    return [
                        'quota_exceeded' => true,
                        'song_limit'     => $penggunaTerkunci->song_limit,
                        'song'           => null,
                    ];
                }
            }

            $idArtis = null;
            if ($namaArtisBersih !== '') {
                $artisTerkait = Artist::firstOrCreate([
                    'name' => $namaArtisBersih,
                ]);
                $idArtis = $artisTerkait->id;
            }

            $laguBaru = Song::create([
                'user_id'                    => $penggunaTerkunci->id,
                'title'                      => $inputTervalidasi['title'],
                'artist_id'                  => $idArtis,
                'default_key'                => $kunciDasarBersih !== '' ? $kunciDasarBersih : null,
                'bpm'                        => (int) $inputTervalidasi['bpm'],
                'time_signature_numerator'   => (int) $pembilangBar,
                'time_signature_denominator' => (int) $penyebutBar,
                'visibility'                 => $inputTervalidasi['visibility'],
            ]);

            return [
                'quota_exceeded' => false,
                'song_limit'     => $penggunaTerkunci->song_limit,
                'song'           => $laguBaru,
            ];
        });

        if ($hasilPembuatan['quota_exceeded']) {
            return back()->with('error', 'Batas kuota lagu (' . $hasilPembuatan['song_limit'] . ' lagu) telah tercapai. Hapus lagu lama untuk membuat lagu baru.');
        }

        $laguBaru = $hasilPembuatan['song'];

        // 3. Response / Render View
        return redirect()->route('my.songs')->with('status', 'Lagu "' . $laguBaru->title . '" berhasil dibuat.');
    }

    /**
     * Menampilkan halaman Simple Editor untuk mengelola metadata, section,
     * baris lirik, penempatan chord pada huruf, dan backing track lagu.
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /songs/{lagu}/editor/simple (songs.editor.simple)
     * - Route: GET /songs/{lagu}/edit (songs.edit)
     * - resources/views/components/songs/song-card.blade.php
     * - resources/views/admin/songs/index.blade.php
     * - resources/views/songs/player.blade.php
     */
    public function editorSimple(Song $lagu): View
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('update', $lagu);

        // 2. Query Database
        $dataTampilan = $this->prepareEditorViewData($lagu, 'position');

        // 3. Response / Render View
        return view('songs.editor-simple', $dataTampilan);
    }

    /**
     * Menampilkan halaman Beat Editor untuk mengatur ketukan global (start_beat)
     * per baris lirik berbasis grid birama berlapis (§7.2) beserta kontrol metadata dan audio.
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /songs/{lagu}/editor/beat (songs.editor.beat)
     * - resources/views/songs/partials/editor-top-panel.blade.php (tombol switch Beat Editor)
     */
    public function editorBeat(Song $lagu, BeatGridBuilder $pembuatGridBeat): View
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('update', $lagu);

        // 2. Query Database
        $dataTampilan = $this->prepareEditorViewData($lagu, 'start_beat');
        $beatPerBar = max(1, (int) ($lagu->time_signature_numerator ?? 4));
        $dataTampilan['gridBeat'] = $pembuatGridBeat->buildForSections($dataTampilan['dataEditor']['sections'], $beatPerBar);

        // 3. Response / Render View
        return view('songs.editor-beat', $dataTampilan);
    }

    /**
     * Menyusun payload data bersama untuk halaman Simple Editor dan Beat Editor.
     *
     * Fungsi ini digunakan pada:
     * - SongController::editorSimple()
     * - SongController::editorBeat()
     *
     * @return array<string, mixed>
     */
    private function prepareEditorViewData(Song $lagu, string $kolomUrutan = 'position'): array
    {
        $kolomUrutanDiizinkan = in_array($kolomUrutan, ['position', 'start_beat'], true) ? $kolomUrutan : 'position';

        $lagu->load([
            'artist',
            'categories',
            'sections' => function ($querySection) use ($kolomUrutanDiizinkan) {
                $querySection->orderBy('sequence');
                $querySection->with(['lines' => function ($queryBaris) use ($kolomUrutanDiizinkan) {
                    $queryBaris->orderBy('line_number');
                    $queryBaris->with(['placements' => function ($queryPenempatan) use ($kolomUrutanDiizinkan) {
                        $queryPenempatan->orderByRaw("CASE WHEN {$kolomUrutanDiizinkan} IS NULL THEN 1 ELSE 0 END")
                            ->orderBy($kolomUrutanDiizinkan)
                            ->orderBy('id')
                            ->with('chord');
                    }]);
                }]);
            },
        ]);

        $daftarChord = Chord::orderBy('name')->get(['id', 'name']);
        $daftarArtis = Artist::orderBy('name')->get(['id', 'name']);
        $daftarKategori = Category::orderBy('type')->orderBy('name')->get(['id', 'name', 'type']);

        $dataSection = [];
        foreach ($lagu->sections as $itemSection) {
            $dataBaris = [];
            foreach ($itemSection->lines as $itemBaris) {
                $dataPenempatan = [];
                foreach ($itemBaris->placements as $itemPenempatan) {
                    $dataPenempatan[] = [
                        'id'            => $itemPenempatan->id,
                        'lyric_line_id' => $itemPenempatan->lyric_line_id,
                        'chord_id'      => $itemPenempatan->chord_id,
                        'chord_name'    => $itemPenempatan->chord ? $itemPenempatan->chord->name : '',
                        'position'      => $itemPenempatan->position,
                        'start_beat'    => $itemPenempatan->start_beat,
                    ];
                }

                $dataBaris[] = [
                    'id'              => $itemBaris->id,
                    'song_section_id' => $itemBaris->song_section_id,
                    'line_number'     => $itemBaris->line_number,
                    'content'         => $itemBaris->content,
                    'placements'      => $dataPenempatan,
                ];
            }

            $dataSection[] = [
                'id'       => $itemSection->id,
                'song_id'  => $itemSection->song_id,
                'name'     => $itemSection->name,
                'sequence' => $itemSection->sequence,
                'lines'    => $dataBaris,
            ];
        }

        $urlBackingTrack = null;
        if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
            $urlBackingTrack = Storage::disk('public')->url($lagu->backing_track_path);
        }

        $dataChord = [];
        foreach ($daftarChord as $itemChord) {
            $dataChord[] = [
                'id'   => $itemChord->id,
                'name' => $itemChord->name,
            ];
        }

        $dataKategori = [];
        foreach ($daftarKategori as $itemKategori) {
            $dataKategori[] = [
                'id'   => $itemKategori->id,
                'name' => $itemKategori->name,
                'type' => $itemKategori->type,
            ];
        }

        $daftarIdKategoriLagu = [];
        foreach ($lagu->categories as $itemKategori) {
            $daftarIdKategoriLagu[] = (int) $itemKategori->id;
        }

        $dataEditor = [
            'song' => [
                'id'                   => $lagu->id,
                'title'                => $lagu->title,
                'artist'               => $lagu->artist ? $lagu->artist->name : '',
                'default_key'          => $lagu->default_key ?? '',
                'bpm'                  => (int) $lagu->bpm,
                'time_signature'       => ($lagu->time_signature_numerator ?? 4) . '/' . ($lagu->time_signature_denominator ?? 4),
                'visibility'           => $lagu->visibility,
                'category_ids'         => $daftarIdKategoriLagu,
                'backing_track_path'   => $lagu->backing_track_path,
                'backing_track_url'    => $urlBackingTrack,
                'backing_track_offset' => $lagu->backing_track_offset !== null ? (float) $lagu->backing_track_offset : 0.0,
            ],
            'sections'   => $dataSection,
            'chords'     => $dataChord,
            'categories' => $dataKategori,
        ];

        return [
            'lagu'           => $lagu,
            'daftarChord'    => $daftarChord,
            'daftarArtis'    => $daftarArtis,
            'daftarKategori' => $daftarKategori,
            'dataEditor'     => $dataEditor,
        ];
    }

    /**
     * Memperbarui metadata lagu (judul, artis, nada dasar, BPM, time signature, visibilitas)
     * serta opsional berkas backing track MP3 dalam satu aksi simpan.
     *
     * Fungsi ini digunakan pada:
     * - Route: PATCH /songs/{lagu} (songs.update)
     * - resources/views/songs/partials/editor-top-panel.blade.php & resources/js/alpine/editor-shared.js
     */
    public function update(Request $request, Song $lagu): JsonResponse|RedirectResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('update', $lagu);

        $maksUkuranMb = (int) config('chordcue.backing_track_max_mb', 15);
        $maksUkuranKb = $maksUkuranMb * 1024;

        $inputTervalidasi = $request->validate([
            'title'           => ['required', 'string', 'max:120'],
            'artist'          => ['nullable', 'string', 'max:120'],
            'default_key'     => ['nullable', 'string', 'max:45'],
            'bpm'             => ['required', 'integer', 'min:40', 'max:240'],
            'time_signature'  => ['required', 'string', 'in:4/4,3/4,2/4,6/8'],
            'visibility'      => ['required', 'in:public,private'],
            'backing_track'   => ['nullable', 'file', 'mimes:mp3', 'max:' . $maksUkuranKb],
            'sync_categories' => ['nullable', 'boolean'],
            'category_ids'    => ['nullable', 'array'],
            'category_ids.*'  => ['integer', 'exists:categories,id'],
        ], [
            'title.required'          => 'Judul lagu wajib diisi.',
            'title.max'               => 'Judul lagu maksimal 120 karakter.',
            'artist.max'              => 'Nama artis maksimal 120 karakter.',
            'default_key.max'         => 'Nada dasar maksimal 45 karakter.',
            'bpm.required'            => 'BPM wajib diisi.',
            'bpm.integer'             => 'BPM harus berupa angka.',
            'bpm.min'                 => 'BPM minimal 40.',
            'bpm.max'                 => 'BPM maksimal 240.',
            'time_signature.required' => 'Time signature wajib dipilih.',
            'time_signature.in'       => 'Time signature hanya mendukung 4/4, 3/4, 2/4, atau 6/8.',
            'visibility.required'     => 'Visibilitas lagu wajib dipilih.',
            'visibility.in'           => 'Visibilitas lagu harus berupa public atau private.',
            'backing_track.file'      => 'Unggahan harus berupa berkas yang valid.',
            'backing_track.mimes'     => 'Format backing track harus MP3.',
            'backing_track.max'       => 'Ukuran backing track maksimal ' . $maksUkuranMb . ' MB.',
            'category_ids.array'      => 'Format kategori tidak valid.',
            'category_ids.*.exists'   => 'Kategori yang dipilih tidak ditemukan.',
        ]);

        // 2. Query Database
        $namaArtisBersih = isset($inputTervalidasi['artist']) ? trim($inputTervalidasi['artist']) : '';
        $artisTerkait = null;
        if ($namaArtisBersih !== '') {
            $artisTerkait = Artist::firstOrCreate([
                'name' => $namaArtisBersih,
            ]);
        }

        [$pembilangBar, $penyebutBar] = explode('/', $inputTervalidasi['time_signature']);
        $kunciDasarBersih = isset($inputTervalidasi['default_key']) ? trim($inputTervalidasi['default_key']) : '';

        $dataPembaruan = [
            'title'                      => trim($inputTervalidasi['title']),
            'artist_id'                  => $artisTerkait ? $artisTerkait->id : null,
            'default_key'                => $kunciDasarBersih !== '' ? $kunciDasarBersih : null,
            'bpm'                        => (int) $inputTervalidasi['bpm'],
            'time_signature_numerator'   => (int) $pembilangBar,
            'time_signature_denominator' => (int) $penyebutBar,
            'visibility'                 => $inputTervalidasi['visibility'],
        ];

        if ($request->hasFile('backing_track')) {
            if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
                Storage::disk('public')->delete($lagu->backing_track_path);
            }

            $pathTersimpan = $request->file('backing_track')->store('backing-tracks', 'public');
            $dataPembaruan['backing_track_path'] = $pathTersimpan;

            if ($lagu->backing_track_offset === null) {
                $dataPembaruan['backing_track_offset'] = 0.000;
            }
        }

        $lagu->update($dataPembaruan);

        if ($request->boolean('sync_categories') || array_key_exists('category_ids', $inputTervalidasi)) {
            $daftarIdSinkron = [];
            foreach ($inputTervalidasi['category_ids'] ?? [] as $idKategori) {
                $daftarIdSinkron[] = (int) $idKategori;
            }
            $lagu->categories()->sync($daftarIdSinkron);
        }

        $urlBackingTrack = null;
        if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
            $urlBackingTrack = Storage::disk('public')->url($lagu->backing_track_path);
        }

        $daftarIdKategoriTerbaru = [];
        foreach ($lagu->categories()->pluck('categories.id') as $idKategori) {
            $daftarIdKategoriTerbaru[] = (int) $idKategori;
        }

        // 3. Response / Render View
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Perubahan lagu berhasil disimpan.',
                'song'    => [
                    'id'                   => $lagu->id,
                    'title'                => $lagu->title,
                    'artist'               => $artisTerkait ? $artisTerkait->name : '',
                    'default_key'          => $lagu->default_key ?? '',
                    'bpm'                  => (int) $lagu->bpm,
                    'time_signature'       => $lagu->time_signature_numerator . '/' . $lagu->time_signature_denominator,
                    'visibility'           => $lagu->visibility,
                    'category_ids'         => $daftarIdKategoriTerbaru,
                    'backing_track_path'   => $lagu->backing_track_path,
                    'backing_track_url'    => $urlBackingTrack,
                    'backing_track_offset' => $lagu->backing_track_offset !== null ? (float) $lagu->backing_track_offset : 0.0,
                ],
            ]);
        }

        return redirect()->route('songs.editor.simple', $lagu)->with('status', 'Perubahan lagu berhasil disimpan.');
    }

    /**
     * Hapus lagu beserta file backing track fisiknya.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /songs/{lagu} (songs.destroy)
     * - resources/views/components/songs/song-card.blade.php
     * - resources/views/admin/songs/index.blade.php
     */
    public function destroy(Song $lagu): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('delete', $lagu);

        // 2. Query Database
        $lagu->deleteWithFiles();

        // 3. Response / Render View
        return back()->with('status', 'Lagu berhasil dihapus.');
    }
}
