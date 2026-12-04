<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->timestamp('sertifikat_gagal_pada')->nullable()->after('ditinjau_pada');
            $table->text('sertifikat_error')->nullable()->after('sertifikat_gagal_pada');
        });
    }

    public function down(): void
    {
        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->dropColumn(['sertifikat_gagal_pada', 'sertifikat_error']);
        });
    }
};
