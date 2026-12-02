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
        $totalUsers = User::count();
        $adminUsers = User::where('role', 'admin')->count();

        $query = User::withCount('songs');

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $role = $request->input('role');
            if ($role === 'member') {
                $role = 'user';
            }
            if (in_array($role, ['admin', 'user'])) {
                $query->where('role', $role);
            }
        }

        $users = $query->latest('id')->paginate(7)->withQueryString();

        return view('admin.users.index', compact('users', 'totalUsers', 'adminUsers'));
    }

    /**
     * Perbarui role dan kuota lagu (song_limit) pengguna oleh administrator.
     * Administrator tidak diperbolehkan mengubah role akunnya sendiri.
     *
     * Fungsi ini digunakan pada:
     * - Route: PATCH /admin/users/{user} (admin.users.update)
     * - resources/views/admin/users/index.blade.php
     */
    public function update(Request $request, User $user)
    {
        // 1. Otorisasi & Validasi Input (Otorisasi ditangani oleh middleware 'admin')
        $validated = $request->validate([
            'role'       => ['required', 'string', 'in:user,admin'],
            'song_limit' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'role.required'      => 'Role pengguna wajib dipilih.',
            'role.in'            => 'Role pengguna hanya boleh bernilai Member (user) atau Admin (admin).',
            'song_limit.required'=> 'Kuota lagu wajib diisi.',
            'song_limit.integer' => 'Kuota lagu harus berupa angka bulat.',
            'song_limit.min'     => 'Kuota lagu minimal 0.',
            'song_limit.max'     => 'Kuota lagu maksimal 9999.',
        ]);

        if ($user->id === auth()->id() && $validated['role'] !== $user->role) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // 2. Query Database
        $user->update([
            'role'       => $validated['role'],
            'song_limit' => (int) $validated['song_limit'],
        ]);

        // 3. Response / Redirect
        return back()->with('status', 'Data pengguna "' . $user->username . '" berhasil diperbarui.');
    }

    /**
     * Hapus pengguna beserta seluruh lagunya.
     *
     * Fungsi ini digunakan pada:
     * - Route: DELETE /admin/users/{user} (admin.users.destroy)
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->deleteWithSongs();

        return back()->with('status', 'Pengguna dan seluruh lagunya berhasil dihapus.');
    }
}
