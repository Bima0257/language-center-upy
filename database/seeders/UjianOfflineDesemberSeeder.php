<?php

namespace Database\Seeders;

use App\Enums\LingkupUjian;
use App\Enums\ModeUjian;
use App\Enums\PelaksanaanUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UjianOfflineDesemberSeeder extends Seeder
{
    private const JUDUL_UJIAN = 'Ujian Resmi Offline EPT Desember 2026';

    private const JUDUL_PERIODE = 'Periode Ujian Offline EPT 7-11 Desember 2026';

    private const NAMA_PENDAFTARAN = 'Pendaftaran Ujian Offline EPT Desember 2026';

    private const PREFIKS_NIM = '240001';

    private const JUMLAH_PESERTA = 30;

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->warn('UjianOfflineDesemberSeeder hanya untuk testing. Dibatalkan di production.');

            return;
        }

        $this->call(PesertaAngkatanTestingSeeder::class);

        $ept = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $pbi = ProgramStudi::where('kode', 'PBI')->firstOrFail();
        $admin = $this->buatAdmin();

        $ujian = $this->buatUjian($ept, $pbi);
        $periode = $this->buatPeriode($ujian);
        $slot = $this->buatSlot($periode);
        $peserta = $this->ambilPeserta($pbi);

        $this->aturWaktuPeserta($peserta);

        foreach ($peserta->values() as $index => $pengguna) {
            $this->buatPendaftaran($index, $pengguna, $slot, $admin);
        }

        $this->command->info('UjianOfflineDesemberSeeder selesai.');
        $this->command->info(
            'Ujian: '.self::JUDUL_UJIAN
            .' | Peserta approved: '.$peserta->count()
            .' | Sesi dibuat: 0 (siap input nilai manual)',
        );
    }

    private function buatAdmin(): Pengguna
    {
        $admin = Pengguna::firstOrCreate(
            ['email' => 'admin@ept.test'],
            [
                'name' => 'Admin Ujian Offline',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'aktif' => true,
            ],
        );

        $admin->syncRoles(['admin']);

        return $admin;
    }

    private function buatUjian(ProgramTes $ept, ProgramStudi $pbi): Ujian
    {
        $ujian = Ujian::updateOrCreate(
            ['judul' => self::JUDUL_UJIAN],
            [
                'program_tes_id' => $ept->id,
                'deskripsi' => 'Data simulasi ujian resmi offline EPT Desember 2026 untuk pengujian input nilai manual.',
                'mode' => ModeUjian::OFFICIAL->value,
                'pelaksanaan' => PelaksanaanUjian::OFFLINE->value,
                'lingkup' => LingkupUjian::PRODI->value,
                'durasi_menit' => 120,
                'aktif' => true,
            ],
        );

        $ujian->programStudi()->sync([$pbi->id]);
        $this->aturWaktu($ujian, '2026-11-15 09:00:00');

        return $ujian;
    }

    private function buatPeriode(Ujian $ujian): PeriodeUjian
    {
        $periode = PeriodeUjian::updateOrCreate(
            ['ujian_id' => $ujian->id, 'judul' => self::JUDUL_PERIODE],
            [
                'tanggal_mulai' => '2026-12-07',
                'tanggal_selesai' => '2026-12-11',
                'aktif' => false,
            ],
        );

        PeriodePendaftaranUjian::updateOrCreate(
            ['periode_ujian_id' => $periode->id],
            [
                'nama' => self::NAMA_PENDAFTARAN,
                'tanggal_dibuka' => '2026-12-01',
                'jam_dibuka' => '00:00:00',
                'tanggal_ditutup' => '2026-12-09',
                'jam_ditutup' => '23:59:59',
                'aktif' => false,
                'catatan' => 'Data simulasi pendaftaran ujian offline Desember 2026.',
            ],
        );

        $this->aturWaktu($periode, '2026-11-15 09:10:00');

        return $periode;
    }

    private function buatSlot(PeriodeUjian $periode): SlotUjian
    {
        $slot = SlotUjian::query()
            ->where('periode_ujian_id', $periode->id)
            ->whereDate('tanggal', '2026-12-11')
            ->where('waktu_mulai', '09:00:00')
            ->first();

        if ($slot === null) {
            $slot = new SlotUjian([
                'periode_ujian_id' => $periode->id,
                'tanggal' => '2026-12-11',
                'waktu_mulai' => '09:00:00',
            ]);
        }

        $slot->fill([
            'waktu_selesai' => '12:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => self::JUMLAH_PESERTA,
            'aktif' => false,
        ])->save();

        $this->aturWaktu($slot, '2026-11-15 09:15:00');

        return $slot;
    }

    /**
     * @return Collection<int, Pengguna>
     */
    private function ambilPeserta(ProgramStudi $pbi): Collection
    {
        $peserta = Pengguna::query()
            ->whereHas(
                'profilPeserta',
                fn ($query) => $query
                    ->where('program_studi_id', $pbi->id)
                    ->where('nomor_identitas', 'like', self::PREFIKS_NIM.'%'),
            )
            ->orderBy('name')
            ->get();

        if ($peserta->count() !== self::JUMLAH_PESERTA) {
            throw new RuntimeException(
                'Jumlah peserta PBI angkatan 2024 harus '.self::JUMLAH_PESERTA
                .', ditemukan '.$peserta->count().'. Jalankan PesertaAngkatanTestingSeeder terlebih dahulu.',
            );
        }

        return $peserta;
    }

    /**
     * @param  Collection<int, Pengguna>  $peserta
     */
    private function aturWaktuPeserta(Collection $peserta): void
    {
        DB::table('users')
            ->whereIn('id', $peserta->pluck('id')->all())
            ->update([
                'created_at' => '2024-08-01 08:00:00',
                'updated_at' => '2026-12-08 17:30:00',
            ]);
    }

    private function buatPendaftaran(
        int $index,
        Pengguna $pengguna,
        SlotUjian $slot,
        Pengguna $admin,
    ): void {
        $waktuDaftar = Carbon::parse('2026-12-08 08:00:00')->addMinutes($index * 15);
        $waktuProses = Carbon::parse('2026-12-08 16:30:00')->addMinutes($index * 2);

        $pendaftaran = PendaftaranUjian::updateOrCreate(
            [
                'slot_ujian_id' => $slot->id,
                'pengguna_id' => $pengguna->id,
            ],
            [
                'status' => StatusPendaftaranUjian::APPROVED->value,
                'lokasi_bukti_pembayaran' => null,
                'nama_asli_bukti_pembayaran' => null,
                'tipe_mime_bukti_pembayaran' => null,
                'ukuran_bukti_pembayaran' => null,
                'catatan_admin' => 'Data simulasi: pendaftaran ujian offline disetujui.',
                'diproses_oleh_id' => $admin->id,
                'diproses_pada' => $waktuProses,
            ],
        );

        $this->aturWaktu(
            $pendaftaran,
            $waktuDaftar->format('Y-m-d H:i:s'),
            $waktuProses->format('Y-m-d H:i:s'),
        );

        $profil = $pengguna->profilPeserta;
        $profil?->update(['identitas_terkunci_pada' => $waktuProses]);

        if ($profil !== null) {
            $this->aturWaktu(
                $profil,
                '2024-08-01 08:10:00',
                $waktuProses->format('Y-m-d H:i:s'),
            );
        }
    }

    private function aturWaktu(Model $model, string $dibuat, ?string $diperbarui = null): void
    {
        DB::table($model->getTable())
            ->where($model->getKeyName(), $model->getKey())
            ->update([
                'created_at' => $dibuat,
                'updated_at' => $diperbarui ?? $dibuat,
            ]);
    }
}
