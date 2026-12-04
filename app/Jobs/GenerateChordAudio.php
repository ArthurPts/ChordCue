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

    public function __construct(public int $chordId, public bool $force = false)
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
        return $this->force
            ? 'generate-chord-audio-' . $this->chordId . '-force-' . Str::uuid()->toString()
            : 'generate-chord-audio-' . $this->chordId;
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
    public static function fileName(string $chordName): string
    {
        // "F#m" -> "fkresm", "Bb" -> "bb", "D/F#" -> "donfkres", "G/B" -> "gonb" (cegah bentrok "Gb")
        return Str::of($chordName)
            ->replace(['#', '♯'], 'kres')
            ->replace('/', 'on')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->toString();
    }

    public function handle(): void
    {
        $chord = DB::table('chords')->where('id', $this->chordId)->first();
        if (!$chord) {
            return;
        }

        $disk = Storage::disk(config('tts.disk'));

        if (!$this->force && $chord->file_path && $disk->exists($chord->file_path)) {
            return; // sudah ada
        }

        $oldFilePath = $chord->file_path;
        $relative = trim((string) config('tts.directory', 'chords/audio'), '/') . '/' . self::fileName($chord->name) . '.mp3';
        $disk->makeDirectory(dirname($relative));

        if (!$this->force && $disk->exists($relative) && $disk->size($relative) > 0) {
            if ($chord->file_path !== $relative) {
                DB::table('chords')->where('id', $chord->id)->update(['file_path' => $relative]);
            }
            return;
        }

        $jobTimeout = max(10, (int) config('tts.job_timeout', 90));
        if (function_exists('set_time_limit')) {
            @set_time_limit($jobTimeout);
        }

        $rawText = trim($chord->pronunciation) !== '' ? $chord->pronunciation : $chord->name;
        $text = self::formatTextForTts($rawText);

        $driver = strtolower((string) config('tts.driver', 'php'));
        $voice = (string) config('tts.voice', 'id-ID-ArdiNeural');
        $rate = (string) config('tts.rate', '+0%');
        $requestTimeout = max(5, (int) config('tts.timeout', 60));

        $isRunningInQueueWorker = $this->job !== null && !($this->job instanceof SyncJob);
        $maxAttempts = $isRunningInQueueWorker
            ? 1
            : max(1, (int) config('tts.tries', 3));

        $lastErrorOutput = '';
        $succeeded = false;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                if ($driver === 'python') {
                    $this->synthesizeViaPythonCli($text, $voice, $rate, $disk->path($relative), $requestTimeout);
                } else {
                    $audioBinary = $this->synthesizeViaPhpPackage($text, $voice, $rate, $requestTimeout);
                    $disk->put($relative, $audioBinary);
                }

                if ($disk->exists($relative) && $disk->size($relative) > 0) {
                    $succeeded = true;
                    break;
                }

                $lastErrorOutput = 'Berkas audio kosong setelah proses sintesis.';
            } catch (\Throwable $exception) {
                $lastErrorOutput = trim($exception->getMessage());
            }

            // Jeda singkat sebelum percobaan ulang internal (mis. mencegah HTTP 429 saat mode sync)
            if ($attempt < $maxAttempts) {
                $retryDelayMs = str_contains($lastErrorOutput, '429') ? ($attempt * 2000) : ($attempt * 500);
                usleep($retryDelayMs * 1000);
            }
        }

        if (!$succeeded) {
            throw new \RuntimeException(
                "edge-tts ({$driver}) gagal untuk chord {$chord->name}: " . $lastErrorOutput
            );
        }

        DB::table('chords')->where('id', $chord->id)->update(['file_path' => $relative]);

        if ($oldFilePath && $oldFilePath !== $relative && $disk->exists($oldFilePath)) {
            $disk->delete($oldFilePath);
        }
    }

    /**
     * Mensintesis biner audio MP3 menggunakan pustaka PHP native afaya/edge-tts.
     *
     * Fungsi ini digunakan pada:
     * - GenerateChordAudio::handle (driver default 'php')
     */
    protected function synthesizeViaPhpPackage(string $text, string $voice, string $rate, int $timeout): string
    {
        $clientOptions = ['timeout' => $timeout];

        $wssUrl = config('tts.wss_url');
        if (is_string($wssUrl) && trim($wssUrl) !== '') {
            $clientOptions['wssUrl'] = trim($wssUrl);
        }

        $secMsGecVersion = config('tts.sec_ms_gec_version');
        if (is_string($secMsGecVersion) && trim($secMsGecVersion) !== '') {
            $clientOptions['secMsGecVersion'] = trim($secMsGecVersion);
        }

        $tts = $this->createEdgeTtsClient($clientOptions);
        $tts->synthesize($text, $voice, [
            'rate' => $rate,
            'timeout' => $timeout,
        ]);

        $audioBinary = $tts->toRaw();
        if ($audioBinary === '') {
            throw new \RuntimeException('Respons biner audio dari afaya/edge-tts kosong.');
        }

        return $audioBinary;
    }

    /**
     * Membuat instance klien Afaya\EdgeTTS\Service\EdgeTTS.
     * Dipisah ke method tersendiri agar mudah diganti (stub) pada pengujian unit.
     *
     * @param array<string, mixed> $options
     */
    protected function createEdgeTtsClient(array $options): EdgeTTS
    {
        return new EdgeTTS($options);
    }

    /**
     * Fallback sintesis audio melalui CLI Python edge-tts (khusus TTS_DRIVER=python).
     *
     * Fungsi ini digunakan pada:
     * - GenerateChordAudio::handle (saat TTS_DRIVER=python)
     */
    protected function synthesizeViaPythonCli(
        string $text,
        string $voice,
        string $rate,
        string $absolutePath,
        int $timeout
    ): void {
        $command = array_merge((array) config('tts.command', ['edge-tts']), [
            '--voice', $voice,
            '--rate=' . $rate,
            '--text', $text,
            '--write-media', $absolutePath,
        ]);

        $process = new Process($command);
        $process->setEnv($this->processEnv());
        $process->setTimeout($timeout);
        $process->run();

        if (!$process->isSuccessful() || !is_file($absolutePath) || filesize($absolutePath) <= 0) {
            $errorDetail = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new \RuntimeException($errorDetail !== '' ? $errorDetail : 'Subprocess Python edge-tts gagal.');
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
    public static function formatTextForTts(string $rawText, ?PronunciationGenerator $generator = null): string
    {
        $resolvedGenerator = $generator ?? new PronunciationGenerator();

        return $resolvedGenerator->applyTtsRespelling($rawText);
    }

    /**
     * Environment variables untuk subprocess fallback Python.
     * Di Windows, asyncio/SSL butuh SystemRoot agar tidak error.
     */
    private function processEnv(): array
    {
        $env = getenv();

        if (PHP_OS_FAMILY === 'Windows') {
            $env = array_merge($env, [
                'SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows',
                'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
                'WINDIR'     => getenv('WINDIR') ?: 'C:\\Windows',
            ]);
        }

        return $env;
    }
}
