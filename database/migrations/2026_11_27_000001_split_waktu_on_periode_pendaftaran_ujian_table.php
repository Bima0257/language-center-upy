<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->date('tanggal_dibuka')->nullable()->after('nama');
            $table->time('jam_dibuka')->nullable()->after('tanggal_dibuka');
            $table->date('tanggal_ditutup')->nullable()->after('jam_dibuka');
            $table->time('jam_ditutup')->nullable()->after('tanggal_ditutup');
        });

        DB::table('periode_pendaftaran_ujian')
            ->orderBy('id')
            ->chunk(500, function ($rows): void {
                foreach ($rows as $row) {
                    $dibuka = Carbon::parse($row->dibuka_pada);
                    $ditutup = Carbon::parse($row->ditutup_pada);

                    DB::table('periode_pendaftaran_ujian')
                        ->where('id', $row->id)
                        ->update([
                            'tanggal_dibuka' => $dibuka->toDateString(),
                            'jam_dibuka' => $dibuka->format('H:i:s'),
                            'tanggal_ditutup' => $ditutup->toDateString(),
                            'jam_ditutup' => $ditutup->format('H:i:s'),
                        ]);
                }
            });

        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->dropIndex('periode_pendaftaran_ujian_aktif_dibuka_pada_ditutup_pada_index');
        });

        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->date('tanggal_dibuka')->nullable(false)->change();
            $table->time('jam_dibuka')->nullable(false)->change();
            $table->date('tanggal_ditutup')->nullable(false)->change();
            $table->time('jam_ditutup')->nullable(false)->change();
        });

        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->dropColumn(['dibuka_pada', 'ditutup_pada']);
        });

        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->index(
                ['aktif', 'tanggal_dibuka', 'tanggal_ditutup'],
                'periode_pendaftaran_ujian_aktif_tanggal_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->dropIndex('periode_pendaftaran_ujian_aktif_tanggal_index');
        });

        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->dateTime('dibuka_pada')->nullable()->after('nama');
            $table->dateTime('ditutup_pada')->nullable()->after('dibuka_pada');
        });

        DB::table('periode_pendaftaran_ujian')
            ->orderBy('id')
            ->chunk(500, function ($rows): void {
                foreach ($rows as $row) {
                    $dibuka = Carbon::parse($row->tanggal_dibuka.' '.$row->jam_dibuka);
                    $ditutup = Carbon::parse($row->tanggal_ditutup.' '.$row->jam_ditutup);

                    DB::table('periode_pendaftaran_ujian')
                        ->where('id', $row->id)
                        ->update([
                            'dibuka_pada' => $dibuka,
                            'ditutup_pada' => $ditutup,
                        ]);
                }
            });

        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->dateTime('dibuka_pada')->nullable(false)->change();
            $table->dateTime('ditutup_pada')->nullable(false)->change();
        });

        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->dropColumn(['tanggal_dibuka', 'jam_dibuka', 'tanggal_ditutup', 'jam_ditutup']);
        });

        Schema::table('periode_pendaftaran_ujian', function (Blueprint $table): void {
            $table->index(
                ['aktif', 'dibuka_pada', 'ditutup_pada'],
                'periode_pendaftaran_ujian_aktif_dibuka_pada_ditutup_pada_index',
            );
        });
    }
};
