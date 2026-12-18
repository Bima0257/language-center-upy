<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kode_verifikasi_email', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pengguna_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('kode_hash', 255);
            $table->timestamp('kedaluwarsa_pada');
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_verifikasi_email');
    }
};
