<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicateGoogleId = DB::table('users')
            ->select('google_id')
            ->whereNotNull('google_id')
            ->groupBy('google_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateGoogleId) {
            throw new RuntimeException(
                'Migrasi dibatalkan karena terdapat google_id duplikat pada tabel users.',
            );
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('google_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['google_id']);
        });
    }
};
