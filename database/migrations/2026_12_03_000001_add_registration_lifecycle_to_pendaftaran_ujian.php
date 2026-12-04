<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_peserta', function (Blueprint $table): void {
            $table->timestamp('identitas_terkunci_pada')->nullable()->after('tahun_mulai');
        });

        Schema::table('profil_peserta', function (Blueprint $table): void {
            $table->unique('nomor_identitas');
        });

        Schema::table('pendaftaran_ujian', function (Blueprint $table): void {
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled', 'expired'])
                ->default('pending')
                ->change();
        });

        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->json('snapshot_identitas')->nullable()->after('snapshot_penilaian');
        });
    }

    public function down(): void
    {
        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->dropColumn('snapshot_identitas');
        });

        Schema::table('pendaftaran_ujian', function (Blueprint $table): void {
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])
                ->default('pending')
                ->change();
        });

        Schema::table('profil_peserta', function (Blueprint $table): void {
            $table->dropUnique(['nomor_identitas']);
            $table->dropColumn('identitas_terkunci_pada');
        });
    }
};
