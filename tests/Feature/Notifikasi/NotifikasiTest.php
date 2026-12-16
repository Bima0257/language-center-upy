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
use App\Models\Permission;
use App\Models\ProgramTes;
use App\Models\Role;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\Notifikasi\Actions\KirimNotifikasi;
use App\Modules\Notifikasi\DTOs\DataNotifikasiBaru;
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
        return Pengguna::where('email', $peran.'@ept.test')->firstOrFail();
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
            'url' => '/dasbor',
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

        $notifikasi = Notifikasi::where('pengguna_id', $admin->id)
            ->where('tipe', TipeNotifikasi::PESAN_KONTAK_BARU->value)
            ->firstOrFail();

        $this->assertSame('/admin/cms/pesan-kontak', $notifikasi->url);
        $this->assertStringStartsWith('pesan-kontak:', (string) $notifikasi->kunci);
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

    public function test_filter_belum_dibaca_hanya_menampilkan_notifikasi_belum_dibaca(): void
    {
        $peserta = $this->pengguna('peserta');

        $belum = $this->buatNotifikasi($peserta, ['judul' => 'Belum dibaca']);
        $this->buatNotifikasi($peserta, [
            'judul' => 'Sudah dibaca',
            'dibaca_pada' => now(),
        ]);

        $page = $this->actingAs($peserta)
            ->get(route('notifikasi.daftar', ['status' => 'belum']))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('belum', $page['props']['filters']['status']);
        $this->assertCount(1, $page['props']['notifikasi']['data']);
        $this->assertSame($belum->id, $page['props']['notifikasi']['data'][0]['id']);
        $this->assertSame(1, $page['props']['jumlahBelumDibaca']);
    }

    public function test_endpoint_baca_dan_semua_baca_mengembalikan_redirect_untuk_non_json(): void
    {
        $peserta = $this->pengguna('peserta');
        $pertama = $this->buatNotifikasi($peserta);
        $this->buatNotifikasi($peserta, ['judul' => 'Notifikasi kedua']);

        $this->actingAs($peserta)
            ->patch(route('notifikasi.baca', $pertama->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($pertama->fresh()->dibaca_pada);

        $this->actingAs($peserta)
            ->patch(route('notifikasi.semua.baca'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(
            0,
            Notifikasi::where('pengguna_id', $peserta->id)->whereNull('dibaca_pada')->count(),
        );
    }

    public function test_audiens_notifikasi_mengikuti_inheritance_dan_deny_role(): void
    {
        $roleAdmin = Role::findByName('admin');
        $permission = Permission::where('name', 'admin.cms.pesan-kontak.daftar')->firstOrFail();

        $roleWarisan = Role::create(['name' => 'operator-pesan-warisan', 'guard_name' => 'web']);
        $roleWarisan->parents()->attach($roleAdmin->id);
        $penggunaWarisan = Pengguna::factory()->create(['email' => 'warisan@ept.test']);
        $penggunaWarisan->assignRole($roleWarisan);

        $roleDitolak = Role::create(['name' => 'operator-pesan-ditolak', 'guard_name' => 'web']);
        $roleDitolak->parents()->attach($roleAdmin->id);
        $roleDitolak->deniedPermissions()->attach($permission->id);
        $penggunaDitolak = Pengguna::factory()->create(['email' => 'ditolak@ept.test']);
        $penggunaDitolak->assignRole($roleDitolak);

        $this->post(route('kontak.kirim'), [
            'nama' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'subjek' => SubjekPesanKontak::INFORMASI_PROGRAM_TES->value,
            'pesan' => 'Mohon informasi jadwal program tes.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $penggunaWarisan->id,
            'tipe' => TipeNotifikasi::PESAN_KONTAK_BARU->value,
        ]);
        $this->assertDatabaseMissing('notifikasi', [
            'pengguna_id' => $penggunaDitolak->id,
            'tipe' => TipeNotifikasi::PESAN_KONTAK_BARU->value,
        ]);
    }

    public function test_url_notifikasi_dinormalisasi_menjadi_path_relatif_dan_aman(): void
    {
        $admin = $this->pengguna('admin');

        $absolut = $this->buatNotifikasi($admin, [
            'judul' => 'URL absolut',
            'url' => route('admin.cms.pesan-kontak.daftar').'?sumber=uji#bagian',
        ]);
        $relatif = $this->buatNotifikasi($admin, [
            'judul' => 'URL relatif',
            'url' => '/dasbor?tab=hasil',
        ]);
        $tidakAman = $this->buatNotifikasi($admin, [
            'judul' => 'URL tidak aman',
            'url' => 'javascript:alert(1)',
        ]);

        $terbaru = collect(
            $this->actingAs($admin)
                ->getJson(route('notifikasi.ringkasan'))
                ->assertOk()
                ->json('terbaru'),
        )->keyBy('id');

        $this->assertSame(
            '/admin/cms/pesan-kontak?sumber=uji#bagian',
            $terbaru[$absolut->id]['url'],
        );
        $this->assertSame('/dasbor?tab=hasil', $terbaru[$relatif->id]['url']);
        $this->assertNull($terbaru[$tidakAman->id]['url']);
    }

    public function test_kirim_notifikasi_idempoten_dan_aman_terhadap_data_tidak_valid(): void
    {
        $peserta = $this->pengguna('peserta');
        $aksi = app(KirimNotifikasi::class);
        $data = new DataNotifikasiBaru(
            penggunaIds: [$peserta->id, $peserta->id],
            tipe: TipeNotifikasi::HASIL_UJIAN_TERSEDIA,
            judul: 'Hasil ujian tersedia',
            pesan: 'Hasil ujian Anda sudah dapat dilihat.',
            url: '/dasbor',
            kunci: 'uji-idempoten:'.$peserta->id,
        );

        $this->assertSame(1, $aksi->executeBanyak([$data]));
        $this->assertSame(0, $aksi->executeBanyak([$data]));
        $this->assertSame(
            1,
            Notifikasi::where('pengguna_id', $peserta->id)
                ->where('kunci', 'uji-idempoten:'.$peserta->id)
                ->count(),
        );

        $dataTidakValid = new DataNotifikasiBaru(
            penggunaIds: [$peserta->id],
            tipe: TipeNotifikasi::HASIL_UJIAN_TERSEDIA,
            judul: 'Data tidak valid',
            pesan: 'Data tidak valid',
            data: ['nilai' => "\xB1\x31"],
            kunci: 'uji-tidak-valid:'.$peserta->id,
        );

        $this->assertSame(0, $aksi->executeBanyak([$dataTidakValid]));
        $this->assertDatabaseMissing('notifikasi', [
            'kunci' => 'uji-tidak-valid:'.$peserta->id,
        ]);
    }

    public function test_command_bersihkan_notifikasi_membersihkan_yang_sudah_dibaca_saja(): void
    {
        $peserta = $this->pengguna('peserta');

        $lamaDibaca = $this->buatNotifikasi($peserta, [
            'judul' => 'Lama sudah dibaca',
            'dibaca_pada' => now()->subDays(100),
        ]);
        $baruDibaca = $this->buatNotifikasi($peserta, [
            'judul' => 'Baru sudah dibaca',
            'dibaca_pada' => now()->subDays(10),
        ]);
        $lamaBelumDibaca = $this->buatNotifikasi($peserta, ['judul' => 'Lama belum dibaca']);

        $this->artisan('notifikasi:bersihkan', ['--hari' => 90])
            ->expectsOutput('1 notifikasi sudah dibaca dibersihkan.')
            ->assertSuccessful();

        $this->assertDatabaseMissing('notifikasi', ['id' => $lamaDibaca->id]);
        $this->assertDatabaseHas('notifikasi', ['id' => $baruDibaca->id]);
        $this->assertDatabaseHas('notifikasi', ['id' => $lamaBelumDibaca->id]);
    }
}
