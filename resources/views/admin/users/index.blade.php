<x-app-layout>
    <div
        x-data="{
            tampilModalEdit: false,
            penggunaDiedit: { id: null, username: '', email: '', role: 'user', song_limit: 5, apakahDiriSendiri: false },
            bukaModalEdit(dataPengguna) {
                this.penggunaDiedit = { ...dataPengguna };
                this.tampilModalEdit = true;
            }
        }"
        class="max-w-content mx-auto w-full px-16 md:px-24 py-24 sm:py-32 pb-[88px] sm:pb-[88px] mb-24"
    >
        <!-- Header -->
        <div>
            <h1 class="text-display font-medium text-ink leading-heading">
                Kelola Pengguna
            </h1>
            <p class="text-body text-ink-secondary mt-4">
                Kelola akun pengguna, role, dan kuota lagu di aplikasi ChordCue.
            </p>
        </div>

        <!-- Session Status & Error Flash Alerts -->
        @if (session('status'))
            <div role="status" class="mt-16 p-14 rounded-md bg-success-tint border border-success/30 text-success text-body flex items-center gap-10">
                <x-icon name="check" class="w-icon-control h-icon-control shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="mt-16 p-14 rounded-md bg-error-tint border border-error/30 text-error text-body flex items-center gap-10">
                <x-icon name="alert-circle" class="w-icon-control h-icon-control shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mt-16 p-14 rounded-md bg-error-tint border border-error/30 text-error text-body">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $pesanGalat)
                        <li>{{ $pesanGalat }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Stat Cards Row (2 Cards: Total User, Admin) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-12 sm:gap-16 mt-20">
            <!-- Total User -->
            <div class="bg-surface-1 border border-subtle rounded-lg p-16 sm:p-20 flex items-center gap-16">
                <div class="w-[44px] h-[44px] rounded-md bg-surface-2 border border-subtle flex items-center justify-center text-accent shrink-0">
                    <x-icon name="user" class="w-icon-control h-icon-control" />
                </div>
                <div>
                    <span class="text-caption font-medium text-ink-secondary">Total User</span>
                    <div class="mt-4 flex items-baseline gap-10">
                        <span class="text-display font-medium font-mono text-ink leading-heading">{{ $totalPengguna }}</span>
                        <span class="text-caption text-ink-tertiary">Terdaftar di sistem</span>
                    </div>
                </div>
            </div>

            <!-- Admin -->
            <div class="bg-surface-1 border border-subtle rounded-lg p-16 sm:p-20 flex items-center gap-16">
                <div class="w-[44px] h-[44px] rounded-md bg-surface-2 border border-subtle flex items-center justify-center text-accent shrink-0">
                    <x-icon name="lock" class="w-icon-control h-icon-control" />
                </div>
                <div>
                    <span class="text-caption font-medium text-ink-secondary">Admin</span>
                    <div class="mt-4 flex items-baseline gap-10">
                        <span class="text-display font-medium font-mono text-ink leading-heading">{{ $jumlahAdmin }}</span>
                        <span class="text-caption text-ink-tertiary">Hak akses administrator</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Role Filter Toolbar -->
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-12 mt-20 p-14 sm:p-16 rounded-lg bg-surface-1 border border-subtle">
            <button type="submit" class="hidden" aria-hidden="true"></button>

            <!-- Search Bar -->
            <div class="relative flex-1">
                <button type="submit" class="absolute inset-y-0 left-0 pl-14 flex items-center text-ink-secondary hover:text-accent transition-colors cursor-pointer" aria-label="Cari">
                    <x-icon name="search" class="w-icon-control h-icon-control" />
                </button>
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari username atau email..."
                    class="w-full h-[40px] pl-[38px] pr-[36px] bg-surface-2 border border-subtle rounded-sm text-ink placeholder:text-ink-tertiary focus:outline-none focus:ring-1 focus:ring-accent focus:border-accent text-body transition-colors"
                >
                @if (request('q'))
                    <a href="{{ route('admin.users.index', request()->except('q', 'page')) }}" class="absolute inset-y-0 right-0 pr-14 flex items-center text-ink-secondary hover:text-ink transition-colors cursor-pointer" aria-label="Hapus pencarian">
                        <x-icon name="x" class="w-icon-chip h-icon-chip" />
                    </a>
                @endif
            </div>

            <!-- Role Dropdown Filter -->
            <div class="relative w-full sm:w-[180px]">
                <select
                    name="role"
                    onchange="this.form.submit()"
                    class="w-full h-[40px] bg-surface-2 border border-subtle rounded-sm px-14 pr-[36px] text-ink text-body appearance-none focus:outline-none focus:ring-1 focus:ring-accent focus:border-accent cursor-pointer transition-colors"
                >
                    <option value="">Semua Role</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="member" {{ in_array(request('role'), ['member', 'user']) ? 'selected' : '' }}>Member</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-12 flex items-center pointer-events-none text-ink-secondary">
                    <x-icon name="chevron-down" class="w-icon-control h-icon-control" />
                </div>
            </div>
        </form>

        <!-- Users Data Table Container -->
        <div class="mt-20 bg-surface-1 border border-subtle rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-subtle bg-surface-2/60 text-ink-secondary text-caption font-medium">
                            <th scope="col" class="py-12 px-16 sm:px-20">Username</th>
                            <th scope="col" class="py-12 px-16 sm:px-20">Email</th>
                            <th scope="col" class="py-12 px-16 sm:px-20">Role</th>
                            <th scope="col" class="py-12 px-16 sm:px-20 font-mono">Lagu / Kuota</th>
                            <th scope="col" class="py-12 px-16 sm:px-20 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-subtle/50">
                        @forelse ($daftarPengguna as $itemPengguna)
                            @php
                                $payloadModalPengguna = [
                                    'id'         => $itemPengguna->id,
                                    'username'   => $itemPengguna->username,
                                    'email'      => $itemPengguna->email,
                                    'role'       => $itemPengguna->role,
                                    'song_limit' => (int) $itemPengguna->song_limit,
                                    'apakahDiriSendiri' => $itemPengguna->id === auth()->id(),
                                ];
                            @endphp
                            <tr class="hover:bg-surface-2/40 transition-colors">
                                <!-- Username with Avatar -->
                                <td class="py-14 px-16 sm:px-20 whitespace-nowrap">
                                    <div class="flex items-center gap-10">
                                        <div class="w-[32px] h-[32px] rounded-full bg-surface-3 border border-subtle flex items-center justify-center text-accent shrink-0 text-caption font-medium uppercase">
                                            {{ strtoupper(substr($itemPengguna->username, 0, 1)) }}
                                        </div>
                                        <span class="text-body font-medium text-ink">{{ $itemPengguna->username }}</span>
                                    </div>
                                </td>

                                <!-- Email -->
                                <td class="py-14 px-16 sm:px-20 whitespace-nowrap text-body text-ink-secondary">
                                    {{ $itemPengguna->email }}
                                </td>

                                <!-- Role Badge -->
                                <td class="py-14 px-16 sm:px-20 whitespace-nowrap">
                                    @if ($itemPengguna->role === 'admin')
                                        <span class="inline-flex items-center px-10 py-4 rounded-full text-caption font-medium border border-accent/40 bg-accent-soft-bg text-accent-soft-text">
                                            Admin
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-10 py-4 rounded-full text-caption font-medium border border-subtle bg-surface-2 text-ink-secondary">
                                            Member
                                        </span>
                                    @endif
                                </td>

                                <!-- Jumlah Lagu & Kuota -->
                                <td class="py-14 px-16 sm:px-20 whitespace-nowrap text-body font-mono text-ink-secondary">
                                    @if ($itemPengguna->role === 'admin')
                                        <span>{{ $itemPengguna->songs_count }} lagu</span>
                                        <span class="text-caption text-ink-tertiary ml-4">(Tanpa batas)</span>
                                    @else
                                        <span>{{ $itemPengguna->songs_count }} / {{ $itemPengguna->song_limit }} lagu</span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="py-14 px-16 sm:px-20 whitespace-nowrap text-right">
                                    @if ($itemPengguna->id !== auth()->id())
                                        <div class="inline-flex items-center justify-end gap-8">
                                            <button
                                                type="button"
                                                @click="bukaModalEdit(@js($payloadModalPengguna))"
                                                class="h-[32px] px-14 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-medium text-caption inline-flex items-center justify-center transition-colors cursor-pointer"
                                            >
                                                <span>Edit</span>
                                            </button>

                                            <form method="POST" action="{{ route('admin.users.destroy', $itemPengguna) }}" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus user ini beserta seluruh lagu miliknya?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-[32px] px-14 rounded-sm bg-error-tint/70 hover:bg-error-tint border border-error/30 text-error font-medium text-caption inline-flex items-center justify-center transition-colors cursor-pointer">
                                                    <span>Hapus</span>
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-caption text-ink-tertiary italic">Akun Anda</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-32 text-center text-body text-ink-secondary">
                                    Tidak ada user yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Edit Role & Kuota Pengguna -->
        <div
            x-show="tampilModalEdit"
            x-cloak
            class="fixed inset-0 z-modal overflow-y-auto"
            aria-labelledby="edit-user-modal-title"
            role="dialog"
            aria-modal="true"
            @keydown.escape.window="tampilModalEdit = false"
        >
            <div
                x-show="tampilModalEdit"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-overlay backdrop-blur-sm transition-opacity"
                @click="tampilModalEdit = false"
            ></div>

            <div class="flex min-h-full items-center justify-center p-16 sm:p-24 text-center">
                <div
                    x-show="tampilModalEdit"
                    x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="relative w-full max-w-[460px] transform rounded-lg bg-surface-1 border border-subtle p-24 text-left shadow-2xl transition-all"
                >
                    <div class="flex items-start justify-between gap-12">
                        <div>
                            <h2 id="edit-user-modal-title" class="text-heading font-medium text-ink leading-heading">
                                Edit Role &amp; Kuota Pengguna
                            </h2>
                            <p class="text-caption text-ink-secondary mt-4">
                                <span class="font-medium text-ink" x-text="penggunaDiedit.username"></span>
                                <span class="mx-4 text-ink-tertiary">&middot;</span>
                                <span x-text="penggunaDiedit.email"></span>
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="tampilModalEdit = false"
                            class="text-ink-secondary hover:text-ink transition-colors cursor-pointer"
                            aria-label="Tutup modal"
                        >
                            <x-icon name="x" class="w-icon-control h-icon-control" />
                        </button>
                    </div>

                    <form
                        method="POST"
                        :action="'/admin/users/' + penggunaDiedit.id"
                        class="mt-20 space-y-16"
                    >
                        @csrf
                        @method('PATCH')

                        <div class="space-y-6">
                            <label for="edit_user_role" class="block text-caption font-medium text-ink-secondary">
                                Role Pengguna
                            </label>
                            <select
                                id="edit_user_role"
                                name="role"
                                x-model="penggunaDiedit.role"
                                class="w-full h-[40px] px-14 bg-surface-2 border border-subtle rounded-sm text-ink text-body focus:outline-none focus:ring-1 focus:ring-accent focus:border-accent transition-colors cursor-pointer"
                            >
                                <option value="user">Member (user)</option>
                                <option value="admin">Admin (admin)</option>
                            </select>
                            <p class="text-caption text-ink-tertiary">
                                Role Admin memiliki akses penuh ke panel admin dan tidak dibatasi kuota lagu.
                            </p>
                        </div>

                        <div class="space-y-6">
                            <label for="edit_user_song_limit" class="block text-caption font-medium text-ink-secondary">
                                Kuota Maksimal Lagu (song_limit)
                            </label>
                            <input
                                id="edit_user_song_limit"
                                type="number"
                                name="song_limit"
                                min="0"
                                max="255"
                                required
                                x-model.number="penggunaDiedit.song_limit"
                                class="w-full h-[40px] px-14 bg-surface-2 border border-subtle rounded-sm text-ink font-mono text-body focus:outline-none focus:ring-1 focus:ring-accent focus:border-accent transition-colors"
                            >
                            <p class="text-caption text-ink-tertiary">
                                Berlaku untuk akun Member (bawaan: 5 lagu).
                            </p>
                        </div>

                        <div class="pt-16 border-t border-subtle flex items-center justify-end gap-10">
                            <button
                                type="button"
                                @click="tampilModalEdit = false"
                                class="h-[38px] px-16 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink text-caption font-medium transition-colors cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="h-[38px] px-20 rounded-sm bg-accent hover:bg-accent-hover text-accent-on text-caption font-medium transition-colors cursor-pointer"
                            >
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Fixed Pagination Floating Footer -->
        <x-pagination :paginator-data="$daftarPengguna" />
    </div>
</x-app-layout>
