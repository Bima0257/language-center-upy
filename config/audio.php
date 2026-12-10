<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Ukuran Audio
    |--------------------------------------------------------------------------
    |
    | Semua audio yang diunggah divalidasi maksimal sebesar nilai ini (KB).
    | Hasil kompresi hanya menggantikan file asli jika ukurannya lebih kecil.
    |
    */

    'max_kb' => (int) env('AUDIO_MAX_KB', 51200),

    /*
    |--------------------------------------------------------------------------
    | Kompresi Audio
    |--------------------------------------------------------------------------
    |
    | Aktifkan hanya jika server memiliki ffmpeg dan exec() tersedia.
    | Untuk Hostinger Shared, biarkan false dan unggah audio dalam format MP3.
    |
    */

    'compress' => (bool) env('AUDIO_COMPRESS', false),

    /*
    |--------------------------------------------------------------------------
    | Kompresi Audio
    |--------------------------------------------------------------------------
    |
    | MP3 yang ukurannya di bawah batas ini dibiarkan apa adanya untuk
    | menghindari generation loss. Format lain dikonversi ke MP3 mono.
    |
    */

    'keep_small_mp3_kb' => (int) env('AUDIO_KEEP_SMALL_MP3_KB', 8192),

    'bitrate' => (string) env('AUDIO_BITRATE', '128k'),

];
