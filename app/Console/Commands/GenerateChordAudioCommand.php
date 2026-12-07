<?php

namespace App\Console\Commands;

use App\Jobs\GenerateChordAudio;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateChordAudioCommand extends Command
{
    protected $signature = 'chords:generate-audio
                            {--force : Buat ulang semua audio (termasuk yang sudah ada)}
                            {--sync  : Proses langsung sekarang, tanpa antrean/worker}';

    protected $description = 'Buat audio TTS (edge-tts) untuk chord yang belum punya file audio';

    public function handle(): int
    {
        $paksaBuatUlang = (bool) $this->option('force');

        $daftarIdChord = DB::table('chords')
            ->when(!$paksaBuatUlang, fn ($queryChord) => $queryChord->whereNull('file_path'))
            ->pluck('id');

        if ($daftarIdChord->isEmpty()) {
            $this->info('Semua chord sudah punya audio.');
            return self::SUCCESS;
        }

        $apakahSinkron = (bool) $this->option('sync');
        $totalChord = $daftarIdChord->count();

        foreach ($daftarIdChord as $urutanProses => $idChord) {
            if ($apakahSinkron) {
                GenerateChordAudio::dispatchSync($idChord, $paksaBuatUlang);

                // Jeda singkat antar permintaan sync massal agar tidak memicu HTTP 429 pada Edge TTS
                if ($urutanProses + 1 < $totalChord) {
                    usleep(600_000);
                }
            } else {
                GenerateChordAudio::dispatch($idChord, $paksaBuatUlang);
            }
        }

        $this->info($this->option('sync')
            ? "Selesai memproses {$daftarIdChord->count()} chord."
            : "{$daftarIdChord->count()} job masuk antrean. Pastikan worker berjalan (php artisan serve:all).");

        return self::SUCCESS;
    }
}
