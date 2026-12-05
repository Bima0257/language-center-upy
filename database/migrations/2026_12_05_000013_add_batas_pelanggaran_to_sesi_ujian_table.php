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
            $table->unsignedSmallInteger('batas_pelanggaran')
                ->nullable()
                ->after('jumlah_pelanggaran');
        });

        DB::table('sesi_ujian')
            ->select(['id', 'ujian_id', 'slot_ujian_id'])
            ->whereNull('batas_pelanggaran')
            ->orderBy('id')
            ->chunkById(500, function ($sesi): void {
                foreach ($sesi as $item) {
                    $programTesId = $item->ujian_id !== null
                        ? DB::table('ujian')->where('id', $item->ujian_id)->value('program_tes_id')
                        : null;

                    if ($programTesId === null && $item->slot_ujian_id !== null) {
                        $programTesId = DB::table('slot_ujian')
                            ->join('periode_ujian', 'periode_ujian.id', '=', 'slot_ujian.periode_ujian_id')
                            ->join('ujian', 'ujian.id', '=', 'periode_ujian.ujian_id')
                            ->where('slot_ujian.id', $item->slot_ujian_id)
                            ->value('ujian.program_tes_id');
                    }

                    if ($programTesId === null) {
                        continue;
                    }

                    $batas = DB::table('program_tes')->where('id', $programTesId)->value('batas_pelanggaran');

                    if ($batas !== null) {
                        DB::table('sesi_ujian')->where('id', $item->id)->update([
                            'batas_pelanggaran' => $batas,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->dropColumn('batas_pelanggaran');
        });
    }
};
