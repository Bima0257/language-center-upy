<?php

namespace Tests\Feature\NilaiOffline;

use App\Enums\JenisSection;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Role;
use App\Models\Section;
use App\Models\SesiUjian;
use App\Models\SkemaPenilaian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use App\Modules\Penilaian\Services\LayananAturanPenilaian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NilaiOfflineTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $peserta;

    private Ujian $ujianOffline;

    private PeriodeUjian $periodeUjian;

    private SlotUjian $slotUjian;

    private PendaftaranUjian $pendaftaranUjian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $this->ujianOffline = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Offline Nilai Manual',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 0,
            'aktif' => true,
        ]);

        $this->periodeUjian = PeriodeUjian::create([
            'ujian_id' => $this->ujianOffline->id,
            'judul' => 'Periode Nilai Manual',
            'tanggal_mulai' => now()->subDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'aktif' => true,
        ]);

        $this->slotUjian = SlotUjian::create([
            'periode_ujian_id' => $this->periodeUjian->id,
            'tanggal' => now()->subDay()->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '12:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $this->pendaftaranUjian = PendaftaranUjian::create([
            'slot_ujian_id' => $this->slotUjian->id,
            'pengguna_id' => $this->peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    private function masukSebagaiAdmin(): Pengguna
    {
        return $this->masukSebagai('admin');
    }

    /**
     * @return array<string, float>
     */
    private function nilaiPerSection(float $listening, float $reading): array
    {
        $snapshot = app(LayananAturanPenilaian::class)
            ->snapshotProgram($this->ujianOffline->program_tes_id);
        $nilai = [];

        foreach ($snapshot['aturan'] as $aturan) {
            $nama = strtolower((string) ($aturan['nama_section'] ?? ''));
            $nilai[(string) $aturan['section_id']] = str_contains($nama, 'listen')
                || str_contains($nama, 'menyimak')
                ? $listening
                : $reading;
        }

        return $nilai;
    }

    private function sectionId(string $nama): string
    {
        $snapshot = app(LayananAturanPenilaian::class)
            ->snapshotProgram($this->ujianOffline->program_tes_id);

        foreach ($snapshot['aturan'] as $aturan) {
            if (($aturan['nama_section'] ?? null) === $nama) {
                return (string) $aturan['section_id'];
            }
        }

        $this->fail("Section {$nama} tidak ditemukan.");
    }

    public function test_admin_melihat_ringkasan_program_tes_pada_halaman_awal(): void
    {
        $this->masukSebagaiAdmin();

        $page = $this->get(route('admin.nilai-offline.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/NilaiOffline/index', $page['component']);
        $this->assertNull($page['props']['programTesTerpilih']);
        $this->assertNull($page['props']['pendaftaranUjian']);

        $ringkasan = collect($page['props']['ringkasanProgramTes'])
            ->firstWhere('id', $this->ujianOffline->program_tes_id);

        $this->assertNotNull($ringkasan);
        $this->assertSame(1, $ringkasan['jumlahPeserta']);
    }

    public function test_detail_menampilkan_peserta_program_tes_terpilih(): void
    {
        $this->masukSebagaiAdmin();

        $page = $this->get(route('admin.nilai-offline.daftar', [
            'program_tes_id' => $this->ujianOffline->program_tes_id,
        ]))->assertOk()->inertiaPage();

        $this->assertSame('Admin/NilaiOffline/index', $page['component']);
        $this->assertSame($this->ujianOffline->program_tes_id, $page['props']['programTesTerpilih']['id']);
        $this->assertSame($this->pendaftaranUjian->id, $page['props']['pendaftaranUjian']['data'][0]['id']);
        $this->assertNotEmpty($page['props']['pendaftaranUjian']['data'][0]['sections']);
        $this->assertSame(400.0, (float) $page['props']['pendaftaranUjian']['data'][0]['total_maksimum']);
        $this->assertTrue($page['props']['pendaftaranUjian']['data'][0]['bisa_dinilai']);
    }

    public function test_filter_ui_status_dan_ujian_memakai_prefix_f(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect();

        $this->get(route('admin.nilai-offline.daftar', [
            'program_tes_id' => $this->ujianOffline->program_tes_id,
            'f_status_nilai' => 'sudah',
            'f_ujian_id' => $this->ujianOffline->id,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/NilaiOffline/index')
                ->has('pendaftaranUjian.data', 1));

        $this->get(route('admin.nilai-offline.daftar', [
            'program_tes_id' => $this->ujianOffline->program_tes_id,
            'f_status_nilai' => 'belum',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/NilaiOffline/index')
                ->has('pendaftaranUjian.data', 0));

        $this->get(route('admin.nilai-offline.daftar', [
            'f_program_tes_id' => $this->ujianOffline->program_tes_id,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('programTesTerpilihId', $this->ujianOffline->program_tes_id));
    }

    public function test_role_tanpa_permission_simpan_tidak_dapat_menyimpan_nilai(): void
    {
        $role = Role::create(['name' => 'nilai-offline-baca', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.nilai-offline.daftar']);
        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole($role);

        $this->actingAs($pengguna)
            ->get(route('admin.nilai-offline.daftar', [
                'program_tes_id' => $this->ujianOffline->program_tes_id,
            ]))
            ->assertOk();

        $this->actingAs($pengguna)
            ->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
                'nilai' => $this->nilaiPerSection(160, 150),
            ])->assertForbidden();

        $this->assertDatabaseMissing('sesi_ujian', [
            'slot_ujian_id' => $this->slotUjian->id,
            'pengguna_id' => $this->peserta->id,
        ]);
    }

    public function test_nilai_ditolak_sebelum_waktu_mulai_ujian(): void
    {
        $this->travelTo(now()->startOfDay()->setTime(8, 0));

        try {
            $this->masukSebagaiAdmin();
            $this->slotUjian->update([
                'tanggal' => now()->toDateString(),
                'waktu_mulai' => '09:00:00',
                'waktu_selesai' => '12:00:00',
            ]);

            $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
                'nilai' => $this->nilaiPerSection(160, 150),
            ])->assertRedirect()->assertSessionHas('error', 'Nilai belum dapat diinput sebelum ujian dimulai.');

            $this->assertDatabaseMissing('sesi_ujian', [
                'slot_ujian_id' => $this->slotUjian->id,
                'pengguna_id' => $this->peserta->id,
            ]);
        } finally {
            $this->travelBack();
        }
    }

    public function test_edit_nilai_mempertahankan_snapshot_identitas_sesi(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(120, 110),
        ])->assertRedirect();

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();
        $snapshotAwal = $sesi->snapshot_identitas;

        $this->peserta->update(['name' => 'Nama Berubah']);
        $this->peserta->profilPeserta->update(['nomor_identitas' => 'ID-BERUBAH']);

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect()->assertSessionHas('success');

        $snapshotBaru = $sesi->fresh()->snapshot_identitas;

        $this->assertSame($snapshotAwal['nama'] ?? null, $snapshotBaru['nama'] ?? null);
        $this->assertSame($snapshotAwal['nomor_identitas'] ?? null, $snapshotBaru['nomor_identitas'] ?? null);
    }

    public function test_total_maksimum_mengikuti_skala_total_skema(): void
    {
        $this->masukSebagaiAdmin();
        $skema = SkemaPenilaian::where('program_tes_id', $this->ujianOffline->program_tes_id)->firstOrFail();
        $skema->update(['skala_total_maksimum' => 500]);

        $page = $this->get(route('admin.nilai-offline.daftar', [
            'program_tes_id' => $this->ujianOffline->program_tes_id,
        ]))->assertOk()->inertiaPage();

        $this->assertSame(500.0, (float) $page['props']['pendaftaranUjian']['data'][0]['total_maksimum']);
    }

    public function test_penyimpanan_ulang_menghapus_error_sertifikat_lama(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(120, 110),
        ])->assertRedirect();

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();
        $sesi->update([
            'sertifikat_gagal_pada' => now(),
            'sertifikat_error' => 'Error lama.',
        ]);

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect()->assertSessionHas('success');

        $sesi->refresh();
        $this->assertNull($sesi->sertifikat_gagal_pada);
        $this->assertNull($sesi->sertifikat_error);
        $this->assertDatabaseHas('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_peserta_tidak_dapat_membuka_halaman_nilai_offline(): void
    {
        $this->masukSebagai('peserta');

        $this->get(route('admin.nilai-offline.daftar'))->assertForbidden();
    }

    public function test_filter_status_nilai_belum_dan_sudah(): void
    {
        $this->masukSebagaiAdmin();

        $this->get(route('admin.nilai-offline.daftar', [
            'program_tes_id' => $this->ujianOffline->program_tes_id,
            'status_nilai' => 'belum',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/NilaiOffline/index')
                ->has('pendaftaranUjian.data', 1));

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect();

        $this->get(route('admin.nilai-offline.daftar', [
            'program_tes_id' => $this->ujianOffline->program_tes_id,
            'status_nilai' => 'sudah',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/NilaiOffline/index')
                ->has('pendaftaranUjian.data', 1));
    }

    public function test_nilai_lulus_menyimpan_sesi_hasil_dan_sertifikat(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect()->assertSessionHas('success');

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();

        $this->assertSame(StatusSesi::SUBMITTED, $sesi->status);
        $this->assertSame(310.0, (float) $sesi->skor_total);
        $this->assertSame(400.0, (float) $sesi->skor_total_maksimum);
        $this->assertTrue($sesi->lulus);
        $this->assertSame('B1-', $sesi->tingkat_cefr);
        $this->assertSame($this->slotUjian->tanggal->toDateString(), $sesi->dimulai_pada->toDateString());
        $this->assertSame(2, $sesi->hasilPenilaian()->count());
        $this->assertTrue((bool) data_get($sesi->hasilPenilaian()->first()->rincian, 'manual', false));
        $this->assertDatabaseHas('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_nilai_tidak_lulus_tidak_menerbitkan_sertifikat(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(120, 110),
        ])->assertRedirect()->assertSessionHas('success');

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();

        $this->assertSame(230.0, (float) $sesi->skor_total);
        $this->assertFalse($sesi->lulus);
        $this->assertSame('A1', $sesi->tingkat_cefr);
        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_nilai_di_luar_rentang_ditolak(): void
    {
        $this->masukSebagaiAdmin();

        $readingId = $this->sectionId('Reading');

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 250),
        ])->assertSessionHasErrors('nilai.'.$readingId);

        $this->assertDatabaseMissing('sesi_ujian', [
            'slot_ujian_id' => $this->slotUjian->id,
            'pengguna_id' => $this->peserta->id,
        ]);
    }

    public function test_pendaftaran_belum_disetujui_ditolak(): void
    {
        $this->masukSebagaiAdmin();
        $this->pendaftaranUjian->update(['status' => StatusPendaftaranUjian::PENDING]);

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('sesi_ujian', [
            'slot_ujian_id' => $this->slotUjian->id,
            'pengguna_id' => $this->peserta->id,
        ]);
    }

    public function test_ujian_online_ditolak(): void
    {
        $this->masukSebagaiAdmin();

        $ujianOnline = Ujian::create([
            'program_tes_id' => $this->ujianOffline->program_tes_id,
            'judul' => 'Ujian Online Bukan Nilai Manual',
            'mode' => 'official',
            'pelaksanaan' => 'online',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujianOnline->id,
            'judul' => 'Periode Online',
            'tanggal_mulai' => now()->subDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => now()->subDay()->toDateString(),
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '14:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $pendaftaran = PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $this->peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $this->post(route('admin.nilai-offline.simpan', $pendaftaran->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('sesi_ujian', [
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $this->peserta->id,
        ]);
    }

    public function test_nilai_dapat_diubah_sebelum_sertifikat_terbit(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(120, 110),
        ])->assertRedirect();

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect()->assertSessionHas('success');

        $sesi->refresh();

        $this->assertSame(310.0, (float) $sesi->skor_total);
        $this->assertTrue($sesi->lulus);
        $this->assertDatabaseHas('sertifikat', ['sesi_ujian_id' => $sesi->id]);
        $this->assertSame(1, SesiUjian::where('slot_ujian_id', $this->slotUjian->id)->count());
    }

    public function test_nilai_terkunci_setelah_sertifikat_aktif(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect();

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(170, 160),
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(310.0, (float) $sesi->fresh()->skor_total);
    }

    public function test_nilai_dapat_diubah_setelah_sertifikat_dicabut(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect();

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();
        $sertifikat = $sesi->sertifikat;
        $this->assertNotNull($sertifikat);

        $sertifikat->update([
            'status' => 'dicabut',
            'dicabut_pada' => now(),
        ]);

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(170, 160),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(330.0, (float) $sesi->fresh()->skor_total);
        $this->assertSame('aktif', $sertifikat->fresh()->status->value);
    }

    public function test_kegagalan_sertifikat_tidak_menghilangkan_nilai(): void
    {
        $this->masukSebagaiAdmin();

        $this->mock(TerbitkanSertifikat::class)
            ->shouldReceive('executeManual')
            ->once()
            ->andThrow(new \RuntimeException('Gagal membuat sertifikat.'));

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect()->assertSessionHas('error');

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();

        $this->assertSame(310.0, (float) $sesi->skor_total);
        $this->assertNotNull($sesi->sertifikat_gagal_pada);
        $this->assertSame('Gagal membuat sertifikat.', $sesi->sertifikat_error);
        $this->assertDatabaseMissing('sertifikat', ['sesi_ujian_id' => $sesi->id]);
    }

    public function test_preview_hasil_admin_menandai_section_sebagai_nilai_manual(): void
    {
        $this->masukSebagaiAdmin();

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $this->nilaiPerSection(160, 150),
        ])->assertRedirect();

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();

        $this->get(route('admin.laporan.hasil.preview', $sesi->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ujian/Hasil/index')
                ->where('sections.0.manual', true)
                ->where('sections.1.manual', true));
    }

    public function test_pemetaan_skor_offline_memakai_system_key_saat_nama_section_diubah(): void
    {
        $this->masukSebagaiAdmin();
        $programTesId = $this->ujianOffline->program_tes_id;

        $listening = Section::where('program_tes_id', $programTesId)
            ->where('system_key', JenisSection::LISTENING->value)
            ->firstOrFail();
        $reading = Section::where('program_tes_id', $programTesId)
            ->where('system_key', JenisSection::READING->value)
            ->firstOrFail();

        $listening->update(['nama' => 'Menyimak']);
        $reading->update(['nama' => 'Membaca']);

        $snapshot = app(LayananAturanPenilaian::class)->snapshotProgram($programTesId);
        $nilai = [];

        foreach ($snapshot['aturan'] as $aturan) {
            $this->assertContains($aturan['system_key'], [
                JenisSection::LISTENING->value,
                JenisSection::READING->value,
            ]);

            $nilai[(string) $aturan['section_id']] = $aturan['system_key'] === JenisSection::LISTENING->value
                ? 160.0
                : 150.0;
        }

        $this->post(route('admin.nilai-offline.simpan', $this->pendaftaranUjian->id), [
            'nilai' => $nilai,
        ])->assertRedirect()->assertSessionHas('success');

        $sesi = SesiUjian::where('slot_ujian_id', $this->slotUjian->id)
            ->where('pengguna_id', $this->peserta->id)
            ->firstOrFail();

        $this->assertSame(160.0, (float) $sesi->skor_menyimak);
        $this->assertSame(150.0, (float) $sesi->skor_membaca);
        $this->assertSame(310.0, (float) $sesi->skor_total);
    }
}
