<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materi_soal', function (Blueprint $table): void {
            $table->integer('urutan')->default(0);
        });

        foreach (DB::table('materi_soal')->distinct()->pluck('bank_soal_id') as $bankSoalId) {
            $urutan = 1;
            $materiIds = DB::table('materi_soal')
                ->where('bank_soal_id', $bankSoalId)
                ->orderBy('created_at')
                ->orderBy('id')
                ->pluck('id');

            foreach ($materiIds as $materiId) {
                DB::table('materi_soal')
                    ->where('id', $materiId)
                    ->update(['urutan' => $urutan++]);
            }
        }

        Schema::table('materi_soal', function (Blueprint $table): void {
            $table->index(['bank_soal_id', 'urutan'], 'materi_soal_bank_urutan_index');
        });
    }

    public function down(): void
    {
        Schema::table('materi_soal', function (Blueprint $table): void {
            $table->dropIndex('materi_soal_bank_urutan_index');
            $table->dropColumn('urutan');
        });
    }
};
