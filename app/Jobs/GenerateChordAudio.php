<?php

namespace App\Jobs;

use Afaya\EdgeTTS\Service\EdgeTTS;
use App\Services\PronunciationGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Membuat file audio (mp3) untuk satu chord memakai layanan Microsoft Edge TTS
 * melalui pustaka PHP native afaya/edge-tts (driver 'php', bawaan) atau fallback
 * CLI Python edge-tts (driver 'python'), lalu menyimpan path-nya ke kolom chords.file_path.
 */
class GenerateChordAudio implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 90;
    public int $uniqueFor = 120;

    public function __construct(public int $idChord, public bool $paksaBuatUlang = false)
    {
        $this->tries = max(1, (int) config('tts.tries', 3));
        $this->timeout = max(10, (int) config('tts.job_timeout', 90));
    }

    /**
     * Mencegah duplikasi job untuk chord yang sama saat player melakukan polling berkala,
     * sambil tetap mengizinkan regenerasi paksa (--force / update admin).
     */
    public function uniqueId(): string
    {
        return $this->paksaBuatUlang
            ? 'generate-chord-audio-' . $this->idChord . '-force-' . Str::uuid()->toString()
            : 'generate-chord-audio-' . $this->idChord;
    }

    public function backoff(): array
    {
        return [5, 20];
    }

    /**
     * Membentuk nama file MP3 yang aman untuk sistem berkas dari nama chord.
     *
     * Fungsi ini digunakan pada:
     * - GenerateChordAudio::handle
     * - Pengujian unit MusicServicesTest
     */
    public static function fileName(string $namaChord): string
    {
        // "F#m" -> "fkresm", "Bb" -> "bb", "D/F#" -> "donfkres", "G/B" -> "gonb" (cegah bentrok "Gb")
        return Str::of($namaChord)
            ->replace(['#', '♯'], 'kres')
            ->replace('/', 'on')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->toString();
    }

    public function handle(): void
    {
        $dataChord = DB::table('chords')->where('id', $this->idChord)->first();
        if (!$dataChord) {
            return;
        }

        $diskTts = Storage::disk(config('tts.disk'));

        if (!$this->paksaBuatUlang && $dataChord->file_path && $diskTts->exists($dataChord->file_path)) {
            return; // sudah ada
        }

        $pathBerkasLama = $dataChord->file_path;
        $pathRelatif = trim((string) config('tts.directory', 'chords/audio'), '/') . '/' . self::fileName($dataChord->name) . '.mp3';
        $diskTts->makeDirectory(dirname($pathRelatif));

        if (!$this->paksaBuatUlang && $diskTts->exists($pathRelatif) && $diskTts->size($pathRelatif) > 0) {
            if ($dataChord->file_path !== $pathRelatif) {
                DB::table('chords')->where('id', $dataChord->id)->update(['file_path' => $pathRelatif]);
            }
            return;
        }

        $batasWaktuJob = max(10, (int) config('tts.job_timeout', 90));
        if (function_exists('set_time_limit')) {
            @set_time_limit($batasWaktuJob);
        }

        $teksMentah = trim($dataChord->pronunciation) !== '' ? $dataChord->pronunciation : $dataChord->name;
        $teksTts = self::formatTextForTts($teksMentah);

        $driverTts = strtolower((string) config('tts.driver', 'php'));
        $suaraTts = (string) config('tts.voice', 'id-ID-ArdiNeural');
        $kecepatanTts = (string) config('tts.rate', '+0%');
        $batasWaktuPermintaan = max(5, (int) config('tts.timeout', 60));

        $apakahBerjalanDiWorker = $this->job !== null && !($this->job instanceof SyncJob);
        $maksPercobaan = $apakahBerjalanDiWorker
            ? 1
            : max(1, (int) config('tts.tries', 3));

        $keluaranGalatTerakhir = '';
        $apakahBerhasil = false;

        for ($percobaanKe = 1; $percobaanKe <= $maksPercobaan; $percobaanKe++) {
            try {
                if ($driverTts === 'python') {
                    $this->synthesizeViaPythonCli($teksTts, $suaraTts, $kecepatanTts, $diskTts->path($pathRelatif), $batasWaktuPermintaan);
                } else {
                    $binerAudio = $this->synthesizeViaPhpPackage($teksTts, $suaraTts, $kecepatanTts, $batasWaktuPermintaan);
                    $diskTts->put($pathRelatif, $binerAudio);
                }

                if ($diskTts->exists($pathRelatif) && $diskTts->size($pathRelatif) > 0) {
                    $apakahBerhasil = true;
                    break;
                }

                $keluaranGalatTerakhir = 'Berkas audio kosong setelah proses sintesis.';
            } catch (\Throwable $galat) {
                $keluaranGalatTerakhir = trim($galat->getMessage());
            }

            // Jeda singkat sebelum percobaan ulang internal (mis. mencegah HTTP 429 saat mode sync)
            if ($percobaanKe < $maksPercobaan) {
                $jedaUlangMs = str_contains($keluaranGalatTerakhir, '429') ? ($percobaanKe * 2000) : ($percobaanKe * 500);
                usleep($jedaUlangMs * 1000);
            }
        }

        if (!$apakahBerhasil) {
            throw new \RuntimeException(
                "edge-tts ({$driverTts}) gagal untuk chord {$dataChord->name}: " . $keluaranGalatTerakhir
            );
        }

        DB::table('chords')->where('id', $dataChord->id)->update(['file_path' => $pathRelatif]);

        if ($pathBerkasLama && $pathBerkasLama !== $pathRelatif && $diskTts->exists($pathBerkasLama)) {
            $diskTts->delete($pathBerkasLama);
        }
    }

    /**
     * Mensintesis biner audio MP3 menggunakan pustaka PHP native afaya/edge-tts.
     *
     * Fungsi ini digunakan pada:
     * - GenerateChordAudio::handle (driver default 'php')
     */
    protected function synthesizeViaPhpPackage(string $teksTts, string $suaraTts, string $kecepatanTts, int $batasWaktuDetik): string
    {
        $opsiKlienTts = ['timeout' => $batasWaktuDetik];

        $urlWebsocket = config('tts.wss_url');
        if (is_string($urlWebsocket) && trim($urlWebsocket) !== '') {
            $opsiKlienTts['wssUrl'] = trim($urlWebsocket);
        }

        $versiSecMsGec = config('tts.sec_ms_gec_version');
        if (is_string($versiSecMsGec) && trim($versiSecMsGec) !== '') {
            $opsiKlienTts['secMsGecVersion'] = trim($versiSecMsGec);
        }

        $klienTts = $this->createEdgeTtsClient($opsiKlienTts);
        $klienTts->synthesize($teksTts, $suaraTts, [
            'rate' => $kecepatanTts,
            'timeout' => $batasWaktuDetik,
        ]);

        $binerAudio = $klienTts->toRaw();
        if ($binerAudio === '') {
            throw new \RuntimeException('Respons biner audio dari afaya/edge-tts kosong.');
        }

        return $binerAudio;
    }

    /**
     * Membuat instance klien Afaya\EdgeTTS\Service\EdgeTTS.
     * Dipisah ke method tersendiri agar mudah diganti (stub) pada pengujian unit.
     *
     * @param array<string, mixed> $opsiKlien
     */
    protected function createEdgeTtsClient(array $opsiKlien): EdgeTTS
    {
        return new EdgeTTS($opsiKlien);
    }

    /**
     * Fallback sintesis audio melalui CLI Python edge-tts (khusus TTS_DRIVER=python).
     *
     * Fungsi ini digunakan pada:
     * - GenerateChordAudio::handle (saat TTS_DRIVER=python)
     */
    protected function synthesizeViaPythonCli(
        string $teksTts,
        string $suaraTts,
        string $kecepatanTts,
        string $pathAbsolut,
        int $batasWaktuDetik
    ): void {
        $perintahCli = array_merge((array) config('tts.command', ['edge-tts']), [
            '--voice', $suaraTts,
            '--rate=' . $kecepatanTts,
            '--text', $teksTts,
            '--write-media', $pathAbsolut,
        ]);

        $prosesCli = new Process($perintahCli);
        $prosesCli->setEnv($this->processEnv());
        $prosesCli->setTimeout($batasWaktuDetik);
        $prosesCli->run();

        if (!$prosesCli->isSuccessful() || !is_file($pathAbsolut) || filesize($pathAbsolut) <= 0) {
            $rincianGalat = trim($prosesCli->getErrorOutput() ?: $prosesCli->getOutput());
            throw new \RuntimeException($rincianGalat !== '' ? $rincianGalat : 'Subprocess Python edge-tts gagal.');
        }
    }

    /**
     * Menyesuaikan teks pelafalan untuk edge-tts menggunakan lapisan opsional
     * tts_respelling di config/pronunciation.php (nonaktif secara bawaan).
     *
     * Fungsi ini digunakan pada:
     * - GenerateChordAudio::handle
     * - Pengujian unit PronunciationGeneratorTest & MusicServicesTest
     */
    public static function formatTextForTts(string $teksMentah, ?PronunciationGenerator $pembuatPelafalan = null): string
    {
        $pembuatPelafalanAktif = $pembuatPelafalan ?? new PronunciationGenerator();

        return $pembuatPelafalanAktif->applyTtsRespelling($teksMentah);
    }

    /**
     * Environment variables untuk subprocess fallback Python.
     * Di Windows, asyncio/SSL butuh SystemRoot agar tidak error.
     */
    private function processEnv(): array
    {
        $lingkunganProses = getenv();

        if (PHP_OS_FAMILY === 'Windows') {
            $lingkunganProses = array_merge($lingkunganProses, [
                'SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows',
                'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
                'WINDIR'     => getenv('WINDIR') ?: 'C:\\Windows',
            ]);
        }

        return $lingkunganProses;
    }
}
