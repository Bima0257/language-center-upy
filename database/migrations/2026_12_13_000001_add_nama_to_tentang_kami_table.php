<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tentang_kami', function (Blueprint $table): void {
            $table->string('nama', 150)
                ->default('Universitas PGRI Yogyakarta')
                ->after('judul');
        });
    }

    public function down(): void
    {
        Schema::table('tentang_kami', function (Blueprint $table): void {
            $table->dropColumn('nama');
        });
    }
};
