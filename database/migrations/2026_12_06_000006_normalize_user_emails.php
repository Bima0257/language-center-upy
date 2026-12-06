<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicateNormalizedEmail = DB::table('users')
            ->selectRaw('LOWER(TRIM(email)) AS normalized_email')
            ->groupByRaw('LOWER(TRIM(email))')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateNormalizedEmail) {
            throw new RuntimeException(
                'Migrasi dibatalkan karena terdapat email users yang sama setelah normalisasi.',
            );
        }

        DB::table('users')->update([
            'email' => new Expression('LOWER(TRIM(email))'),
        ]);
    }

    public function down(): void
    {
        // Normalisasi email tidak dapat dibalik tanpa menyimpan nilai sebelumnya.
    }
};
