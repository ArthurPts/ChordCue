<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Status Text-to-Speech (TTS)
    |--------------------------------------------------------------------------
    | Dapat dinonaktifkan dengan TTS_ENABLED=false (mis. saat pengujian tanpa internet).
    */
    'enabled' => env('TTS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Driver Text-to-Speech (TTS)
    |--------------------------------------------------------------------------
    | Menentukan mesin Edge TTS yang dipakai oleh job GenerateChordAudio:
    |   - 'php'    : Pustaka PHP native afaya/edge-tts (andresayac/edge-tts-php) — bawaan.
    |                Tidak memerlukan Python, pip, maupun subprocess OS.
    |   - 'python' : Fallback CLI Python edge-tts melalui Symfony Process (memakai TTS_COMMAND).
    */
    'driver' => env('TTS_DRIVER', 'php'),

    /*
    |--------------------------------------------------------------------------
    | Perintah Eksekusi CLI edge-tts (Khusus Fallback Driver 'python')
    |--------------------------------------------------------------------------
    | Hanya dipakai apabila TTS_DRIVER=python.
    | Contoh nilai .env:
    |   TTS_COMMAND=edge-tts
    |   TTS_COMMAND="py -m edge_tts"          (Windows, Python launcher)
    |   TTS_COMMAND="python -m edge_tts"      (executable python di PATH)
    |   TTS_COMMAND="python3 -m edge_tts"     (Linux/macOS)
    */
    'command' => array_values(array_filter(preg_split('/\s+/', trim(env('TTS_COMMAND', 'edge-tts'))))),

    /*
    |--------------------------------------------------------------------------
    | Override Protokol Edge TTS (Opsional, Khusus Driver 'php')
    |--------------------------------------------------------------------------
    | Biarkan kosong untuk memakai nilai bawaan pustaka afaya/edge-tts.
    | Diisi hanya jika Microsoft mengubah endpoint WebSocket atau versi token
    | Sec-MS-GEC sebelum rilis terbaru paket tersedia.
    */
    'wss_url' => env('TTS_WSS_URL'),
    'sec_ms_gec_version' => env('TTS_SEC_MS_GEC_VERSION'),

    /*
    |--------------------------------------------------------------------------
    | Suara TTS (Voice)
    |--------------------------------------------------------------------------
    | Voice default yang dipakai untuk pelafalan audio chord oleh edge-tts.
    | Contoh opsi suara:
    |   - id-ID-ArdiNeural  (Pria, Bahasa Indonesia - bawaan)
    |   - id-ID-GadisNeural (Wanita, Bahasa Indonesia)
    |   - en-US-AriaNeural  (Wanita, Bahasa Inggris)
    |   - en-US-GuyNeural   (Pria, Bahasa Inggris)
    */
    'voice' => env('TTS_VOICE', 'id-ID-ArdiNeural'),

    /*
    |--------------------------------------------------------------------------
    | Kecepatan Bicara (Speech Rate)
    |--------------------------------------------------------------------------
    | Format parameter kecepatan bicara edge-tts: "+0%", "-10%", "+20%".
    */
    'rate' => env('TTS_RATE', '+0%'),

    /*
    |--------------------------------------------------------------------------
    | Batas Percobaan & Waktu Proses (Tries & Timeout)
    |--------------------------------------------------------------------------
    | 'tries'      : Jumlah maksimal percobaan (retry) server saat generate audio
    |                chord melalui edge-tts gagal.
    | 'timeout'    : Batas waktu maksimal (detik) eksekusi satu proses edge-tts.
    | 'job_timeout': Batas waktu maksimal (detik) eksekusi satu job GenerateChordAudio.
    */
    'tries' => (int) env('TTS_TRIES', 3),
    'timeout' => (int) env('TTS_TIMEOUT', 60),
    'job_timeout' => (int) env('TTS_JOB_TIMEOUT', 90),

    /*
    |--------------------------------------------------------------------------
    | Disk & Lokasi Penyimpanan File Audio TTS
    |--------------------------------------------------------------------------
    | 'disk': Menentukan nama disk penyimpanan Laravel (didefinisikan pada
    | config/filesystems.php) tempat file MP3 hasil generate disimpan dan
    | disajikan ke browser.
    | Nilai bawaan adalah 'public' (storage/app/public/), yang dapat diakses publik
    | lewat URL Storage::url('chords/audio/...').
    |
    | 'directory': Subdirektori penyimpanan file audio di dalam disk tersebut.
    */
    'disk' => env('TTS_DISK', 'public'),
    'directory' => env('TTS_DIRECTORY', 'chords/audio'),

];
