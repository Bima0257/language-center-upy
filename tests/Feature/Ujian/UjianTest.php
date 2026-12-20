<?php

namespace Tests\Feature\Ujian;

use App\Enums\JenisSection;
use App\Enums\PelaksanaanUjian;
use App\Models\BankSoal;
use App\Models\MateriSoal;
use App\Models\PartSoal;
use App\Models\PartUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\SoalPartUjian;
use App\Models\Ujian;
use App\Modules\Ujian\Services\LayananUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UjianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@ept.test')->first();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    private function ujianTanpaJadwal(): Ujian
    {
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        return app(LayananUjian::class)->buatDenganPart([
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Tanpa Jadwal',
            'deskripsi' => 'Ujian untuk pengujian part tanpa jadwal.',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 120,
            'aktif' => true,
        ]);
    }

    private function partMembacaTanpaJadwal(): PartUjian
    {
        $ujian = $this->ujianTanpaJadwal();
        $section = Section::where('program_tes_id', $ujian->program_tes_id)
            ->where('nama', 'Reading')
            ->firstOrFail();

        return $ujian->partUjian()->where('section_id', $section->id)->firstOrFail();
    }

    private function partMenyimakTanpaJadwal(): PartUjian
    {
        $ujian = $this->ujianTanpaJadwal();
        $section = Section::where('program_tes_id', $ujian->program_tes_id)
            ->where('system_key', JenisSection::LISTENING->value)
            ->firstOrFail();

        return $ujian->partUjian()->where('section_id', $section->id)->firstOrFail();
    }

    /**
     * @return array<int, array{soal_id: string, nomor: int}>
     */
    private function payloadUrutanSoal(PartUjian $partUjian): array
    {
        return SoalPartUjian::where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->get()
            ->values()
            ->map(fn (SoalPartUjian $baris, int $indeks): array => [
                'soal_id' => $baris->soal_id,
                'nomor' => $indeks + 1,
            ])
            ->all();
    }

    /**
     * @param  array<int, string>  $soalIds
     * @return array<int, array{soal_id: string, nomor: int}>
     */
    private function payloadUrutanSoalDariIds(array $soalIds): array
    {
        $payload = [];

        foreach (array_values($soalIds) as $indeks => $soalId) {
            $payload[] = [
                'soal_id' => $soalId,
                'nomor' => $indeks + 1,
            ];
        }

        return $payload;
    }

    public function test_part_ujian_tidak_dapat_dihapus_jika_ujian_sudah_punya_jadwal(): void
    {
        $this->masukSebagai('superadmin');

        $ujian = $this->ujianTanpaJadwal();
        $ujian->update(['aktif' => false]);
        $partUjian = PartUjian::where('ujian_id', $ujian->id)->firstOrFail();

        PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Part Terkunci',
            'tanggal_mulai' => now()->addDays(120)->toDateString(),
            'tanggal_selesai' => now()->addDays(122)->toDateString(),
            'aktif' => true,
        ]);

        $this->delete(route('admin.ujian.part.hapus', [$ujian->id, $partUjian->id]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('part_ujian', ['id' => $partUjian->id]);
    }

    public function test_sinkronisasi_part_tidak_dapat_dilakukan_jika_ujian_sudah_punya_jadwal(): void
    {
        $this->masukSebagai('admin');

        $ujian = $this->ujianTanpaJadwal();
        $ujian->update(['aktif' => false]);

        PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Sinkronisasi Terkunci',
            'tanggal_mulai' => now()->addDays(120)->toDateString(),
            'tanggal_selesai' => now()->addDays(122)->toDateString(),
            'aktif' => true,
        ]);

        $this->post(route('admin.ujian.sinkronkan-part', $ujian))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_pembuatan_ujian_resmi_tanpa_soal_ditolak(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::create([
            'program_tes_id' => $programTes->id,
            'nama' => 'Bank Soal Tanpa Soal',
            'aktif' => true,
        ]);

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Resmi Tanpa Soal',
            'mode' => 'official',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
        ])->assertSessionHasErrors('bank_soal_id');

        $this->assertDatabaseMissing('ujian', ['judul' => 'Ujian Resmi Tanpa Soal']);
    }

    public function test_admin_dapat_membuat_ujian_offline_tanpa_bank_soal(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Offline Tanpa Bank Soal',
            'deskripsi' => 'Ujian resmi yang dilaksanakan offline.',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 90,
        ])->assertRedirect(route('admin.ujian.daftar', [
            'program_tes_id' => $programTes->id,
            'pelaksanaan' => 'offline',
        ]));

        $ujian = Ujian::where('judul', 'Ujian Offline Tanpa Bank Soal')->firstOrFail();

        $this->assertSame(PelaksanaanUjian::OFFLINE, $ujian->pelaksanaan);
        $this->assertSame(90, $ujian->durasi_menit);
        $this->assertSame(0, $ujian->partUjian()->count());

        $this->get(route('admin.ujian.detail', $ujian))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Ujian/show')
                ->where('ujian.pelaksanaan', 'offline')
                ->where('ujian.durasi_menit', 90));
    }

    public function test_pembuatan_ujian_offline_mewajibkan_durasi(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Offline Tanpa Durasi',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
        ])->assertSessionHasErrors('durasi_menit');

        $this->assertDatabaseMissing('ujian', ['judul' => 'Ujian Offline Tanpa Durasi']);
    }

    public function test_tryout_tidak_dapat_dibuat_dengan_pelaksanaan_offline(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'judul' => 'Try Out Offline Ditolak',
            'mode' => 'tryout',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
        ])->assertSessionHasErrors('pelaksanaan');

        $this->assertDatabaseMissing('ujian', ['judul' => 'Try Out Offline Ditolak']);
    }

    public function test_layanan_menolak_pembuatan_tryout_offline(): void
    {
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $this->expectException(ValidationException::class);

        app(LayananUjian::class)->buatDenganPart([
            'program_tes_id' => $programTes->id,
            'judul' => 'Try Out Offline Lewat Layanan',
            'mode' => 'tryout',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
        ]);
    }

    public function test_pelaksanaan_ujian_tidak_dapat_diubah_setelah_dibuat(): void
    {
        $this->masukSebagai('admin');

        $ujian = Ujian::create([
            'program_tes_id' => ProgramTes::where('nama', 'EPT')->firstOrFail()->id,
            'judul' => 'Ujian Offline Terkunci',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 90,
            'aktif' => true,
        ]);

        $this->put(route('admin.ujian.perbarui', $ujian), [
            'program_tes_id' => $ujian->program_tes_id,
            'judul' => $ujian->judul,
            'mode' => 'official',
            'pelaksanaan' => 'online',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => true,
        ])->assertSessionHasErrors('pelaksanaan');

        $this->assertSame(PelaksanaanUjian::OFFLINE, $ujian->fresh()->pelaksanaan);
        $this->assertSame(90, $ujian->fresh()->durasi_menit);
    }

    public function test_admin_dapat_memperbarui_durasi_ujian_offline(): void
    {
        $this->masukSebagai('admin');

        $ujian = Ujian::create([
            'program_tes_id' => ProgramTes::where('nama', 'EPT')->firstOrFail()->id,
            'judul' => 'Ujian Offline Durasi',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 90,
            'aktif' => true,
        ]);

        $this->put(route('admin.ujian.perbarui', $ujian), [
            'program_tes_id' => $ujian->program_tes_id,
            'judul' => $ujian->judul,
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 120,
            'aktif' => true,
        ])->assertRedirect();

        $this->assertSame(120, $ujian->fresh()->durasi_menit);
    }

    public function test_ujian_offline_dapat_diaktifkan_tanpa_soal(): void
    {
        $this->masukSebagai('admin');

        $ujian = Ujian::create([
            'program_tes_id' => ProgramTes::where('nama', 'EPT')->firstOrFail()->id,
            'judul' => 'Ujian Offline Nonaktif',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => false,
        ]);

        $this->put(route('admin.ujian.perbarui', $ujian), [
            'program_tes_id' => $ujian->program_tes_id,
            'judul' => $ujian->judul,
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => true,
        ])->assertRedirect();

        $this->assertTrue($ujian->fresh()->aktif);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/ujian')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/ujian')->assertForbidden();
    }

    public function test_admin_dapat_mengakses_halaman(): void
    {
        $this->masukSebagai('admin');

        $this->get('/admin/ujian')->assertOk();
    }

    public function test_halaman_daftar_menyediakan_data_form_tambah_ujian(): void
    {
        $this->masukSebagai('admin');

        $this->get('/admin/ujian')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Ujian/index')
            ->has('programTes')
            ->has('bankSoal'));
    }

    public function test_halaman_daftar_menampilkan_grouping_semua_program_tes_aktif(): void
    {
        $this->masukSebagai('admin');

        $this->get('/admin/ujian')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Ujian/index')
            ->where('programTesTerpilihId', null)
            ->has('ringkasanProgramTes', ProgramTes::where('aktif', true)->count())
            ->has('ujian', 0));
    }

    public function test_halaman_daftar_memfilter_ujian_berdasarkan_program_tes(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('aktif', true)
            ->whereHas('ujian')
            ->firstOrFail();
        $jumlahUjian = Ujian::where('program_tes_id', $programTes->id)
            ->where('pelaksanaan', 'online')
            ->count();

        $this->get('/admin/ujian?program_tes_id='.$programTes->id.'&pelaksanaan=online')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Ujian/index')
                ->where('programTesTerpilihId', $programTes->id)
                ->where('programTesTerpilih.id', $programTes->id)
                ->where('pelaksanaanTerpilih', 'online')
                ->has('ujian', $jumlahUjian)
                ->where('ujian', function (Collection $ujian) use ($programTes): bool {
                    return $ujian->every(
                        fn (array $item): bool => $item['program_tes_id'] === $programTes->id
                            && $item['pelaksanaan'] === 'online',
                    );
                }));
    }

    public function test_halaman_daftar_memfilter_ujian_berdasarkan_pelaksanaan(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('aktif', true)
            ->whereHas('ujian')
            ->firstOrFail();
        $ujianOnline = Ujian::where('program_tes_id', $programTes->id)
            ->where('pelaksanaan', 'online')
            ->firstOrFail();
        $ujianOffline = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Offline Filter Pelaksanaan',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 0,
            'aktif' => true,
        ]);

        $pageOnline = $this->get('/admin/ujian?program_tes_id='.$programTes->id.'&pelaksanaan=online')
            ->assertOk()
            ->inertiaPage();
        $idsOnline = collect($pageOnline['props']['ujian'])->pluck('id');

        $this->assertSame('online', $pageOnline['props']['pelaksanaanTerpilih']);
        $this->assertTrue($idsOnline->contains($ujianOnline->id));
        $this->assertFalse($idsOnline->contains($ujianOffline->id));

        $pageOffline = $this->get('/admin/ujian?program_tes_id='.$programTes->id.'&pelaksanaan=offline')
            ->assertOk()
            ->inertiaPage();
        $idsOffline = collect($pageOffline['props']['ujian'])->pluck('id');

        $this->assertSame('offline', $pageOffline['props']['pelaksanaanTerpilih']);
        $this->assertTrue($idsOffline->contains($ujianOffline->id));
        $this->assertFalse($idsOffline->contains($ujianOnline->id));
    }

    public function test_halaman_daftar_secara_default_memfilter_pelaksanaan_online(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('aktif', true)
            ->whereHas('ujian')
            ->firstOrFail();
        $ujianOffline = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Offline Default Filter',
            'mode' => 'official',
            'pelaksanaan' => 'offline',
            'lingkup' => 'umum',
            'durasi_menit' => 0,
            'aktif' => true,
        ]);

        $page = $this->get('/admin/ujian?program_tes_id='.$programTes->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('online', $page['props']['pelaksanaanTerpilih']);
        $this->assertFalse(collect($page['props']['ujian'])->pluck('id')->contains($ujianOffline->id));
    }

    public function test_halaman_daftar_menolak_pelaksanaan_tidak_dikenal(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('aktif', true)->firstOrFail();

        $this->get('/admin/ujian?program_tes_id='.$programTes->id.'&pelaksanaan=hybrid')
            ->assertSessionHasErrors('pelaksanaan');
    }

    public function test_admin_dapat_memperbarui_ujian_dari_form_daftar(): void
    {
        $this->masukSebagai('admin');

        $ujian = Ujian::whereHas('partUjian')->firstOrFail();

        $this->put(route('admin.ujian.perbarui', $ujian), [
            'program_tes_id' => $ujian->program_tes_id,
            'judul' => 'Try Out EPT Diperbarui',
            'deskripsi' => 'Deskripsi ujian yang diperbarui.',
            'mode' => $ujian->mode->value,
            'lingkup' => $ujian->lingkup->value,
            'durasi_menit' => 120,
            'aktif' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('ujian', [
            'id' => $ujian->id,
            'judul' => 'Try Out EPT Diperbarui',
            'durasi_menit' => 120,
        ]);
    }

    public function test_ujian_tidak_dapat_dinonaktifkan_jika_sudah_memiliki_jadwal(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Dengan Jadwal',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Ujian Dengan Jadwal',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(12)->toDateString(),
            'aktif' => true,
        ]);

        $this->put(route('admin.ujian.perbarui', $ujian), [
            'program_tes_id' => $ujian->program_tes_id,
            'judul' => $ujian->judul,
            'mode' => $ujian->mode->value,
            'lingkup' => $ujian->lingkup->value,
            'durasi_menit' => $ujian->durasi_menit,
            'aktif' => false,
        ])->assertSessionHasErrors('aktif');

        $this->assertTrue($ujian->fresh()->aktif);
    }

    public function test_deskripsi_ujian_diperbarui_sebagai_html_tersanitasi(): void
    {
        $this->masukSebagai('admin');

        $ujian = Ujian::whereHas('partUjian')->firstOrFail();

        $this->put(route('admin.ujian.perbarui', $ujian), [
            'program_tes_id' => $ujian->program_tes_id,
            'judul' => $ujian->judul,
            'deskripsi' => '<p><em>Deskripsi baru</em></p><script>alert(1)</script>',
            'mode' => $ujian->mode->value,
            'lingkup' => $ujian->lingkup->value,
            'durasi_menit' => $ujian->durasi_menit,
            'aktif' => true,
        ])->assertRedirect();

        $ujian->refresh();

        $this->assertStringContainsString('<em>Deskripsi baru</em>', (string) $ujian->deskripsi);
        $this->assertStringNotContainsString('<script', (string) $ujian->deskripsi);
    }

    public function test_pembuatan_ujian_membentuk_part_per_section_dan_bank(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->first();
        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->first();

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Baru 2026',
            'deskripsi' => 'Deskripsi',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 120,
        ])->assertRedirect(route('admin.ujian.daftar', [
            'program_tes_id' => $programTes->id,
            'pelaksanaan' => 'online',
        ]));

        $ujian = Ujian::where('judul', 'Ujian Baru 2026')->first();

        $this->assertNotNull($ujian);

        $this->assertGreaterThanOrEqual(1, $ujian->partUjian->count());

        foreach ($ujian->partUjian as $partUjian) {
            $this->assertEquals($bankSoal->id, $partUjian->bank_soal_id);
            $this->assertEquals(
                $partUjian->soalPartUjian()->count(),
                $partUjian->jumlah_soal,
            );

            $soalBank = Soal::where('bank_soal_id', $bankSoal->id)
                ->where('section_id', $partUjian->section_id)
                ->pluck('id')
                ->sort()
                ->values()
                ->all();
            $soalUjian = $partUjian->soalPartUjian()
                ->pluck('soal_id')
                ->sort()
                ->values()
                ->all();

            $this->assertSame($soalBank, $soalUjian);
        }
    }

    public function test_attach_soal_ujian_mengikuti_urutan_materi_dan_melewati_part_nonaktif(): void
    {
        $this->masukSebagai('admin');

        $section = Section::where('nama', 'Reading')->firstOrFail();
        $bankSoal = BankSoal::create([
            'program_tes_id' => $section->program_tes_id,
            'nama' => 'Bank Urutan Materi Ujian '.uniqid(),
            'aktif' => true,
        ]);
        $partAktif = PartSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'nama' => 'Part Aktif',
            'urutan' => 1,
            'aktif' => true,
        ]);
        $partNonaktif = PartSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'nama' => 'Part Nonaktif',
            'urutan' => 2,
            'aktif' => false,
        ]);

        $materiPertama = MateriSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Materi Pertama',
            'isi_teks' => '<p>Materi pertama.</p>',
        ]);
        $materiKedua = MateriSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Materi Kedua',
            'isi_teks' => '<p>Materi kedua.</p>',
        ]);
        $materiNonaktif = MateriSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Materi Part Nonaktif',
            'isi_teks' => '<p>Materi nonaktif.</p>',
        ]);

        MateriSoal::whereKey($materiPertama->id)->update([
            'created_at' => now()->subMinutes(3),
            'updated_at' => now()->subMinutes(3),
        ]);
        MateriSoal::whereKey($materiKedua->id)->update([
            'created_at' => now()->subMinutes(2),
            'updated_at' => now()->subMinutes(2),
        ]);
        MateriSoal::whereKey($materiNonaktif->id)->update([
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);

        $buatSoal = function (MateriSoal $materi, PartSoal $part, string $teks, int $urutan): Soal {
            return Soal::create([
                'bank_soal_id' => $materi->bank_soal_id,
                'materi_soal_id' => $materi->id,
                'section_id' => $part->section_id,
                'part_soal_id' => $part->id,
                'teks_soal' => $teks,
                'pilihan_a' => 'A',
                'pilihan_b' => 'B',
                'pilihan_c' => 'C',
                'pilihan_d' => 'D',
                'kunci_jawaban' => 'A',
                'urutan' => $urutan,
            ]);
        };

        $soalMateriPertama = $buatSoal($materiPertama, $partAktif, 'Soal materi pertama', 2);
        $soalMateriKedua = $buatSoal($materiKedua, $partAktif, 'Soal materi kedua', 1);
        $soalPartNonaktif = $buatSoal($materiNonaktif, $partNonaktif, 'Soal part nonaktif', 1);

        $ujian = app(LayananUjian::class)->buatDenganPart([
            'program_tes_id' => $section->program_tes_id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Urutan Materi '.uniqid(),
            'deskripsi' => '',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 120,
            'aktif' => true,
        ]);

        $partUjian = $ujian->partUjian()
            ->where('section_id', $section->id)
            ->firstOrFail();

        $urutanSoal = $partUjian->soalPartUjian()
            ->orderBy('urutan')
            ->pluck('soal_id')
            ->all();

        $this->assertSame([$soalMateriPertama->id, $soalMateriKedua->id], $urutanSoal);
        $this->assertNotContains($soalPartNonaktif->id, $urutanSoal);
    }

    public function test_deskripsi_ujian_disimpan_sebagai_html_tersanitasi(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Deskripsi HTML',
            'deskripsi' => '<p>Deskripsi <strong>ujian</strong></p><script>alert(1)</script>',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 120,
        ])->assertRedirect();

        $deskripsi = Ujian::where('judul', 'Ujian Deskripsi HTML')->value('deskripsi');

        $this->assertIsString($deskripsi);
        $this->assertStringContainsString('<strong>ujian</strong>', $deskripsi);
        $this->assertStringNotContainsString('<script', $deskripsi);
    }

    public function test_bank_soal_yang_dipakai_ujian_tetap_dapat_diubah_tetapi_tidak_dapat_dipindah_program_tes(): void
    {
        $this->masukSebagai('admin');

        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Tryout')->firstOrFail();
        $namaBaru = 'Nama Bank Baru';

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankSoal->id), [
            'program_tes_id' => $bankSoal->program_tes_id,
            'nama' => $namaBaru,
            'deskripsi' => $bankSoal->deskripsi,
            'aktif' => $bankSoal->aktif,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bankSoal->id,
            'nama' => $namaBaru,
        ]);

        $programTesLain = ProgramTes::create([
            'kode' => '779',
            'nama' => 'Program Tes Tujuan Bank Ujian Aktif',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankSoal->id), [
            'program_tes_id' => $programTesLain->id,
            'nama' => $namaBaru,
            'deskripsi' => $bankSoal->deskripsi,
            'aktif' => $bankSoal->aktif,
        ])->assertSessionHasErrors('program_tes_id');

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bankSoal->id,
            'program_tes_id' => $bankSoal->program_tes_id,
        ]);
    }

    public function test_soal_baru_tidak_dapat_ditambahkan_ke_bank_yang_dipakai_ujian(): void
    {
        $this->masukSebagai('admin');

        $soal = Soal::whereHas('partUjian')->firstOrFail();

        $this->post(route('admin.ujian.soal.simpan'), [
            'bank_soal_id' => $soal->bank_soal_id,
            'section_id' => $soal->section_id,
            'part_soal_id' => $soal->part_soal_id,
            'teks_soal' => 'Soal baru yang seharusnya ditolak',
            'pilihan_a' => 'A',
            'pilihan_b' => 'B',
            'pilihan_c' => 'C',
            'pilihan_d' => 'D',
            'kunci_jawaban' => 'A',
            'urutan' => 99,
        ])->assertSessionHasErrors('bank_soal_id');
    }

    public function test_soal_yang_dipakai_ujian_tidak_dapat_diubah_atau_dihapus_admin(): void
    {
        $pengguna = $this->masukSebagai('admin');
        $pengguna->givePermissionTo('pustaka-soal.hapus');

        $soal = Soal::whereHas('partUjian')->firstOrFail();

        $this->put(route('pustaka-soal.perbarui', $soal->id), [
            'bank_soal_id' => $soal->bank_soal_id,
            'section_id' => $soal->section_id,
            'part_soal_id' => $soal->part_soal_id,
            'materi_soal_id' => $soal->materi_soal_id,
            'teks_soal' => $soal->teks_soal,
            'pilihan_a' => $soal->pilihan_a,
            'pilihan_b' => $soal->pilihan_b,
            'pilihan_c' => $soal->pilihan_c,
            'pilihan_d' => $soal->pilihan_d,
            'kunci_jawaban' => $soal->kunci_jawaban,
        ])->assertSessionHasErrors('bank_soal_id');

        $this->delete(route('pustaka-soal.hapus', $soal->id))
            ->assertSessionHasErrors('bank_soal_id');

        $this->assertDatabaseHas('soal', ['id' => $soal->id]);
    }

    public function test_superadmin_dapat_mengubah_soal_yang_dipakai_ujian_tetapi_tidak_dapat_menghapus(): void
    {
        $this->masukSebagai('superadmin');

        $soal = Soal::whereHas('partUjian')->firstOrFail();
        $teksBaru = 'Teks soal diperbarui superadmin.';

        $this->put(route('pustaka-soal.perbarui', $soal->id), [
            'bank_soal_id' => $soal->bank_soal_id,
            'section_id' => $soal->section_id,
            'part_soal_id' => $soal->part_soal_id,
            'materi_soal_id' => $soal->materi_soal_id,
            'teks_soal' => $teksBaru,
            'pilihan_a' => $soal->pilihan_a,
            'pilihan_b' => $soal->pilihan_b,
            'pilihan_c' => $soal->pilihan_c,
            'pilihan_d' => $soal->pilihan_d,
            'kunci_jawaban' => $soal->kunci_jawaban,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('soal', [
            'id' => $soal->id,
            'teks_soal' => $teksBaru,
        ]);

        $this->delete(route('pustaka-soal.hapus', $soal->id))
            ->assertSessionHasErrors('bank_soal_id');

        $this->assertDatabaseHas('soal', ['id' => $soal->id]);
    }

    public function test_bank_soal_yang_dipakai_ujian_tidak_dapat_dihapus(): void
    {
        $this->masukSebagai('superadmin');

        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $this->delete(route('pustaka-soal.bank-soal.hapus', $bankSoal->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('bank_soal', ['id' => $bankSoal->id]);
    }

    public function test_detail_ujian_menyinkronkan_kembali_semua_soal_bank(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $ujian = app(LayananUjian::class)->buatDenganPart([
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Sinkronisasi Detail',
            'deskripsi' => 'Ujian untuk test sinkronisasi detail.',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 120,
            'aktif' => true,
        ]);

        $ujian->update(['aktif' => false]);
        $partUjian = PartUjian::where('ujian_id', $ujian->id)->firstOrFail();
        $soalId = $partUjian->soalPartUjian()->value('soal_id');
        $this->assertIsString($soalId);

        $partUjian->soalPartUjian()->where('soal_id', $soalId)->delete();
        $partUjian->update(['jumlah_soal' => 0]);

        $this->get(route('admin.ujian.detail', $ujian->id))->assertOk();

        $this->assertDatabaseHas('soal_part_ujian', [
            'part_ujian_id' => $partUjian->id,
            'soal_id' => $soalId,
        ]);
        $this->assertDatabaseHas('part_ujian', [
            'id' => $partUjian->id,
            'jumlah_soal' => Soal::where('bank_soal_id', $partUjian->bank_soal_id)
                ->where('section_id', $partUjian->section_id)
                ->count(),
        ]);
    }

    public function test_admin_dapat_mengatur_nomor_soal_di_dalam_part_yang_sama(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMembacaTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $barisSoal = SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->get();
        $soalIds = $barisSoal->pluck('soal_id')->all();
        $kelompok = $barisSoal
            ->groupBy(fn (SoalPartUjian $baris): string => (string) ($baris->soal->materi_soal_id ?? 'none'))
            ->first(fn ($items): bool => $items->count() >= 2);

        $this->assertNotNull($kelompok);

        $urutanSoal = $barisSoal
            ->values()
            ->map(fn ($baris, int $indeks): array => [
                'soal_id' => $baris->soal_id,
                'nomor' => $indeks + 1,
            ])
            ->all();
        $idKelompok = $kelompok->pluck('soal_id')->all();
        $idDibalik = array_reverse($idKelompok);
        $posisi = [];

        foreach ($urutanSoal as $indeks => $item) {
            if (in_array($item['soal_id'], $idKelompok, true)) {
                $posisi[] = $indeks;
            }
        }

        foreach ($posisi as $indeks => $posisiSoal) {
            $urutanSoal[$posisiSoal]['soal_id'] = $idDibalik[$indeks];
        }

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $urutanSoal,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            collect($urutanSoal)->pluck('soal_id')->all(),
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
        $this->assertSame(count($soalIds), $partUjian->soalPartUjian()->count());
    }

    public function test_admin_tidak_dapat_menukar_soal_antar_materi_soal_reading(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMembacaTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $barisSoal = SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->get()
            ->values();
        $soalIds = $barisSoal->pluck('soal_id')->all();
        $indeksPerMateri = [];

        foreach ($barisSoal as $indeks => $baris) {
            $materiId = (string) ($baris->soal->materi_soal_id ?? 'none');

            if ($materiId !== 'none') {
                $indeksPerMateri[$materiId][] = $indeks;
            }
        }

        $this->assertGreaterThanOrEqual(2, count($indeksPerMateri));
        $kelompok = array_values($indeksPerMateri);
        $indeksA = $kelompok[0][0];
        $indeksB = $kelompok[1][0];
        [$soalIds[$indeksA], $soalIds[$indeksB]] = [$soalIds[$indeksB], $soalIds[$indeksA]];

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoalDariIds($soalIds),
        ])->assertSessionHasErrors('urutan_soal');

        $this->assertSame(
            $barisSoal->pluck('soal_id')->all(),
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
    }

    public function test_admin_tidak_dapat_memindahkan_blok_materi_soal_reading(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMembacaTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $barisSoal = SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->get()
            ->values();
        $soalIds = $barisSoal->pluck('soal_id')->all();
        $soalPerMateri = [];
        $soalStandalone = [];

        foreach ($barisSoal as $baris) {
            $materiId = $baris->soal->materi_soal_id;

            if ($materiId === null) {
                $soalStandalone[] = $baris->soal_id;

                continue;
            }

            $soalPerMateri[(string) $materiId][] = $baris->soal_id;
        }

        $this->assertGreaterThanOrEqual(2, count($soalPerMateri));
        $soalIdsBaru = [];

        foreach (array_reverse(array_values($soalPerMateri)) as $kelompok) {
            $soalIdsBaru = array_merge($soalIdsBaru, $kelompok);
        }

        $soalIdsBaru = array_merge($soalIdsBaru, $soalStandalone);

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoalDariIds($soalIdsBaru),
        ])->assertSessionHasErrors('urutan_soal');

        $this->assertSame(
            $soalIds,
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
    }

    public function test_admin_dapat_mengatur_urutan_soal_standalone_reading(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMembacaTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $barisSoal = SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->get()
            ->values();
        $soalIds = $barisSoal->pluck('soal_id')->all();
        $posisiStandalone = [];

        foreach ($barisSoal as $indeks => $baris) {
            if ($baris->soal->materi_soal_id === null) {
                $posisiStandalone[] = $indeks;
            }
        }

        $this->assertGreaterThanOrEqual(2, count($posisiStandalone));
        $idStandaloneDibalik = array_reverse(array_map(
            fn (int $indeks): string => (string) $soalIds[$indeks],
            $posisiStandalone,
        ));

        foreach ($posisiStandalone as $urutan => $indeks) {
            $soalIds[$indeks] = $idStandaloneDibalik[$urutan];
        }

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoalDariIds($soalIds),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            $soalIds,
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
    }

    public function test_admin_tidak_dapat_mengatur_urutan_soal_listening_part_1(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMenyimakTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $barisSoal = SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->get()
            ->values();
        $soalIds = $barisSoal->pluck('soal_id')->all();
        $barisPertama = SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->firstOrFail();
        $partSoalPertama = (string) $barisPertama->soal->part_soal_id;
        $posisi = [];

        foreach ($barisSoal as $indeks => $baris) {
            if ((string) $baris->soal->part_soal_id === $partSoalPertama) {
                $posisi[] = $indeks;
            }
        }

        $this->assertGreaterThanOrEqual(2, count($posisi));
        $idDibalik = array_reverse(array_map(
            fn (int $indeks): string => (string) $soalIds[$indeks],
            $posisi,
        ));

        foreach ($posisi as $urutan => $indeks) {
            $soalIds[$indeks] = $idDibalik[$urutan];
        }

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoalDariIds($soalIds),
        ])->assertSessionHasErrors('urutan_soal');

        $this->assertSame(
            $barisSoal->pluck('soal_id')->all(),
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
    }

    public function test_admin_tidak_dapat_memindahkan_blok_materi_soal_listening(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMenyimakTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $barisSoal = SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->get()
            ->values();
        $soalIds = $barisSoal->pluck('soal_id')->all();
        $grupMateriPerPartSoal = [];

        foreach ($barisSoal as $indeks => $baris) {
            $partSoalId = (string) ($baris->soal->part_soal_id ?? 'none');
            $materiId = (string) ($baris->soal->materi_soal_id ?? 'none');
            $grupMateriPerPartSoal[$partSoalId][$materiId][] = $indeks;
        }

        $grupMateri = collect($grupMateriPerPartSoal)
            ->first(fn (array $materi): bool => collect($materi)
                ->filter(fn (array $indeks): bool => count($indeks) >= 2)
                ->count() >= 2);
        $this->assertNotNull($grupMateri);

        $idMateri = array_values(array_filter(
            array_keys($grupMateri),
            fn (string $id): bool => $id !== 'none',
        ));
        $posisi = [];

        foreach ($grupMateri as $daftarIndeks) {
            foreach ($daftarIndeks as $indeks) {
                $posisi[] = $indeks;
            }
        }

        sort($posisi);
        $idBaru = [];

        foreach (array_reverse($idMateri) as $materiId) {
            foreach ($grupMateri[$materiId] as $indeks) {
                $idBaru[] = $soalIds[$indeks];
            }
        }

        foreach ($posisi as $urutan => $indeks) {
            $soalIds[$indeks] = $idBaru[$urutan];
        }

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoalDariIds($soalIds),
        ])->assertSessionHasErrors('urutan_soal');

        $this->assertSame(
            $barisSoal->pluck('soal_id')->all(),
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
    }

    public function test_admin_tidak_dapat_memecah_blok_materi_soal_listening(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMenyimakTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $barisSoal = SoalPartUjian::with('soal')
            ->where('part_ujian_id', $partUjian->id)
            ->orderBy('urutan')
            ->get()
            ->values();
        $soalIds = $barisSoal->pluck('soal_id')->all();
        $indeksPerPartSoal = [];

        foreach ($barisSoal as $indeks => $baris) {
            $partSoalId = (string) ($baris->soal->part_soal_id ?? 'none');
            $materiId = (string) ($baris->soal->materi_soal_id ?? 'none');

            if ($materiId !== 'none') {
                $indeksPerPartSoal[$partSoalId][$materiId][] = $indeks;
            }
        }

        $kelompokMateri = collect($indeksPerPartSoal)
            ->first(fn (array $materi): bool => collect($materi)
                ->filter(fn (array $indeks): bool => count($indeks) >= 2)
                ->count() >= 2);
        $this->assertNotNull($kelompokMateri);
        $materiIds = array_keys($kelompokMateri);
        $indeksA = $kelompokMateri[$materiIds[0]][0];
        $indeksB = $kelompokMateri[$materiIds[1]][0];
        [$soalIds[$indeksA], $soalIds[$indeksB]] = [$soalIds[$indeksB], $soalIds[$indeksA]];

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoalDariIds($soalIds),
        ])->assertSessionHasErrors('urutan_soal');

        $this->assertSame(
            $barisSoal->pluck('soal_id')->all(),
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
    }

    public function test_admin_tidak_dapat_mengatur_urutan_soal_listening_lewat_endpoint_urutan(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMenyimakTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $soalAwal = $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all();

        $this->patch(route('admin.ujian.part.soal.urutan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan' => $this->payloadUrutanSoal($partUjian),
        ])->assertSessionHasErrors('urutan_soal');

        $this->assertSame(
            $soalAwal,
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
    }

    public function test_admin_tidak_dapat_memindahkan_soal_ke_part_lain(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMembacaTanpaJadwal();
        $partUjian->ujian->update(['aktif' => false]);
        $partIds = PartSoal::where('bank_soal_id', $partUjian->bank_soal_id)
            ->where('section_id', $partUjian->section_id)
            ->orderBy('urutan')
            ->pluck('id')
            ->all();
        $soalIds = $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all();

        $this->assertGreaterThanOrEqual(2, count($partIds));
        $this->assertGreaterThanOrEqual(2, count($soalIds));

        $soalPertama = Soal::findOrFail($soalIds[0]);
        $partBaru = collect($partIds)->first(fn (string $id): bool => $id !== $soalPertama->part_soal_id);
        $this->assertNotNull($partBaru);

        Soal::whereKey($soalIds[0])->update(['part_soal_id' => $partBaru]);

        $urutanSoal = array_reverse($soalIds);
        $payload = [];

        foreach ($urutanSoal as $indeks => $soalId) {
            $payload[] = [
                'soal_id' => $soalId,
                'nomor' => $indeks + 1,
            ];
        }

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $payload,
        ])->assertSessionHasErrors('urutan_soal');

        $this->assertSame(
            $soalIds,
            $partUjian->soalPartUjian()->orderBy('urutan')->pluck('soal_id')->all(),
        );
    }

    public function test_susunan_soal_ujian_aktif_tanpa_jadwal_atau_sesi_diizinkan(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMembacaTanpaJadwal();
        $partUjian->ujian->update(['aktif' => true]);

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoal($partUjian),
        ])->assertRedirect()->assertSessionHas('success')->assertSessionMissing('error');
    }

    public function test_susunan_soal_ditolak_jika_ujian_sudah_punya_periode(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMembacaTanpaJadwal();
        $partUjian->ujian->update(['aktif' => true]);

        PeriodeUjian::create([
            'ujian_id' => $partUjian->ujian_id,
            'judul' => 'Periode Susunan Terkunci',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(12)->toDateString(),
            'aktif' => true,
        ]);

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoal($partUjian),
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_susunan_soal_ditolak_jika_ujian_sudah_punya_sesi(): void
    {
        $this->masukSebagai('admin');

        $partUjian = $this->partMembacaTanpaJadwal();
        $partUjian->ujian->update(['aktif' => true]);

        SesiUjian::create([
            'ujian_id' => $partUjian->ujian_id,
            'pengguna_id' => Pengguna::where('email', 'peserta@ept.test')->firstOrFail()->id,
            'dimulai_pada' => now(),
        ]);

        $this->patch(route('admin.ujian.part.susunan', [$partUjian->ujian_id, $partUjian->id]), [
            'urutan_soal' => $this->payloadUrutanSoal($partUjian),
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_bank_soal_nonaktif_tidak_dapat_dipakai_ujian_baru(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->first();
        $bankSoal = BankSoal::create([
            'program_tes_id' => $programTes->id,
            'nama' => 'Bank Soal Nonaktif',
            'aktif' => false,
        ]);

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Dengan Bank Nonaktif',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
        ])->assertSessionHasErrors('bank_soal_id');

        $this->assertDatabaseMissing('ujian', ['judul' => 'Ujian Dengan Bank Nonaktif']);
    }

    public function test_ujian_tidak_dapat_dipindah_ke_program_tes_nonaktif(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->first();
        $programTesNonaktif = ProgramTes::create([
            'kode' => '010',
            'nama' => 'Program Tes Nonaktif Untuk Ujian',
            'batas_pelanggaran' => 3,
            'aktif' => false,
        ]);
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Yang Tidak Dipindahkan',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $this->put("/admin/ujian/{$ujian->id}", [
            'program_tes_id' => $programTesNonaktif->id,
            'judul' => $ujian->judul,
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => true,
        ])->assertSessionHasErrors('program_tes_id');

        $this->assertDatabaseHas('ujian', [
            'id' => $ujian->id,
            'program_tes_id' => $programTes->id,
        ]);
    }

    public function test_ujian_dengan_prodi_nonaktif_dapat_diperbarui_tanpa_menambah_prodi_nonaktif_baru(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $prodiAktif = ProgramStudi::where('kode', 'PBI')->firstOrFail();
        $prodiNonaktif = ProgramStudi::where('kode', 'TI')->firstOrFail();
        $prodiNonaktif->update(['aktif' => false]);

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Prodi Nonaktif',
            'mode' => 'tryout',
            'lingkup' => 'prodi',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $ujian->programStudi()->sync([$prodiAktif->id, $prodiNonaktif->id]);

        $this->put("/admin/ujian/{$ujian->id}", [
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Prodi Nonaktif Diperbarui',
            'mode' => 'tryout',
            'lingkup' => 'prodi',
            'program_studi_ids' => [$prodiAktif->id, $prodiNonaktif->id],
            'durasi_menit' => 60,
            'aktif' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Ujian Prodi Nonaktif Diperbarui', $ujian->fresh()->judul);
        $this->assertTrue($ujian->fresh()->programStudi()->where('program_studi.id', $prodiNonaktif->id)->exists());

        $prodiNonaktifBaru = ProgramStudi::create([
            'fakultas_id' => $prodiNonaktif->fakultas_id,
            'kode' => 'TINON',
            'nama' => 'Prodi Nonaktif Baru',
            'aktif' => false,
        ]);

        $this->put("/admin/ujian/{$ujian->id}", [
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Prodi Nonaktif Diperbarui',
            'mode' => 'tryout',
            'lingkup' => 'prodi',
            'program_studi_ids' => [$prodiAktif->id, $prodiNonaktifBaru->id],
            'durasi_menit' => 60,
            'aktif' => true,
        ])->assertSessionHasErrors('program_studi_ids.1');
    }

    public function test_part_ujian_dari_parent_lain_tidak_dapat_diakses(): void
    {
        $this->masukSebagai('superadmin');

        $partUjian = PartUjian::where('judul', 'Reading Section')->firstOrFail();
        $ujianLain = Ujian::create([
            'program_tes_id' => $partUjian->ujian->program_tes_id,
            'judul' => 'Ujian Parent Lain',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $this->delete("/admin/ujian/{$ujianLain->id}/part/{$partUjian->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('part_ujian', ['id' => $partUjian->id]);
    }

    public function test_superadmin_dapat_menghapus_ujian_tanpa_periode(): void
    {
        $this->masukSebagai('superadmin');

        $programTes = ProgramTes::where('nama', 'EPT')->first();

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Tanpa Jadwal',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $this->delete("/admin/ujian/{$ujian->id}")->assertRedirect();

        $this->assertDatabaseMissing('ujian', ['id' => $ujian->id]);
    }

    public function test_superadmin_tidak_dapat_menghapus_ujian_dengan_periode(): void
    {
        $this->masukSebagai('superadmin');

        $programTes = ProgramTes::where('nama', 'EPT')->first();

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Terjadwal',
            'mode' => 'tryout',
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Demo',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);

        $this->delete("/admin/ujian/{$ujian->id}")->assertRedirect();

        $this->assertDatabaseHas('ujian', ['id' => $ujian->id]);
    }

    public function test_sinkronisasi_membuat_part_section_yang_belum_ada_dan_menambahkan_soal(): void
    {
        $this->masukSebagai('admin');

        $ujian = $this->ujianTanpaJadwal();
        $ujian->update(['aktif' => false]);
        $sectionMembaca = Section::where('nama', 'Reading')->first();

        // Hapus section reading agar mirip ujian yang dibuat sebelum soal reading tersedia
        $ujian->partUjian()->where('section_id', $sectionMembaca->id)->delete();
        $this->assertFalse($ujian->fresh()->partUjian()->where('section_id', $sectionMembaca->id)->exists());

        $bankSoalId = PartUjian::where('ujian_id', $ujian->id)->value('bank_soal_id');
        $this->assertIsString($bankSoalId);
        $soalMembaca = Soal::where('bank_soal_id', $bankSoalId)
            ->where('section_id', $sectionMembaca->id)
            ->firstOrFail();

        $this->post("/admin/ujian/{$ujian->id}/sinkronkan-part")->assertRedirect();

        $partBaru = PartUjian::where('ujian_id', $ujian->id)
            ->where('section_id', $sectionMembaca->id)
            ->firstOrFail();
        $this->assertDatabaseHas('soal_part_ujian', [
            'part_ujian_id' => $partBaru->id,
            'soal_id' => $soalMembaca->id,
        ]);
    }

    public function test_sinkronisasi_idempoten_saat_semua_part_tersedia(): void
    {
        $this->masukSebagai('admin');

        $ujian = $this->ujianTanpaJadwal();
        $ujian->update(['aktif' => false]);

        $before = $ujian->partUjian()->count();

        $this->post("/admin/ujian/{$ujian->id}/sinkronkan-part")->assertRedirect();

        $this->assertEquals($before, $ujian->fresh()->partUjian()->count());
    }

    public function test_pembuatan_ujian_tryout_tanpa_soal_ditolak(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::create([
            'program_tes_id' => $programTes->id,
            'nama' => 'Bank Soal Tryout Tanpa Soal',
            'aktif' => true,
        ]);

        $this->post('/admin/ujian', [
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Try Out Tanpa Soal',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
        ])->assertSessionHasErrors('bank_soal_id');

        $this->assertDatabaseMissing('ujian', ['judul' => 'Try Out Tanpa Soal']);
    }

    public function test_part_ujian_tidak_dapat_dipindah_ke_section_program_tes_lain_atau_nonaktif(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::where('program_tes_id', $programTes->id)->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)->firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Part Section Uji',
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => false,
        ]);
        $part = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'judul' => 'Part Asal',
            'urutan' => 1,
            'jumlah_soal' => 0,
        ]);
        $programTesLain = ProgramTes::create([
            'kode' => '780',
            'nama' => 'Program Tes Lain Part Ujian',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        $sectionLain = Section::create([
            'program_tes_id' => $programTesLain->id,
            'kode' => '780001',
            'nama' => 'Section Program Tes Lain',
            'urutan' => 1,
            'durasi_menit' => 30,
            'aktif' => true,
        ]);
        $sectionNonaktif = Section::create([
            'program_tes_id' => $programTes->id,
            'kode' => '780002',
            'nama' => 'Section Nonaktif Part Ujian',
            'urutan' => 99,
            'durasi_menit' => 30,
            'aktif' => false,
        ]);

        $this->put(route('admin.ujian.part.perbarui', [$ujian->id, $part->id]), [
            'section_id' => $sectionLain->id,
            'judul' => 'Part Pindah Program Lain',
        ])->assertSessionHasErrors('section_id');

        $this->put(route('admin.ujian.part.perbarui', [$ujian->id, $part->id]), [
            'section_id' => $sectionNonaktif->id,
            'judul' => 'Part Pindah Section Nonaktif',
        ])->assertSessionHasErrors('section_id');

        $this->assertDatabaseHas('part_ujian', [
            'id' => $part->id,
            'section_id' => $section->id,
            'judul' => 'Part Asal',
        ]);
    }

    public function test_sinkronisasi_ujian_aktif_ditolak(): void
    {
        $this->masukSebagai('admin');

        $ujian = $this->ujianTanpaJadwal();

        $this->post(route('admin.ujian.sinkronkan-part', $ujian))
            ->assertRedirect()
            ->assertSessionHasErrors('ujian');
    }
}
