<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat', function (Blueprint $table): void {
            $table->index('diterbitkan_pada');
            $table->index('berlaku_hingga');
        });
    }

    public function down(): void
    {
        Schema::table('sertifikat', function (Blueprint $table): void {
            $table->dropIndex(['diterbitkan_pada']);
            $table->dropIndex(['berlaku_hingga']);
        });
    }
};
