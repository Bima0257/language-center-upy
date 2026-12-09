<?php

namespace Tests\Feature\Notifikasi;

use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\SubjekPesanKontak;
use App\Enums\TipeNotifikasi;
use App\Models\Notifikasi;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\PendaftaranUjian\Services\LayananPendaftaranUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function pengguna(string $peran): Pengguna
    {
        return Pengguna::where('email', $peran.'@toefl.test')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatNotifikasi(Pengguna $pengguna, array $override = []): Notifikasi
    {
        return Notifikasi::create([
            'pengguna_id' => $pengguna->id,
            'tipe' => TipeNotifikasi::HASIL_UJIAN_TERSEDIA,
            'judul' => 'Hasil ujian tersedia',
            'pesan' => 'Hasil ujian Anda sudah dapat dilihat.',
            'url' => '/ujian/riwayat',
            ...$override,
        ]);
    }

    private function buatSlot(Carbon $tanggal, int $kapasitas = 30): SlotUjian
    {
        $programTes = ProgramTes::firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Notifikasi',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Notifikasi',
            'tanggal_mulai' => $tanggal->copy()->subDay()->toDateString(),
            'tanggal_selesai' => $tanggal->copy()->addDay()->toDateString(),
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran Notifikasi',
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => now()->subDay()->format('H:i:s'),
            'tanggal_ditutup' => now()->addDays(2)->toDateString(),
            'jam_ditutup' => now()->addDays(2)->format('H:i:s'),
            'aktif' => true,
        ]);

        return SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => $tanggal->toDateString(),
            'waktu_mulai' => $tanggal->format('H:i:s'),
            'waktu_selesai' => $tanggal->copy()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => $kapasitas,
            'aktif' => true,
        ]);
    }

    private function buatPendaftaran(
        SlotUjian $slot,
        Pengguna $pengguna,
        StatusPendaftaranUjian $status = StatusPendaftaranUjian::PENDING,
    ): PendaftaranUjian {
        return PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $pengguna->id,
            'status' => $status,
            'lokasi_bukti_pembayaran' => 'payments/bukti-notifikasi.png',
        ]);
    }

    public function test_daftar_notifikasi_hanya_menampilkan_milik_pengguna(): void
    {
        $peserta = $this->pengguna('peserta');
        $admin = $this->pengguna('admin');

        $milikPeserta = $this->buatNotifikasi($peserta);
        $this->buatNotifikasi($admin, ['judul' => 'Notifikasi admin']);

        $page = $this->actingAs($peserta)
            ->get(route('notifikasi.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Notifikasi/index', $page['component']);
        $this->assertCount(1, $page['props']['notifikasi']['data']);
        $this->assertSame($milikPeserta->id, $page['props']['notifikasi']['data'][0]['id']);
        $this->assertSame(1, $page['props']['jumlahBelumDibaca']);
    }

    public function test_ringkasan_menghitung_notifikasi_belum_dibaca(): void
    {
        $peserta = $this->pengguna('peserta');

        $this->buatNotifikasi($peserta);
        $this->buatNotifikasi($peserta, ['judul' => 'Notifikasi kedua']);
        $this->buatNotifikasi($peserta, [
            'judul' => 'Sudah dibaca',
            'dibaca_pada' => now(),
        ]);

        $this->actingAs($peserta)
            ->getJson(route('notifikasi.ringkasan'))
            ->assertOk()
            ->assertJsonPath('jumlah_belum_dibaca', 2)
            ->assertJsonCount(3, 'terbaru');
    }

    public function test_pengguna_dapat_menandai_notifikasi_miliknya(): void
    {
        $peserta = $this->pengguna('peserta');
        $notifikasi = $this->buatNotifikasi($peserta);

        $this->actingAs($peserta)
            ->patchJson(route('notifikasi.baca', $notifikasi->id))
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertNotNull($notifikasi->fresh()->dibaca_pada);
    }

    public function test_pengguna_tidak_dapat_menandai_notifikasi_milik_orang_lain(): void
    {
        $peserta = $this->pengguna('peserta');
        $admin = $this->pengguna('admin');
        $notifikasi = $this->buatNotifikasi($admin);

        $this->actingAs($peserta)
            ->patchJson(route('notifikasi.baca', $notifikasi->id))
            ->assertNotFound();

        $this->assertNull($notifikasi->fresh()->dibaca_pada);
    }

    public function test_pengguna_dapat_menandai_semua_notifikasi_dibaca(): void
    {
        $peserta = $this->pengguna('peserta');

        $this->buatNotifikasi($peserta);
        $this->buatNotifikasi($peserta, ['judul' => 'Notifikasi kedua']);

        $this->actingAs($peserta)
            ->patchJson(route('notifikasi.semua.baca'))
            ->assertOk()
            ->assertJsonPath('jumlah', 2);

        $this->assertSame(
            0,
            Notifikasi::where('pengguna_id', $peserta->id)->whereNull('dibaca_pada')->count(),
        );
    }

    public function test_pesan_kontak_mengirim_notifikasi_ke_admin(): void
    {
        $this->post(route('kontak.kirim'), [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'subjek' => SubjekPesanKontak::INFORMASI_PROGRAM_TES->value,
            'pesan' => 'Saya ingin bertanya tentang program tes.',
        ])->assertSessionHas('success');

        $admin = $this->pengguna('admin');

        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $admin->id,
            'tipe' => TipeNotifikasi::PESAN_KONTAK_BARU->value,
        ]);
    }

    public function test_pendaftaran_disetujui_mengirim_notifikasi_ke_peserta(): void
    {
        $peserta = $this->pengguna('peserta');
        $admin = $this->pengguna('admin');
        $slot = $this->buatSlot(now()->addDays(2)->setTime(8, 0));
        $pendaftaran = $this->buatPendaftaran($slot, $peserta);

        app(LayananPendaftaranUjian::class)->setujui($pendaftaran->id, $admin->id);

        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $peserta->id,
            'tipe' => TipeNotifikasi::PENDAFTARAN_DISETUJUI->value,
        ]);
    }

    public function test_pendaftaran_ditolak_mengirim_notifikasi_ke_peserta(): void
    {
        $peserta = $this->pengguna('peserta');
        $admin = $this->pengguna('admin');
        $slot = $this->buatSlot(now()->addDays(2)->setTime(8, 0));
        $pendaftaran = $this->buatPendaftaran($slot, $peserta);

        app(LayananPendaftaranUjian::class)->tolak(
            $pendaftaran->id,
            $admin->id,
            'Bukti pembayaran tidak valid.',
        );

        $notifikasi = Notifikasi::where('pengguna_id', $peserta->id)
            ->where('tipe', TipeNotifikasi::PENDAFTARAN_DITOLAK->value)
            ->firstOrFail();

        $this->assertStringContainsString('Bukti pembayaran tidak valid.', $notifikasi->pesan);
    }
}
