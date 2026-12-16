<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_peserta', function (Blueprint $table): void {
            $table->string('lokasi_ktm', 255)->nullable()->after('nomor_identitas');
        });
    }

    public function down(): void
    {
        Schema::table('profil_peserta', function (Blueprint $table): void {
            $table->dropColumn('lokasi_ktm');
        });
    }
};
