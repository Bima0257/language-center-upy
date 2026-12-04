<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_peserta', function (Blueprint $table): void {
            $table->dropIndex(['jenis_peserta', 'terverifikasi']);
            $table->dropForeign(['verifikator_id']);
            $table->dropColumn([
                'foto_identitas',
                'terverifikasi',
                'diverifikasi_pada',
                'verifikator_id',
                'catatan_verifikasi',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('profil_peserta', function (Blueprint $table): void {
            $table->string('foto_identitas')->nullable()->after('tahun_mulai');
            $table->boolean('terverifikasi')->default(false)->after('foto_identitas');
            $table->timestamp('diverifikasi_pada')->nullable()->after('terverifikasi');
            $table->foreignUuid('verifikator_id')
                ->nullable()
                ->after('diverifikasi_pada')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('catatan_verifikasi')->nullable()->after('verifikator_id');

            $table->index(['jenis_peserta', 'terverifikasi']);
        });
    }
};
