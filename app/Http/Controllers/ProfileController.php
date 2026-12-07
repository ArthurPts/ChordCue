<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Menampilkan halaman formulir profil pengguna.
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /profile (web.php)
     */
    public function edit(Request $request): View
    {
        // 1. Otorisasi & Ambil Data
        $penggunaAktif = $request->user();

        // 2. Response / Render View
        return view('profile.edit', [
            'pengguna' => $penggunaAktif,
        ]);
    }

    /**
     * Memperbarui informasi profil pengguna (username dan email).
     *
     * Fungsi ini digunakan pada:
     * - Route: PATCH /profile (web.php)
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input
        $penggunaAktif = $request->user();
        $inputTervalidasi = $request->validated();

        // 2. Query Database
        $penggunaAktif->fill($inputTervalidasi);
        $penggunaAktif->save();

        // 3. Response / Render View
        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Menghapus akun pengguna beserta seluruh lagu miliknya.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /profile (web.php)
     */
    public function destroy(Request $request): RedirectResponse
    {
        // 1. Otorisasi & Validasi Input
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $penggunaAktif = $request->user();

        // 2. Query Database & Bersihkan Relasi
        Auth::logout();

        $penggunaAktif->deleteWithSongs();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // 3. Response / Render View
        return Redirect::to('/');
    }
}
