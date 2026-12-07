<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * Menjalankan web server + queue worker (proses TTS) sekaligus.
 *   php artisan serve:all
 *   php artisan serve:all --host=0.0.0.0 --port=8080
 *   php artisan serve:all --no-worker
 * Hentikan dengan Ctrl+C (keduanya ikut berhenti).
 */
class ServeAllCommand extends Command
{
    protected $signature = 'serve:all
                            {--host=127.0.0.1 : Host web server}
                            {--port=8000 : Port web server}
                            {--no-worker : Jalankan web server saja}';

    protected $description = 'Jalankan php artisan serve beserta queue worker (TTS) sekaligus';

    /** @var array<string, Process> */
    private array $daftarProses = [];

    public function handle(): int
    {
        $binerPhp = PHP_BINARY;
        $pathArtisan = base_path('artisan');
        $lingkunganAnak = $this->buildCleanChildEnv();

        $this->daftarProses['server'] = new Process(
            [$binerPhp, $pathArtisan, 'serve', '--host=' . $this->option('host'), '--port=' . $this->option('port')],
            base_path(),
            $lingkunganAnak
        );

        if (!$this->option('no-worker')) {
            // queue:listen memuat ulang kode & .env tiap job, nyaman untuk development
            $maksPercobaanWorker = max(1, (int) config('tts.tries', 3));
            $batasWaktuWorker = max(10, (int) config('tts.job_timeout', 90));
            $this->daftarProses['worker'] = new Process(
                [$binerPhp, $pathArtisan, 'queue:listen', '--tries=' . $maksPercobaanWorker, '--timeout=' . $batasWaktuWorker, '--sleep=1'],
                base_path(),
                $lingkunganAnak
            );
        }

        register_shutdown_function(fn () => $this->stopAll());

        foreach ($this->daftarProses as $namaLayanan => $proses) {
            $proses->setTimeout(null);
            $proses->start(function (string $tipeKeluaran, string $bufferKeluaran) use ($namaLayanan) {
                foreach (preg_split('/\R/', rtrim($bufferKeluaran)) as $barisKeluaran) {
                    if ($barisKeluaran !== '') {
                        $this->line("[$namaLayanan] $barisKeluaran");
                    }
                }
            });
        }

        $this->info('Server + worker berjalan. Tekan Ctrl+C untuk berhenti.');

        // Berhenti kalau salah satu proses mati
        while (collect($this->daftarProses)->every(fn (Process $itemProses) => $itemProses->isRunning())) {
            usleep(200000);
        }

        $kodeKeluar = 0;
        foreach ($this->daftarProses as $namaLayanan => $proses) {
            if (!$proses->isRunning() && $proses->getExitCode() !== 0) {
                $this->error("Proses [$namaLayanan] berhenti dengan kode {$proses->getExitCode()}.");
                $kodeKeluar = 1;
            }
        }
        $this->stopAll();

        return $kodeKeluar;
    }

    /**
     * Menghapus variabel yang berasal dari file .env pada environment proses anak
     * agar artisan serve & queue:listen selalu membaca ulang .env terbaru,
     * bukan mewarisi nilai .env lama saat serve:all pertama kali dijalankan.
     *
     * Fungsi ini digunakan pada:
     * - ServeAllCommand::handle
     *
     * @return array<string, false>
     */
    private function buildCleanChildEnv(): array
    {
        $pathBerkasEnv = base_path('.env');
        if (!is_file($pathBerkasEnv)) {
            return [];
        }

        $petaHapusEnv = [];
        $daftarBarisEnv = file($pathBerkasEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($daftarBarisEnv)) {
            return [];
        }

        foreach ($daftarBarisEnv as $barisEnv) {
            $barisBersih = trim($barisEnv);
            if ($barisBersih === '' || str_starts_with($barisBersih, '#')) {
                continue;
            }

            if (preg_match('/^(?:export\s+)?([A-Z0-9_]+)\s*=/i', $barisBersih, $hasilCocok) === 1) {
                $petaHapusEnv[$hasilCocok[1]] = false;
            }
        }

        return $petaHapusEnv;
    }

    private function stopAll(): void
    {
        foreach ($this->daftarProses as $proses) {
            if ($proses->isRunning()) {
                $proses->stop(3);
            }
        }
    }
}
