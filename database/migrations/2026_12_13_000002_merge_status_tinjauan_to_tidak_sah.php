<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->enum('status_tinjauan', ['sah', 'ujian_ulang', 'dibatalkan', 'tidak_sah'])
                ->nullable()
                ->change();
        });

        DB::table('sesi_ujian')
            ->whereIn('status_tinjauan', ['ujian_ulang', 'dibatalkan'])
            ->update(['status_tinjauan' => 'tidak_sah']);

        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->enum('status_tinjauan', ['sah', 'tidak_sah'])
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->enum('status_tinjauan', ['sah', 'tidak_sah', 'dibatalkan'])
                ->nullable()
                ->change();
        });

        DB::table('sesi_ujian')
            ->where('status_tinjauan', 'tidak_sah')
            ->update(['status_tinjauan' => 'dibatalkan']);

        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->enum('status_tinjauan', ['sah', 'ujian_ulang', 'dibatalkan'])
                ->nullable()
                ->change();
        });
    }
};
