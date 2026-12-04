<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materi_soal', function (Blueprint $table): void {
            $table->text('judul')->change();
        });
    }

    public function down(): void
    {
        Schema::table('materi_soal', function (Blueprint $table): void {
            $table->string('judul', 255)->change();
        });
    }
};
