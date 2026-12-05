<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kontak', function (Blueprint $table): void {
            $table->string('maps_embed_url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kontak', function (Blueprint $table): void {
            $table->dropColumn('maps_embed_url');
        });
    }
};
