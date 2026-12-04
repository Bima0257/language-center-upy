<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slide_hero', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('judul', 120);
            $table->string('subjudul', 300)->nullable();
            $table->string('gambar', 255)->nullable();
            $table->string('teks_alternatif', 150)->nullable();
            $table->string('label_cta', 40)->nullable();
            $table->string('url_cta', 2048)->nullable();
            $table->integer('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slide_hero');
    }
};
