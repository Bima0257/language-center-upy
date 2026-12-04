<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat', function (Blueprint $table): void {
            $table->enum('status', ['aktif', 'dicabut'])
                ->default('aktif')
                ->after('berlaku_hingga');
            $table->timestamp('dicabut_pada')->nullable()->after('status');
            $table->foreignUuid('dicabut_oleh_id')
                ->nullable()
                ->after('dicabut_pada')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('alasan_pencabutan')->nullable()->after('dicabut_oleh_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('sertifikat', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('dicabut_oleh_id');
            $table->dropColumn(['status', 'dicabut_pada', 'alasan_pencabutan']);
        });
    }
};
