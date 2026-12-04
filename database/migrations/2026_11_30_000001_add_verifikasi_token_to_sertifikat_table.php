<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat', function (Blueprint $table): void {
            $table->string('verifikasi_token', 64)->nullable()->after('nomor_sertifikat');
        });

        DB::table('sertifikat')
            ->select('id')
            ->orderBy('id')
            ->chunk(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('sertifikat')
                        ->where('id', $row->id)
                        ->update(['verifikasi_token' => Str::random(64)]);
                }
            });

        Schema::table('sertifikat', function (Blueprint $table): void {
            $table->string('verifikasi_token', 64)->nullable(false)->change();
            $table->unique('verifikasi_token');
        });
    }

    public function down(): void
    {
        Schema::table('sertifikat', function (Blueprint $table): void {
            $table->dropUnique(['verifikasi_token']);
            $table->dropColumn('verifikasi_token');
        });
    }
};
