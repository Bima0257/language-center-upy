<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pengguna_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('tipe', 50);
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('url', 500)->nullable();
            $table->json('data')->nullable();
            $table->string('kunci', 100)->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->unique(['pengguna_id', 'kunci']);
            $table->index(['pengguna_id', 'dibaca_pada', 'created_at']);
            $table->index('tipe');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
