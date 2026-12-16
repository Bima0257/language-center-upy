<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('section', function (Blueprint $table): void {
            $table->string('system_key', 30)->nullable()->after('nama');
        });

        $pemetaanNama = [
            'listening' => 'listening',
            'menyimak' => 'listening',
            'reading' => 'reading',
            'membaca' => 'reading',
            'speaking' => 'speaking',
            'berbicara' => 'speaking',
            'writing' => 'writing',
            'menulis' => 'writing',
        ];

        $sudahDipakai = [];

        foreach (DB::table('section')->orderBy('urutan')->orderBy('id')->get(['id', 'program_tes_id', 'nama']) as $section) {
            $nama = strtolower(trim((string) $section->nama));
            $systemKey = $pemetaanNama[$nama] ?? null;

            if ($systemKey === null) {
                continue;
            }

            $pasangan = $section->program_tes_id.'|'.$systemKey;

            if (isset($sudahDipakai[$pasangan])) {
                continue;
            }

            DB::table('section')
                ->where('id', $section->id)
                ->update(['system_key' => $systemKey]);

            $sudahDipakai[$pasangan] = true;
        }

        Schema::table('section', function (Blueprint $table): void {
            $table->unique(['program_tes_id', 'system_key'], 'section_program_tes_system_key_unique');
        });
    }

    public function down(): void
    {
        Schema::table('section', function (Blueprint $table): void {
            $table->dropUnique('section_program_tes_system_key_unique');
            $table->dropColumn('system_key');
        });
    }
};
