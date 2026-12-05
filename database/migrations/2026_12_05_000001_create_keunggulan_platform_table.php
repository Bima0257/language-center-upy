<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keunggulan_platform', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('judul', 120);
            $table->string('deskripsi', 300);
            $table->string('ikon', 50);
            $table->integer('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keunggulan_platform');
    }
};
