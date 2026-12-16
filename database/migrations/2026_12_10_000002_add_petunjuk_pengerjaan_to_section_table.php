<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('section', function (Blueprint $table): void {
            $table->text('petunjuk_pengerjaan')->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        Schema::table('section', function (Blueprint $table): void {
            $table->dropColumn('petunjuk_pengerjaan');
        });
    }
};
