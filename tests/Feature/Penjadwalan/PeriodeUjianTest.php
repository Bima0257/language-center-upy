<?php

namespace Tests\Feature\Penjadwalan;

use App\Enums\StatusPendaftaranUjian;
use App\Models\BankSoal;
use App\Models\PartUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodeUjianTest extends TestCase
{
    use RefreshDatabase;

    private Ujian $ujianResmi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->ujianResmi = Ujian::create([
            'program_tes_id' => ProgramTes::where('nama', 'EPT')->firstOrFail()->id,
            'judul' => 'Ujian Resmi Penjadwalan',
            'mode' => 'official',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();
        $section = Section::where('program_tes_id', $this->ujianResmi->program_tes_id)
            ->where('nama', 'Reading')
            ->firstOrFail();
        $soal = Soal::where('bank_soal_id', $bankSoal->id)
            ->where('section_id', $section->id)
            ->firstOrFail();
        $part = PartUjian::create([
            'ujian_id' => $this->ujianResmi->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'judul' => 'Reading Section',
            'urutan' => 1,
            'jumlah_soal' => 1,
        ]);
        $part->soalPartUjian()->create([
            'soal_id' => $soal->id,
            'urutan' => 1,
        ]);

        PeriodeUjian::create([
            'ujian_id' => $this->ujianResmi->id,
            'judul' => 'Periode Resmi Awal',
            'tanggal_mulai' => now()->addDays(40)->toDateString(),
            'tanggal_selesai' => now()->addDays(42)->toDateString(),
            'aktif' => true,
        ]);
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@toefl.test')->first();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    private function ujian(): Ujian
    {
        return $this->ujianResmi;
    }

    private function atributPeriode(array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Gelombang Baru',
            'tanggal_mulai' => now()->addDays(7)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(9)->format('Y-m-d'),
        ], $overrides);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/periode-ujian')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/periode-ujian')->assertForbidden();
    }

    public function test_admin_dapat_mengakses_semua_periode_ujian(): void
    {
        $this->masukSebagai('admin');

        $this->get('/admin/periode-ujian')->assertOk();
    }

    public function test_admin_melihat_ringkasan_periode_per_program_tes(): void
    {
        $this->masukSebagai('admin');

        $page = $this->get('/admin/periode-ujian')
            ->assertOk()
            ->inertiaPage();

        $ringkasan = collect($page['props']['ringkasanProgramTes'])
            ->firstWhere('id', $this->ujian()->program_tes_id);

        $this->assertNull($page['props']['programTesTerpilihId']);
        $this->assertNotNull($ringkasan);
        $this->assertGreaterThanOrEqual(1, $ringkasan['jumlahUjian']);
        $this->assertGreaterThanOrEqual(1, $ringkasan['jumlahPeriode']);
    }

    public function test_admin_melihat_ringkasan_ujian_per_program_tes(): void
    {
        $this->masukSebagai('admin');

        $ujian = $this->ujian();
        $programTes = $ujian->programTes;
        $page = $this->get('/admin/periode-ujian?program_tes_id='.$programTes->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($programTes->id, $page['props']['programTesTerpilihId']);
        $this->assertSame($programTes->id, $page['props']['programTesTerpilih']['id']);
        $this->assertNull($page['props']['ujianTerpilihId']);
        $this->assertEmpty($page['props']['periodeUjian']['data']);
        $ringkasanUjian = collect($page['props']['ringkasanUjian'])
            ->firstWhere('id', $ujian->id);

        $this->assertNotNull($ringkasanUjian);
        $this->assertSame($ujian->judul, $ringkasanUjian['judul']);
        $this->assertGreaterThanOrEqual(1, $ringkasanUjian['jumlahPeriode']);
    }

    public function test_admin_dapat_membuka_daftar_periode_per_ujian(): void
    {
        $this->masukSebagai('admin');

        $ujian = $this->ujian();
        $ujianLain = Ujian::create([
            'program_tes_id' => $ujian->program_tes_id,
            'judul' => 'Ujian Lain Dalam Program Tes Sama',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        PeriodeUjian::create([
            'ujian_id' => $ujianLain->id,
            'judul' => 'Periode Ujian Lain',
            'tanggal_mulai' => now()->addYears(2),
            'tanggal_selesai' => now()->addYears(2)->addDay(),
            'aktif' => true,
        ]);

        $page = $this->get('/admin/periode-ujian?program_tes_id='.$ujian->program_tes_id.'&ujian_id='.$ujian->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($ujian->id, $page['props']['ujianTerpilihId']);
        $this->assertSame($ujian->id, $page['props']['ujianTerpilih']['id']);
        $this->assertTrue(collect($page['props']['periodeUjian']['data'])->every(
            fn (array $periode): bool => $periode['ujian']['id'] === $ujian->id,
        ));
        $this->assertNotContains(
            $ujianLain->id,
            collect($page['props']['periodeUjian']['data'])->pluck('ujian.id')->all(),
        );
    }

    public function test_program_tes_dengan_ujian_aktif_tanpa_periode_tetap_muncul(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::create([
            'kode' => '010',
            'nama' => 'Program Tes Tanpa Periode',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Aktif Tanpa Periode',
            'mode' => 'official',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $page = $this->get('/admin/periode-ujian')
            ->assertOk()
            ->inertiaPage();
        $ringkasan = collect($page['props']['ringkasanProgramTes'])
            ->firstWhere('id', $programTes->id);

        $this->assertNotNull($ringkasan);
        $this->assertSame(1, (int) $ringkasan['jumlahUjian']);
        $this->assertSame(0, (int) $ringkasan['jumlahPeriode']);

        $detail = $this->get('/admin/periode-ujian?program_tes_id='.$programTes->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($programTes->id, $detail['props']['programTesTerpilihId']);
        $this->assertEmpty($detail['props']['periodeUjian']['data']);
        $this->assertCount(1, $detail['props']['ringkasanUjian']);
        $this->assertSame($ujian->id, $detail['props']['ringkasanUjian'][0]['id']);
        $this->assertSame(0, $detail['props']['ringkasanUjian'][0]['jumlahPeriode']);

        $periodeList = $this->get('/admin/periode-ujian?program_tes_id='.$programTes->id.'&ujian_id='.$ujian->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame($ujian->id, $periodeList['props']['ujianTerpilihId']);
        $this->assertEmpty($periodeList['props']['periodeUjian']['data']);
    }

    public function test_daftar_periode_ujian_mendukung_q_per_page_sort_dan_filter_aktif(): void
    {
        $this->masukSebagai('admin');

        $periode = PeriodeUjian::where('ujian_id', $this->ujian()->id)->firstOrFail();
        $ujian = $periode->ujian;

        $page = $this->get('/admin/periode-ujian?program_tes_id='.$ujian->program_tes_id
            .'&ujian_id='.$ujian->id
            .'&q='.urlencode($periode->judul)
            .'&f_aktif=1&per_page=25&sort=judul&dir=asc')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame(25, $page['props']['periodeUjian']['per_page']);
        $this->assertTrue(collect($page['props']['periodeUjian']['data'])->contains(
            fn (array $item): bool => $item['id'] === $periode->id,
        ));
        $this->assertTrue(collect($page['props']['periodeUjian']['data'])->every(
            fn (array $item): bool => (bool) $item['aktif'] === true,
        ));
    }

    public function test_periode_tidak_dapat_dibuat_untuk_ujian_nonaktif(): void
    {
        $this->masukSebagai('admin');

        $ujian = $this->ujian();
        $ujian->update(['aktif' => false]);

        $this->post("/admin/ujian/{$ujian->id}/periode-ujian", $this->atributPeriode([
            'judul' => 'Periode Ujian Nonaktif',
            'tanggal_mulai' => now()->addDays(200)->toDateString(),
            'tanggal_selesai' => now()->addDays(202)->toDateString(),
        ]))->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('periode_ujian', ['judul' => 'Periode Ujian Nonaktif']);
    }

    public function test_periode_tidak_dapat_dibuat_untuk_ujian_tanpa_soal(): void
    {
        $this->masukSebagai('admin');

        $ujian = Ujian::create([
            'program_tes_id' => $this->ujian()->program_tes_id,
            'judul' => 'Ujian Tanpa Soal Periode',
            'mode' => 'official',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $this->post("/admin/ujian/{$ujian->id}/periode-ujian", $this->atributPeriode([
            'judul' => 'Periode Ujian Tanpa Soal',
            'tanggal_mulai' => now()->addDays(210)->toDateString(),
            'tanggal_selesai' => now()->addDays(212)->toDateString(),
        ]))->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('periode_ujian', ['judul' => 'Periode Ujian Tanpa Soal']);
    }

    public function test_admin_dapat_mengakses_halaman_tambah(): void
    {
        $this->masukSebagai('admin');

        $this->get("/admin/ujian/{$this->ujian()->id}/periode-ujian/tambah")->assertOk();
    }

    public function test_admin_dapat_membuat_periode(): void
    {
        $this->masukSebagai('admin');

        $this->post("/admin/ujian/{$this->ujian()->id}/periode-ujian", $this->atributPeriode())
            ->assertRedirect();

        $this->assertDatabaseHas('periode_ujian', [
            'ujian_id' => $this->ujian()->id,
            'judul' => 'Gelombang Baru',
        ]);
    }

    public function test_admin_dapat_mengubah_status_aktif_periode(): void
    {
        $this->masukSebagai('admin');

        $periodeUjian = PeriodeUjian::where('ujian_id', $this->ujian()->id)->firstOrFail();

        $this->put("/admin/periode-ujian/{$periodeUjian->id}", [
            'judul' => $periodeUjian->judul,
            'tanggal_mulai' => now()->addYears(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addYears(10)->addDays(2)->format('Y-m-d'),
            'aktif' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('periode_ujian', [
            'id' => $periodeUjian->id,
            'aktif' => false,
        ]);
    }

    public function test_admin_dapat_menonaktifkan_periode_dengan_tanggal_tumpang_tindih(): void
    {
        $this->masukSebagai('admin');

        $periodePertama = PeriodeUjian::where('ujian_id', $this->ujian()->id)->firstOrFail();

        $periodeKedua = PeriodeUjian::create([
            'ujian_id' => $this->ujian()->id,
            'judul' => 'Periode Tumpang Tindih',
            'tanggal_mulai' => $periodePertama->tanggal_mulai->copy()->addDay(),
            'tanggal_selesai' => $periodePertama->tanggal_selesai->copy()->addDay(),
            'aktif' => true,
        ]);

        $this->put("/admin/periode-ujian/{$periodeKedua->id}", [
            'judul' => $periodeKedua->judul,
            'tanggal_mulai' => $periodeKedua->tanggal_mulai->format('Y-m-d'),
            'tanggal_selesai' => $periodeKedua->tanggal_selesai->format('Y-m-d'),
            'aktif' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('periode_ujian', [
            'id' => $periodeKedua->id,
            'aktif' => false,
        ]);
    }

    public function test_periode_tumpang_tindih_ditolak(): void
    {
        $this->masukSebagai('admin');

        $existing = PeriodeUjian::where('ujian_id', $this->ujian()->id)->firstOrFail();

        $this->post("/admin/ujian/{$this->ujian()->id}/periode-ujian", $this->atributPeriode([
            'tanggal_mulai' => $existing->tanggal_mulai->format('Y-m-d'),
            'tanggal_selesai' => $existing->tanggal_selesai->format('Y-m-d'),
        ]))->assertRedirect();

        $this->assertDatabaseMissing('periode_ujian', [
            'ujian_id' => $this->ujian()->id,
            'judul' => 'Gelombang Baru',
        ]);
    }

    public function test_update_periode_menolak_tanggal_tumpang_tindih(): void
    {
        $this->masukSebagai('admin');

        $periodePertama = PeriodeUjian::where('ujian_id', $this->ujian()->id)->firstOrFail();

        $periodeKedua = PeriodeUjian::create([
            'ujian_id' => $this->ujian()->id,
            'judul' => 'Periode Bebas',
            'tanggal_mulai' => now()->addDays(60)->toDateString(),
            'tanggal_selesai' => now()->addDays(62)->toDateString(),
            'aktif' => true,
        ]);

        $tanggalMulaiAwal = $periodeKedua->tanggal_mulai->toDateString();
        $tanggalSelesaiAwal = $periodeKedua->tanggal_selesai->toDateString();

        $this->put("/admin/periode-ujian/{$periodeKedua->id}", [
            'judul' => $periodeKedua->judul,
            'tanggal_mulai' => $periodePertama->tanggal_mulai->format('Y-m-d'),
            'tanggal_selesai' => $periodePertama->tanggal_selesai->format('Y-m-d'),
            'aktif' => true,
        ])->assertRedirect()->assertSessionHas('error');

        $periodeKedua->refresh();

        $this->assertSame($tanggalMulaiAwal, $periodeKedua->tanggal_mulai->toDateString());
        $this->assertSame($tanggalSelesaiAwal, $periodeKedua->tanggal_selesai->toDateString());
    }

    public function test_admin_dapat_mengakses_halaman_periode(): void
    {
        $this->masukSebagai('admin');

        $periodeUjian = PeriodeUjian::first();

        $this->get("/admin/periode-ujian/{$periodeUjian->id}")->assertOk();
    }

    public function test_admin_dapat_membuat_slot(): void
    {
        $this->masukSebagai('admin');

        $periodeUjian = PeriodeUjian::first();

        $this->post("/admin/periode-ujian/{$periodeUjian->id}/slot", [
            'tanggal' => $periodeUjian->tanggal_mulai->format('Y-m-d'),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 25,
        ])->assertRedirect();

        $this->assertDatabaseHas('slot_ujian', [
            'periode_ujian_id' => $periodeUjian->id,
            'waktu_mulai' => '09:00',
        ]);
    }

    public function test_tanggal_slot_di_luar_periode_ditolak(): void
    {
        $this->masukSebagai('admin');

        $periodeUjian = PeriodeUjian::first();
        $jumlahSlotAwal = SlotUjian::where('periode_ujian_id', $periodeUjian->id)->count();

        $this->post("/admin/periode-ujian/{$periodeUjian->id}/slot", [
            'tanggal' => now()->addMonths(3)->format('Y-m-d'),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
        ])->assertSessionHasErrors('tanggal');

        $this->assertSame(
            $jumlahSlotAwal,
            SlotUjian::where('periode_ujian_id', $periodeUjian->id)->count(),
        );
    }

    public function test_slot_tumpang_tindih_ditolak(): void
    {
        $this->masukSebagai('admin');

        $periodeUjian = PeriodeUjian::first();
        $existing = SlotUjian::where('periode_ujian_id', $periodeUjian->id)->first();
        $jumlahSlotAwal = SlotUjian::where('periode_ujian_id', $periodeUjian->id)->count();

        $this->post("/admin/periode-ujian/{$periodeUjian->id}/slot", [
            'tanggal' => $existing->tanggal->format('Y-m-d'),
            'waktu_mulai' => substr((string) $existing->waktu_mulai, 0, 5),
            'waktu_selesai' => substr((string) $existing->waktu_selesai, 0, 5),
            'kapasitas_peserta' => 30,
        ])->assertRedirect();

        $this->assertSame(
            $jumlahSlotAwal,
            SlotUjian::where('periode_ujian_id', $periodeUjian->id)->count(),
        );
    }

    public function test_periode_tidak_dapat_diubah_tanggal_jika_sudah_ada_slot(): void
    {
        $this->masukSebagai('admin');

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $this->ujian()->id,
            'judul' => 'Periode Dengan Slot',
            'tanggal_mulai' => now()->addDays(80)->toDateString(),
            'tanggal_selesai' => now()->addDays(82)->toDateString(),
            'aktif' => true,
        ]);
        SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->addDays(81)->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '11:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $tanggalAwal = $periodeUjian->tanggal_mulai->toDateString();

        $this->put("/admin/periode-ujian/{$periodeUjian->id}", [
            'judul' => $periodeUjian->judul,
            'tanggal_mulai' => now()->addDays(90)->toDateString(),
            'tanggal_selesai' => now()->addDays(92)->toDateString(),
            'aktif' => true,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame($tanggalAwal, $periodeUjian->fresh()->tanggal_mulai->toDateString());
    }

    public function test_slot_tidak_dapat_diubah_jika_sudah_ada_pendaftaran(): void
    {
        $this->masukSebagai('admin');

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $this->ujian()->id,
            'judul' => 'Periode Slot Terisi',
            'tanggal_mulai' => now()->addDays(100)->toDateString(),
            'tanggal_selesai' => now()->addDays(102)->toDateString(),
            'aktif' => true,
        ]);
        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->addDays(101)->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '11:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        PendaftaranUjian::create([
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::APPROVED,
            'lokasi_bukti_pembayaran' => 'payments/slot.png',
        ]);

        $tanggalAwal = $slotUjian->tanggal->toDateString();

        $this->put("/admin/periode-ujian/slot/{$slotUjian->id}", [
            'tanggal' => now()->addDays(102)->toDateString(),
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '12:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame($tanggalAwal, $slotUjian->fresh()->tanggal->toDateString());
    }

    public function test_slot_tidak_dapat_dinonaktifkan_jika_masih_ada_pendaftaran_pending(): void
    {
        $this->masukSebagai('admin');

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $this->ujian()->id,
            'judul' => 'Periode Slot Pending',
            'tanggal_mulai' => now()->addDays(100)->toDateString(),
            'tanggal_selesai' => now()->addDays(102)->toDateString(),
            'aktif' => true,
        ]);
        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->addDays(101)->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '11:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        PendaftaranUjian::create([
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::PENDING,
            'lokasi_bukti_pembayaran' => 'payments/slot-pending.png',
        ]);

        $this->put("/admin/periode-ujian/slot/{$slotUjian->id}", [
            'tanggal' => now()->addDays(101)->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => false,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertTrue($slotUjian->fresh()->aktif);
    }

    public function test_superadmin_tidak_dapat_menghapus_periode_dengan_slot(): void
    {
        $this->masukSebagai('superadmin');

        $periodeUjian = PeriodeUjian::first();

        $this->delete("/admin/periode-ujian/{$periodeUjian->id}")->assertRedirect();

        $this->assertDatabaseHas('periode_ujian', ['id' => $periodeUjian->id]);
    }

    public function test_superadmin_dapat_menghapus_periode_tanpa_slot(): void
    {
        $this->masukSebagai('superadmin');

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $this->ujian()->id,
            'judul' => 'Periode Kosong',
            'tanggal_mulai' => now()->addDays(20),
            'tanggal_selesai' => now()->addDays(21),
            'aktif' => true,
        ]);

        $this->delete("/admin/periode-ujian/{$periodeUjian->id}")->assertRedirect();

        $this->assertDatabaseMissing('periode_ujian', ['id' => $periodeUjian->id]);
    }

    public function test_superadmin_tidak_dapat_menghapus_slot_dengan_peserta(): void
    {
        $this->masukSebagai('superadmin');

        $slotUjian = SlotUjian::whereHas('sesiUjian')->first();
        $this->assertNotNull($slotUjian);

        $this->delete("/admin/periode-ujian/slot/{$slotUjian->id}")->assertRedirect();

        $this->assertDatabaseHas('slot_ujian', ['id' => $slotUjian->id]);
    }

    public function test_superadmin_dapat_menghapus_slot_kosong(): void
    {
        $this->masukSebagai('superadmin');

        $periodeUjian = PeriodeUjian::first();

        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => $periodeUjian->tanggal_mulai,
            'waktu_mulai' => '12:00',
            'waktu_selesai' => '14:00',
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $this->delete("/admin/periode-ujian/slot/{$slotUjian->id}")->assertRedirect();

        $this->assertDatabaseMissing('slot_ujian', ['id' => $slotUjian->id]);
    }

    public function test_mahasiswa_tidak_dapat_mengikuti_periode_sama_dua_kali(): void
    {
        $mahasiswa = $this->masukSebagai('peserta');

        $programTes = ProgramTes::where('nama', 'EPT')->first();
        $ujian = $this->ujian();

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Percobaan',
            'tanggal_mulai' => now()->addDays(10),
            'tanggal_selesai' => now()->addDays(11),
            'aktif' => true,
        ]);

        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->addDays(10)->toDateString(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '10:00',
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        SesiUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $mahasiswa->id,
            'status' => 'submitted',
            'dimulai_pada' => now(),
            'diserahkan_pada' => now()->addMinutes(30),
        ]);

        $this->post("/ujian/slot/{$slotUjian->id}/mulai")->assertRedirect();

        $this->assertDatabaseCount('sesi_ujian', 4);
    }
}
