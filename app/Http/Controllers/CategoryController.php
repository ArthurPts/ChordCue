<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Metadata tampilan untuk ketiga tipe kategori pada halaman Kelola Kategori.
     *
     * @var array<string, array<string, string>>
     */
    public const TYPES = [
        'genre' => [
            'label'       => 'Genre',
            'singular'    => 'genre',
            'icon'        => 'tag',
            'description' => 'Kelompokkan lagu berdasarkan aliran musik seperti Pop, Rock, Jazz, atau Acoustic.',
            'placeholder' => 'contoh: Indie Pop',
            'search_hint' => 'Cari nama genre...',
        ],
        'mood' => [
            'label'       => 'Mood',
            'singular'    => 'mood',
            'icon'        => 'mood-smile',
            'description' => 'Kelompokkan lagu berdasarkan suasana hati seperti Romantis, Sendu, atau Ceria.',
            'placeholder' => 'contoh: Romantis',
            'search_hint' => 'Cari nama mood...',
        ],
        'location' => [
            'label'       => 'Lokasi',
            'singular'    => 'lokasi',
            'icon'        => 'map-pin',
            'description' => 'Kelompokkan lagu berdasarkan asal wilayah seperti Indonesia, Barat, atau Jepang.',
            'placeholder' => 'contoh: Indonesia',
            'search_hint' => 'Cari nama lokasi...',
        ],
    ];

    /**
     * Menampilkan halaman Kelola Kategori (Genre, Mood, Lokasi) dalam satu halaman terpadu.
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /admin/categories (admin.categories.index)
     * - resources/views/components/navbar.blade.php
     */
    public function index(Request $request): View
    {
        // 1. Otorisasi & Validasi Input
        $tipeDiminta = (string) $request->input('type', 'genre');
        $tipeAktif = array_key_exists($tipeDiminta, self::TYPES) ? $tipeDiminta : 'genre';
        $kataKunciPencarian = trim((string) $request->input('q', ''));

        // 2. Query Database
        $petaJumlahPerTipe = [];
        foreach (array_keys(self::TYPES) as $kunciTipe) {
            $petaJumlahPerTipe[$kunciTipe] = Category::where('type', $kunciTipe)->count();
        }

        $queryKategori = Category::withCount('songs')
            ->where('type', $tipeAktif);

        if ($kataKunciPencarian !== '') {
            $queryKategori->where('name', 'like', '%' . $kataKunciPencarian . '%');
        }

        $daftarKategori = $queryKategori
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // 3. Response / Render View
        return view('admin.categories.index', [
            'daftarKategori'      => $daftarKategori,
            'tipeAktif'           => $tipeAktif,
            'metaTipeAktif'       => self::TYPES[$tipeAktif],
            'daftarTipeKategori'  => self::TYPES,
            'petaJumlahPerTipe'   => $petaJumlahPerTipe,
            'kataKunciPencarian'  => $kataKunciPencarian,
        ]);
    }

    /**
     * Menyimpan kategori baru (Genre, Mood, atau Lokasi) ke database.
     *
     * Fungsi ini digunakan pada:
     * - Route: POST /admin/categories (admin.categories.store)
     * - resources/views/admin/categories/index.blade.php
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $inputTervalidasi = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')],
            'type' => ['required', 'string', Rule::in(array_keys(self::TYPES))],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max'      => 'Nama kategori maksimal 120 karakter.',
            'name.unique'   => 'Nama kategori tersebut sudah terdaftar. Gunakan nama lain.',
            'type.required' => 'Tipe kategori wajib dipilih.',
            'type.in'       => 'Tipe kategori tidak valid.',
        ]);

        // 2. Query Database
        $kategoriBaru = Category::create([
            'name' => $inputTervalidasi['name'],
            'type' => $inputTervalidasi['type'],
        ]);

        $labelTipe = self::TYPES[$kategoriBaru->type]['label'];

        // 3. Response / Render View
        return redirect()
            ->route('admin.categories.index', ['type' => $kategoriBaru->type])
            ->with('status', "{$labelTipe} \"{$kategoriBaru->name}\" berhasil ditambahkan.");
    }

    /**
     * Memperbarui nama atau tipe kategori yang sudah ada.
     *
     * Fungsi ini digunakan pada:
     * - Route: PUT /admin/categories/{kategori} (admin.categories.update)
     * - resources/views/admin/categories/index.blade.php
     */
    public function update(Request $request, Category $kategori): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $inputTervalidasi = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')->ignore($kategori->id)],
            'type' => ['required', 'string', Rule::in(array_keys(self::TYPES))],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max'      => 'Nama kategori maksimal 120 karakter.',
            'name.unique'   => 'Nama kategori tersebut sudah terdaftar. Gunakan nama lain.',
            'type.required' => 'Tipe kategori wajib dipilih.',
            'type.in'       => 'Tipe kategori tidak valid.',
        ]);

        // 2. Query Database
        $kategori->update([
            'name' => $inputTervalidasi['name'],
            'type' => $inputTervalidasi['type'],
        ]);

        $labelTipe = self::TYPES[$kategori->type]['label'];

        // 3. Response / Render View
        return redirect()
            ->route('admin.categories.index', ['type' => $kategori->type])
            ->with('status', "{$labelTipe} \"{$kategori->name}\" berhasil diperbarui.");
    }

    /**
     * Menghapus kategori dan melepaskannya dari seluruh lagu terkait tanpa menghapus lagu.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /admin/categories/{kategori} (admin.categories.destroy)
     * - resources/views/admin/categories/index.blade.php
     */
    public function destroy(Category $kategori): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input & 2. Query Database
        $namaKategori = $kategori->name;
        $tipeKategori = $kategori->type;
        $labelTipe = self::TYPES[$tipeKategori]['label'] ?? 'Kategori';
        $jumlahLaguTerkait = $kategori->songs()->count();

        $kategori->songs()->detach();
        $kategori->delete();

        $pesanStatus = $jumlahLaguTerkait > 0
            ? "{$labelTipe} \"{$namaKategori}\" berhasil dihapus dan dilepas dari {$jumlahLaguTerkait} lagu."
            : "{$labelTipe} \"{$namaKategori}\" berhasil dihapus.";

        // 3. Response / Render View
        return redirect()
            ->route('admin.categories.index', ['type' => $tipeKategori])
            ->with('status', $pesanStatus);
    }
}
