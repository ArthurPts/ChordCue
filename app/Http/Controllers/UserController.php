<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Tampilkan daftar manajemen pengguna untuk administrator.
     *
     * Fungsi ini digunakan pada:
     * - Route: GET /admin/users (admin.users.index)
     */
    public function index(Request $request)
    {
        $totalPengguna = User::count();
        $jumlahAdmin = User::where('role', 'admin')->count();

        $queryPengguna = User::withCount('songs');

        if ($request->filled('q')) {
            $kataKunciPencarian = $request->input('q');
            $queryPengguna->where(function ($queryPencarian) use ($kataKunciPencarian) {
                $queryPencarian->where('username', 'like', "%{$kataKunciPencarian}%")
                    ->orWhere('email', 'like', "%{$kataKunciPencarian}%");
            });
        }

        if ($request->filled('role')) {
            $filterPeran = $request->input('role');
            if ($filterPeran === 'member') {
                $filterPeran = 'user';
            }
            if (in_array($filterPeran, ['admin', 'user'])) {
                $queryPengguna->where('role', $filterPeran);
            }
        }

        $daftarPengguna = $queryPengguna->latest('id')->paginate(7)->withQueryString();

        return view('admin.users.index', compact('daftarPengguna', 'totalPengguna', 'jumlahAdmin'));
    }

    /**
     * Perbarui role dan kuota lagu (song_limit) pengguna oleh administrator.
     * Administrator tidak diperbolehkan mengubah role akunnya sendiri.
     *
     * Fungsi ini digunakan pada:
     * - Route: PATCH /admin/users/{pengguna} (admin.users.update)
     * - resources/views/admin/users/index.blade.php
     */
    public function update(Request $request, User $pengguna)
    {
        // 1. Otorisasi & Validasi Input (Otorisasi ditangani oleh middleware 'admin')
        $inputTervalidasi = $request->validate([
            'role'       => ['required', 'string', 'in:user,admin'],
            'song_limit' => ['required', 'integer', 'min:0', 'max:255'],
        ], [
            'role.required'      => 'Role pengguna wajib dipilih.',
            'role.in'            => 'Role pengguna hanya boleh bernilai Member (user) atau Admin (admin).',
            'song_limit.required'=> 'Kuota lagu wajib diisi.',
            'song_limit.integer' => 'Kuota lagu harus berupa angka bulat.',
            'song_limit.min'     => 'Kuota lagu minimal 0.',
            'song_limit.max'     => 'Kuota lagu maksimal 255.',
        ]);

        if ($pengguna->id === auth()->id() && $inputTervalidasi['role'] !== $pengguna->role) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // 2. Query Database
        $pengguna->update([
            'role'       => $inputTervalidasi['role'],
            'song_limit' => (int) $inputTervalidasi['song_limit'],
        ]);

        // 3. Response / Redirect
        return back()->with('status', 'Data pengguna "' . $pengguna->username . '" berhasil diperbarui.');
    }

    /**
     * Hapus pengguna beserta seluruh lagunya.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /admin/users/{pengguna} (admin.users.destroy)
     */
    public function destroy(User $pengguna)
    {
        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $pengguna->deleteWithSongs();

        return back()->with('status', 'Pengguna dan seluruh lagunya berhasil dihapus.');
    }
}
