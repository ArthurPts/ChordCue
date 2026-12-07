<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArtistController extends Controller
{
    /**
     * Menampilkan daftar manajemen artis beserta statistik dan pencarian.
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /admin/artists (admin.artists.index)
     * - resources/views/components/navbar.blade.php
     */
    public function index(Request $request): View
    {
        // 1. Otorisasi & Validasi Input
        $kataKunciPencarian = trim((string) $request->input('q', ''));

        // 2. Query Database
        $totalArtis = Artist::count();
        $jumlahArtisTerpakai = Artist::has('songs')->count();

        $queryArtis = Artist::withCount('songs');

        if ($kataKunciPencarian !== '') {
            $queryArtis->where('name', 'like', '%' . $kataKunciPencarian . '%');
        }

        $daftarArtis = $queryArtis
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // 3. Response / Render View
        return view('admin.artists.index', [
            'daftarArtis'          => $daftarArtis,
            'totalArtis'           => $totalArtis,
            'jumlahArtisTerpakai'  => $jumlahArtisTerpakai,
            'kataKunciPencarian'   => $kataKunciPencarian,
        ]);
    }

    /**
     * Menyimpan artis baru ke tabel master artis.
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /admin/artists (admin.artists.store)
     * - resources/views/admin/artists/index.blade.php
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $inputTervalidasi = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('artists', 'name')],
        ], [
            'name.required' => 'Nama artis wajib diisi.',
            'name.max'      => 'Nama artis maksimal 120 karakter.',
            'name.unique'   => 'Artis dengan nama tersebut sudah terdaftar.',
        ]);

        // 2. Query Database
        $artisBaru = Artist::create([
            'name' => $inputTervalidasi['name'],
        ]);

        // 3. Response / Render View
        return redirect()
            ->route('admin.artists.index')
            ->with('status', "Artis \"{$artisBaru->name}\" berhasil ditambahkan.");
    }

    /**
     * Memperbarui nama artis yang sudah ada.
     *
     * Fungsi ini digunakan pada:
     * - Route: PUT /admin/artists/{artis} (admin.artists.update)
     * - resources/views/admin/artists/index.blade.php
     */
    public function update(Request $request, Artist $artis): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $inputTervalidasi = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('artists', 'name')->ignore($artis->id)],
        ], [
            'name.required' => 'Nama artis wajib diisi.',
            'name.max'      => 'Nama artis maksimal 120 karakter.',
            'name.unique'   => 'Artis dengan nama tersebut sudah terdaftar.',
        ]);

        // 2. Query Database
        $artis->update([
            'name' => $inputTervalidasi['name'],
        ]);

        // 3. Response / Render View
        return redirect()
            ->route('admin.artists.index')
            ->with('status', "Artis \"{$artis->name}\" berhasil diperbarui.");
    }

    /**
     * Menghapus artis jika tidak lagi digunakan oleh lagu mana pun (§5.11 & §6.2 RESTRICT).
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /admin/artists/{artis} (admin.artists.destroy)
     * - resources/views/admin/artists/index.blade.php
     */
    public function destroy(Artist $artis): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input & 2. Query Database
        $jumlahLagu = $artis->songs()->count();
        if ($jumlahLagu > 0) {
            return redirect()
                ->route('admin.artists.index')
                ->with('error', "Artis \"{$artis->name}\" tidak dapat dihapus karena masih digunakan pada {$jumlahLagu} lagu.");
        }

        $namaArtis = $artis->name;
        $artis->delete();

        // 3. Response / Render View
        return redirect()
            ->route('admin.artists.index')
            ->with('status', "Artis \"{$namaArtis}\" berhasil dihapus.");
    }
}
