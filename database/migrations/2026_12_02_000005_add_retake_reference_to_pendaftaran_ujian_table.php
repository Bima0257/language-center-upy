<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran_ujian', function (Blueprint $table): void {
            $table->foreignUuid('retake_dari_sesi_id')
                ->nullable()
                ->after('slot_ujian_id')
                ->constrained('sesi_ujian')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran_ujian', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('retake_dari_sesi_id');
        });
    }
};
