<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_soal', function (Blueprint $table): void {
            $table->unique(['program_tes_id', 'nama'], 'bank_soal_program_tes_nama_unique');
        });
    }

    public function down(): void
    {
        Schema::table('bank_soal', function (Blueprint $table): void {
            $table->index('program_tes_id');
        });

        Schema::table('bank_soal', function (Blueprint $table): void {
            $table->dropUnique('bank_soal_program_tes_nama_unique');
        });
    }
};
