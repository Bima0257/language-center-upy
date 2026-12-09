<?php

namespace Tests\Feature\Notifikasi;

use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\TipeNotifikasi;
use App\Models\Notifikasi;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengingatUjianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_command_mengirim_pengingat_h1_dan_tidak_duplikat(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $admin = Pengguna::where('email', 'admin@toefl.test')->firstOrFail();
        $tanggal = now()->addDay()->setTime(8, 0);

        $programTes = ProgramTes::firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Pengingat',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Pengingat',
            'tanggal_mulai' => $tanggal->copy()->subDay()->toDateString(),
            'tanggal_selesai' => $tanggal->copy()->addDay()->toDateString(),
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran Pengingat',
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => '00:00:00',
            'tanggal_ditutup' => now()->addDays(2)->toDateString(),
            'jam_ditutup' => '23:59:59',
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $tanggal->toDateString(),
            'waktu_mulai' => $tanggal->format('H:i:s'),
            'waktu_selesai' => $tanggal->copy()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $pendaftaran = PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
            'lokasi_bukti_pembayaran' => 'payments/bukti-pengingat.png',
            'diproses_oleh_id' => $admin->id,
            'diproses_pada' => now(),
        ]);

        $this->artisan('ujian:kirim-pengingat', [
            '--tanggal' => $tanggal->toDateString(),
        ])->assertSuccessful();

        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $peserta->id,
            'tipe' => TipeNotifikasi::PENGINGAT_UJIAN->value,
            'kunci' => "pengingat:{$pendaftaran->id}:h1",
        ]);

        $this->artisan('ujian:kirim-pengingat', [
            '--tanggal' => $tanggal->toDateString(),
        ])->assertSuccessful();

        $this->assertSame(
            1,
            Notifikasi::where('pengguna_id', $peserta->id)
                ->where('tipe', TipeNotifikasi::PENGINGAT_UJIAN->value)
                ->count(),
        );
    }
}
