<?php

namespace Tests\Feature\Ujian;

use App\Enums\StatusSesi;
use App\Models\Pengguna;
use App\Models\SesiPartUjian;
use App\Models\SesiUjian;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeluarTryoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $email): Pengguna
    {
        $pengguna = Pengguna::where('email', $email)->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    public function test_peserta_dapat_keluar_dari_tryout_dan_memulai_ulang(): void
    {
        $peserta = $this->masukSebagai('peserta@ept.test');
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $this->post('/ujian/tryout/'.$ujian->id.'/mulai')->assertRedirect();

        $sesi = SesiUjian::where('ujian_id', $ujian->id)
            ->where('pengguna_id', $peserta->id)
            ->where('status', StatusSesi::IN_PROGRESS)
            ->firstOrFail();

        $this->assertGreaterThan(
            0,
            SesiPartUjian::where('sesi_ujian_id', $sesi->id)->whereNull('selesai_pada')->count(),
        );

        $this->post('/ujian/sesi/'.$sesi->id.'/keluar')
            ->assertRedirect(route('ujian.tersedia'))
            ->assertSessionHas('success', 'Kamu telah keluar dari tryout.');

        $sesi->refresh();
        $this->assertSame(StatusSesi::TERMINATED, $sesi->status);
        $this->assertNotNull($sesi->dihentikan_pada);
        $this->assertSame('Peserta keluar dari tryout.', $sesi->alasan_penghentian);
        $this->assertSame(
            0,
            SesiPartUjian::where('sesi_ujian_id', $sesi->id)->whereNull('selesai_pada')->count(),
        );
        $this->assertDatabaseMissing('hasil_penilaian', ['sesi_ujian_id' => $sesi->id]);

        $this->post('/ujian/tryout/'.$ujian->id.'/mulai')->assertRedirect();

        $sesiBaru = SesiUjian::where('ujian_id', $ujian->id)
            ->where('pengguna_id', $peserta->id)
            ->where('status', StatusSesi::IN_PROGRESS)
            ->firstOrFail();

        $this->assertNotSame($sesi->id, $sesiBaru->id);
    }

    public function test_ujian_resmi_tidak_dapat_keluar_lewat_endpoint_tryout(): void
    {
        $peserta = $this->masukSebagai('peserta@ept.test');
        $ujian = Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();
        $slot = $ujian->periodeUjian()->firstOrFail()->slotUjian()->firstOrFail();

        $sesi = SesiUjian::create([
            'slot_ujian_id' => $slot->id,
            'ujian_id' => $ujian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::IN_PROGRESS,
            'dimulai_pada' => now(),
        ]);

        $this->post('/ujian/sesi/'.$sesi->id.'/keluar')
            ->assertSessionHas('error', 'Ujian resmi tidak dapat keluar melalui fitur tryout.');

        $this->assertSame(StatusSesi::IN_PROGRESS, $sesi->fresh()->status);
        $this->assertNull($sesi->fresh()->dihentikan_pada);
    }

    public function test_pengguna_lain_tidak_dapat_keluar_dari_tryout_milik_peserta(): void
    {
        $peserta = $this->masukSebagai('peserta@ept.test');
        $ujian = Ujian::where('judul', 'Ujian Tryout EPT')->firstOrFail();

        $this->post('/ujian/tryout/'.$ujian->id.'/mulai')->assertRedirect();

        $sesi = SesiUjian::where('ujian_id', $ujian->id)
            ->where('pengguna_id', $peserta->id)
            ->where('status', StatusSesi::IN_PROGRESS)
            ->firstOrFail();

        $this->post('/logout');
        $this->masukSebagai('demo-peserta@ept.test');

        $this->post('/ujian/sesi/'.$sesi->id.'/keluar')->assertForbidden();
        $this->assertSame(StatusSesi::IN_PROGRESS, $sesi->fresh()->status);
    }
}
