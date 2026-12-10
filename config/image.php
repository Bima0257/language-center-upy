<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Ukuran Gambar
    |--------------------------------------------------------------------------
    |
    | max_kb adalah target ukuran hasil kompresi. upload_max_kb adalah plafon
    | file mentah yang boleh diunggah; file yang lebih besar dari target akan
    | dikompres hingga memenuhi max_kb.
    |
    */

    'max_kb' => (int) env('IMAGE_MAX_KB', 2048),

    'upload_max_kb' => (int) env('IMAGE_UPLOAD_MAX_KB', 10240),

    /*
    |--------------------------------------------------------------------------
    | Dimensi dan Kualitas Kompresi
    |--------------------------------------------------------------------------
    */

    'max_dimension' => (int) env('IMAGE_MAX_DIMENSION', 1920),

    'min_dimension' => (int) env('IMAGE_MIN_DIMENSION', 1280),

    'webp_quality' => (int) env('IMAGE_WEBP_QUALITY', 80),

    'min_quality' => (int) env('IMAGE_MIN_QUALITY', 50),

    'absolute_max_dimension' => (int) env('IMAGE_ABSOLUTE_MAX_DIMENSION', 6000),

];
