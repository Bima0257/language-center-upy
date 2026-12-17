<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemutaran_audio_sesi', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('sesi_ujian_id')->constrained('sesi_ujian')->cascadeOnDelete();
            $table->foreignUuid('materi_soal_id')->constrained('materi_soal')->cascadeOnDelete();
            $table->dateTime('diputar_pada');

            $table->unique(['sesi_ujian_id', 'materi_soal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemutaran_audio_sesi');
    }
};
