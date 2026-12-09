<?php

namespace App\Policies;

use App\Models\Song;
use App\Models\User;

/**
 * Kebijakan otorisasi hak akses untuk model Song.
 * Mengacu pada spesifikasi sistem §7.7.
 *
 * Fungsi ini digunakan pada:
 * - SongTimelineController::show (GET /songs/{lagu}/timeline)
 * - SongAudioController::store, destroy, updateOffset
 * - SongController::show, editorSimple, editorBeat, update, destroy
 * - SongSectionController, LyricLineController, ChordPlacementController
 */
class SongPolicy
{
    /**
     * Menentukan apakah pengguna dapat melihat lagu dan data timeline-nya.
     * Publik dapat diakses oleh siapa saja (termasuk Guest),
     * privat hanya dapat diakses oleh pemilik atau admin.
     *
     * @param User|null $pengguna Pengguna yang sedang login (bisa null untuk guest)
     * @param Song $lagu Model lagu yang diakses
     * @return bool
     */
    public function view(?User $pengguna, Song $lagu): bool
    {
        // Lagu publik terbuka untuk semua orang (termasuk guest)
        if ($lagu->visibility === 'public') {
            return true;
        }

        // Lagu privat membutuhkan otentikasi
        if ($pengguna === null) {
            return false;
        }

        return $pengguna->id === $lagu->user_id || $pengguna->role === 'admin';
    }

    /**
     * Menentukan apakah pengguna dapat memperbarui lagu, lirik, chord, dan offset backing track.
     * Hanya pemilik lagu atau admin yang diizinkan.
     *
     * @param User $pengguna
     * @param Song $lagu
     * @return bool
     */
    public function update(User $pengguna, Song $lagu): bool
    {
        return $pengguna->id === $lagu->user_id || $pengguna->role === 'admin';
    }

    /**
     * Menentukan apakah pengguna dapat menghapus lagu.
     * Hanya pemilik lagu atau admin yang diizinkan.
     *
     * @param User $pengguna
     * @param Song $lagu
     * @return bool
     */
    public function delete(User $pengguna, Song $lagu): bool
    {
        return $pengguna->id === $lagu->user_id || $pengguna->role === 'admin';
    }
}

