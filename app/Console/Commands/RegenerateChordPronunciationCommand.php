<?php

namespace App\Console\Commands;

use App\Services\PronunciationGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Perintah Artisan untuk menghitung ulang kolom `chords.pronunciation`
 * menggunakan PronunciationGenerator (mode pratinjau --dry-run secara bawaan).
 */
class RegenerateChordPronunciationCommand extends Command
{
    protected $signature = 'chords:regenerate-pronunciation
                            {--dry-run : Tampilkan pratinjau perubahan tanpa menulis ke database (bawaan)}
                            {--apply   : Terapkan pembaruan pronunciation ke tabel chords}';

    protected $description = 'Hitung ulang teks pelafalan (pronunciation) seluruh chord dari config/pronunciation.php';

    /**
     * Menjalankan pratinjau atau pembaruan kolom `chords.pronunciation` saja
     * tanpa mengubah `chords.name` maupun `chords.file_path`.
     *
     * Fungsi ini digunakan pada:
     * - Perintah artisan: php artisan chords:regenerate-pronunciation [--dry-run|--apply]
     */
    public function handle(PronunciationGenerator $pembuatPelafalan): int
    {
        $apakahTerapkan = (bool) $this->option('apply') && ! (bool) $this->option('dry-run');

        $daftarChord = DB::table('chords')
            ->orderBy('id')
            ->get(['id', 'name', 'pronunciation', 'file_path']);

        if ($daftarChord->isEmpty()) {
            $this->info('Tabel chords kosong.');
            return self::SUCCESS;
        }

        $daftarBarisTabel = [];
        $jumlahBerubah = 0;
        $daftarBarisTerbendera = [];

        foreach ($daftarChord as $itemChord) {
            $pelafalanLama = (string) ($itemChord->pronunciation ?? '');
            $pelafalanBaru = $pembuatPelafalan->generate((string) $itemChord->name);
            $punyaAudio = $itemChord->file_path !== null && trim((string) $itemChord->file_path) !== '';

            $apakahBerubah = $pelafalanLama !== $pelafalanBaru;
            if ($apakahBerubah) {
                $jumlahBerubah++;
            }

            $alasanPeringatan = $this->detectSuspiciousOutput($pelafalanBaru);
            if ($alasanPeringatan !== null) {
                $daftarBarisTerbendera[] = "{$itemChord->name} => '{$pelafalanBaru}' ({$alasanPeringatan})";
            }

            if ($apakahTerapkan && $apakahBerubah) {
                DB::table('chords')
                    ->where('id', $itemChord->id)
                    ->update(['pronunciation' => $pelafalanBaru]);
            }

            $daftarBarisTabel[] = [
                $itemChord->id,
                $itemChord->name,
                $pelafalanLama,
                $pelafalanBaru,
                $punyaAudio ? 'yes' : 'no',
                $alasanPeringatan ?? ($apakahBerubah ? ($apakahTerapkan ? 'updated' : 'will update') : 'unchanged'),
            ];
        }

        $this->table(
            ['ID', 'Name', 'Old Pronunciation', 'New Pronunciation', 'file_path', 'Status'],
            $daftarBarisTabel
        );

        $labelMode = $apakahTerapkan ? 'APPLY' : 'DRY-RUN';
        $this->info("[{$labelMode}] Total: {$daftarChord->count()} chord | Berubah: {$jumlahBerubah} | Mencurigakan: " . count($daftarBarisTerbendera));

        if (count($daftarBarisTerbendera) > 0) {
            foreach ($daftarBarisTerbendera as $peringatan) {
                $this->warn("PERINGATAN: {$peringatan}");
            }
        }

        if (! $apakahTerapkan) {
            $this->line('Tidak ada data yang diubah. Gunakan --apply untuk menerapkan perubahan.');
        }

        return self::SUCCESS;
    }

    /**
     * Memeriksa apakah hasil pelafalan kosong atau masih menyisakan simbol notasi mentah.
     *
     * Fungsi ini digunakan pada:
     * - RegenerateChordPronunciationCommand::handle
     */
    private function detectSuspiciousOutput(string $teksPelafalan): ?string
    {
        if (trim($teksPelafalan) === '') {
            return 'hasil kosong';
        }

        if (preg_match('/[#♯♭\/°øΔ+]/u', $teksPelafalan) === 1) {
            return 'masih mengandung simbol mentah';
        }

        return null;
    }
}
