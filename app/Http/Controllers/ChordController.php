<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateChordAudio;
use App\Models\Chord;
use App\Models\ChordDiagram;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ChordController extends Controller
{
    /**
     * Tampilkan daftar pustaka chord (dapat diakses Guest & Auth).
     */
    public function index(Request $request)
    {
        $queryChord = Chord::with('diagrams');

        if ($request->filled('q')) {
            $kataKunciPencarian = $request->input('q');
            $queryChord->where('name', 'like', "%{$kataKunciPencarian}%");
        }

        // Paginate 25 kartu per halaman
        $daftarChord = $queryChord->orderBy('name')->paginate(25)->withQueryString();

        // Chord yang sedang terpilih untuk panel kanan
        $chordTerpilih = null;
        if ($request->filled('selected')) {
            $chordTerpilih = Chord::with('diagrams')->find($request->input('selected'));
        }

        if (!$chordTerpilih && $daftarChord->count() > 0) {
            $chordTerpilih = $daftarChord->first();
        } elseif (!$chordTerpilih) {
            $chordTerpilih = Chord::with('diagrams')->first();
        }

        return view('chords.index', compact('daftarChord', 'chordTerpilih'));
    }

    /**
     * Simpan chord baru ke database beserta antrean pembuatan audio TTS (Admin Only).
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /chords (chords.store)
     */
    public function store(Request $request)
    {
        // 1. Otorisasi & Validasi Input (Otorisasi ditangani oleh middleware 'admin')
        $maksUkuranDiagramMb = (int) config('chordcue.chord_diagram_max_mb', 2);
        $maksUkuranDiagramKb = $maksUkuranDiagramMb * 1024;

        $inputTervalidasi = $request->validate([
            'name' => 'required|string|max:120|unique:chords,name',
            'pronunciation' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9 ]+$/'],
            'diagram' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:' . $maksUkuranDiagramKb],
        ], $this->chordValidationMessages($maksUkuranDiagramMb));

        // 2. Query Database & Simpan File
        $pathDiagramUnggahan = null;
        if ($request->hasFile('diagram')) {
            $pathDiagramUnggahan = $request->file('diagram')->store('chords/diagrams', 'public');
        }

        try {
            $chordBaru = DB::transaction(function () use ($inputTervalidasi, $pathDiagramUnggahan) {
                $chordTersimpan = Chord::create([
                    'name' => trim($inputTervalidasi['name']),
                    'pronunciation' => trim($inputTervalidasi['pronunciation']),
                ]);

                if ($pathDiagramUnggahan !== null) {
                    ChordDiagram::create([
                        'chord_id' => $chordTersimpan->id,
                        'file_path' => $pathDiagramUnggahan,
                    ]);
                }

                return $chordTersimpan;
            });
        } catch (\Throwable $galat) {
            if ($pathDiagramUnggahan !== null && Storage::disk('public')->exists($pathDiagramUnggahan)) {
                Storage::disk('public')->delete($pathDiagramUnggahan);
            }

            throw $galat;
        }

        if (config('tts.enabled')) {
            GenerateChordAudio::dispatch($chordBaru->id);
        }

        // 3. Response / Redirect
        return redirect()->route('chords.index', ['selected' => $chordBaru->id])
            ->with('success', 'Chord berhasil ditambahkan.');
    }

    /**
     * Perbarui data chord; bila nama atau cara baca berubah, hapus audio lama
     * lalu buat ulang audio TTS baru (Admin Only).
     *
     * Fungsi ini digunakan pada:
     * - Route: PUT /chords/{chord} (chords.update)
     */
    public function update(Request $request, Chord $chord)
    {
        // 1. Otorisasi & Validasi Input (Otorisasi ditangani oleh middleware 'admin')
        $maksUkuranDiagramMb = (int) config('chordcue.chord_diagram_max_mb', 2);
        $maksUkuranDiagramKb = $maksUkuranDiagramMb * 1024;

        $inputTervalidasi = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('chords', 'name')->ignore($chord->id)],
            'pronunciation' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9 ]+$/'],
            'diagram' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:' . $maksUkuranDiagramKb],
        ], $this->chordValidationMessages($maksUkuranDiagramMb));

        // 2. Query Database & Perbarui File Audio/Diagram
        $namaBaru = trim($inputTervalidasi['name']);
        $pelafalanBaru = trim($inputTervalidasi['pronunciation']);
        $pathAudioLama = $chord->file_path;
        $perluRegenerasiAudio = ($chord->name !== $namaBaru || $chord->pronunciation !== $pelafalanBaru);

        $payloadPembaruan = [
            'name' => $namaBaru,
            'pronunciation' => $pelafalanBaru,
        ];

        if ($perluRegenerasiAudio) {
            $payloadPembaruan['file_path'] = null;
        }

        $pathDiagramUnggahan = null;
        if ($request->hasFile('diagram')) {
            $pathDiagramUnggahan = $request->file('diagram')->store('chords/diagrams', 'public');
        }

        $daftarPathDiagramLama = [];

        try {
            DB::transaction(function () use ($chord, $payloadPembaruan, $pathDiagramUnggahan, &$daftarPathDiagramLama) {
                $chord->update($payloadPembaruan);

                if ($pathDiagramUnggahan !== null) {
                    $daftarDiagramLama = $chord->diagrams()->get();
                    foreach ($daftarDiagramLama as $diagramLama) {
                        if ($diagramLama->file_path && $diagramLama->file_path !== ChordDiagram::DEFAULT_PLACEHOLDER_PATH) {
                            $daftarPathDiagramLama[] = $diagramLama->file_path;
                        }
                        $diagramLama->delete();
                    }

                    ChordDiagram::create([
                        'chord_id' => $chord->id,
                        'file_path' => $pathDiagramUnggahan,
                    ]);
                }
            });
        } catch (\Throwable $galat) {
            if ($pathDiagramUnggahan !== null && Storage::disk('public')->exists($pathDiagramUnggahan)) {
                Storage::disk('public')->delete($pathDiagramUnggahan);
            }

            throw $galat;
        }

        foreach ($daftarPathDiagramLama as $pathDiagramLama) {
            if (Storage::disk('public')->exists($pathDiagramLama)) {
                Storage::disk('public')->delete($pathDiagramLama);
            }
        }

        if ($perluRegenerasiAudio) {
            $namaDiskTts = config('tts.disk', 'public');
            if ($pathAudioLama && Storage::disk($namaDiskTts)->exists($pathAudioLama)) {
                Storage::disk($namaDiskTts)->delete($pathAudioLama);
            }

            if (config('tts.enabled')) {
                GenerateChordAudio::dispatch($chord->id, true);
            }
        }

        // 3. Response / Redirect
        return redirect()->route('chords.index', ['selected' => $chord->id])
            ->with('success', 'Chord berhasil diperbarui.');
    }

    /**
     * Hapus chord beserta file audio TTS dan file diagramnya di storage (Admin Only).
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /chords/{chord} (chords.destroy)
     */
    public function destroy(Chord $chord)
    {
        try {
            $chord->deleteWithFiles();
        } catch (DomainException $galat) {
            return redirect()->route('chords.index')->with('error', $galat->getMessage());
        }

        return redirect()->route('chords.index')->with('success', 'Chord berhasil dihapus.');
    }

    /**
     * Menyusun pesan validasi terstandar untuk form tambah dan ubah chord.
     *
     * Fungsi ini digunakan pada:
     * - ChordController::store()
     * - ChordController::update()
     *
     * @return array<string, string>
     */
    private function chordValidationMessages(int $maksUkuranDiagramMb): array
    {
        return [
            'name.required' => 'Nama chord wajib diisi.',
            'name.unique' => 'Chord dengan nama ini sudah ada.',
            'pronunciation.required' => 'Cara baca chord wajib diisi.',
            'pronunciation.regex' => 'Cara baca hanya boleh berisi huruf, angka, dan spasi (tanpa simbol).',
            'diagram.image' => 'File diagram harus berupa gambar.',
            'diagram.mimes' => 'Format gambar diagram harus JPEG, PNG, atau JPG.',
            'diagram.max' => 'Ukuran gambar diagram maksimal ' . $maksUkuranDiagramMb . ' MB.',
        ];
    }
}
