<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('profil_peserta')
            ->where('jenis_peserta', 'dosen')
            ->update([
                'tahun_mulai' => null,
                'institusi' => null,
            ]);

        DB::table('profil_peserta')
            ->where('jenis_peserta', 'umum')
            ->update([
                'fakultas_id' => null,
                'program_studi_id' => null,
                'tahun_mulai' => null,
            ]);

        DB::table('profil_peserta')
            ->whereIn('jenis_peserta', ['mahasiswa', 'dosen'])
            ->update(['institusi' => null]);

        $penggunaIds = DB::table('profil_peserta')->pluck('pengguna_id')->all();

        if ($penggunaIds !== []) {
            DB::table('user_program_studi')->whereIn('user_id', $penggunaIds)->delete();
        }

        DB::table('profil_peserta')
            ->whereIn('jenis_peserta', ['mahasiswa', 'dosen'])
            ->whereNotNull('program_studi_id')
            ->orderBy('id')
            ->chunkById(200, function ($profiles): void {
                $rows = $profiles->map(fn ($profil): array => [
                    'id' => (string) Str::uuid(),
                    'user_id' => $profil->pengguna_id,
                    'program_studi_id' => $profil->program_studi_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all();

                if ($rows !== []) {
                    DB::table('user_program_studi')->insertOrIgnore($rows);
                }
            });
    }

    public function down(): void
    {
        // Normalisasi data identitas tidak dikembalikan otomatis.
    }
};
