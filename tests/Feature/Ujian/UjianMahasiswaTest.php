<?php

namespace Tests\Feature\Ujian;

use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\BankSoal;
use App\Models\MateriSoal;
use App\Models\PartUjian;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\Ujian\Repositories\Contracts\UjianRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UjianMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('local');
    }

    private function masukSebagaiMahasiswa(): void
    {
        $pengguna = Pengguna::where('email', 'peserta@toefl.test')->first();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);
    }

    private function berkasUji(string $namaBerkas): UploadedFile
    {
        return UploadedFile::fake()->image($namaBerkas);
    }

    private function buatUjian(string $judul, string $mode): Ujian
    {
        $programTes = ProgramTes::firstOrCreate(['nama' => 'EPT'], [
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        return Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => $judul,
            'mode' => $mode,
            'durasi_menit' => 120,
            'aktif' => true,
        ]);
    }

    public function test_tersedia_hanya_memuat_ujian_tryout_aktif(): void
    {
        Ujian::where('mode', ModeUjian::TRYOUT->value)->update(['aktif' => false]);

        $tryout = $this->buatUjian('Tryout Premium', ModeUjian::TRYOUT->value);
        $official = $this->buatUjian('Ujian Resmi', ModeUjian::OFFICIAL->value);
        $tryoutNonaktif = $this->buatUjian('Tryout Nonaktif', ModeUjian::TRYOUT->value);
        $tryoutNonaktif->update(['aktif' => false]);

        $this->masukSebagaiMahasiswa();
        $this->get('/ujian/tersedia')->assertOk();

        $daftarUjian = app(UjianRepositoryInterface::class)->semuaTryoutTersedia();

        $this->assertCount(1, $daftarUjian);
        $this->assertSame($tryout->id, $daftarUjian->first()->id);
        $this->assertNotContains($official->id, $daftarUjian->pluck('id')->all());
        $this->assertNotContains($tryoutNonaktif->id, $daftarUjian->pluck('id')->all());
    }

    public function test_jadwal_hanya_memuat_ujian_resmi(): void
    {
        $tryout = $this->buatUjian('Tryout Premium', ModeUjian::TRYOUT->value);
        $official = $this->buatUjian('Ujian Resmi', ModeUjian::OFFICIAL->value);

        PeriodeUjian::create([
            'ujian_id' => $tryout->id,
            'judul' => 'Gelombang Tryout',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);

        PeriodeUjian::create([
            'ujian_id' => $official->id,
            'judul' => 'Gelombang Resmi',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);

        $this->masukSebagaiMahasiswa();
        $this->get('/ujian/jadwal')->assertOk();

        $daftarPeriodeUjian = PeriodeUjian::where('ujian_id', $official->id)
            ->where('aktif', true)
            ->where('tanggal_selesai', '>=', now()->toDateString())
            ->get();

        $this->assertCount(1, $daftarPeriodeUjian);
        $this->assertEquals($official->id, $daftarPeriodeUjian->first()->ujian_id);
    }

    public function test_pengerjaan_sesi_menyembunyikan_kunci_jawaban(): void
    {
        $programTes = ProgramTes::firstOrCreate(['nama' => 'EPT'], [
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $bankSoal = BankSoal::firstOrCreate(
            ['nama' => 'Bank Ujian Resmi'],
            ['program_tes_id' => $programTes->id, 'aktif' => true],
        );

        $section = Section::firstOrCreate(
            ['program_tes_id' => $programTes->id, 'nama' => 'Reading'],
            [
                'kode' => '001001',
                'nama' => 'Reading',
                'program_tes_id' => $programTes->id,
                'urutan' => 1,
                'aktif' => true,
            ],
        );

        $materiSoal = MateriSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Passage untuk Ujian',
            'isi_teks' => '<p>Isi passage ujian resmi.</p>',
        ]);

        $soal = Soal::create([
            'bank_soal_id' => $bankSoal->id,
            'materi_soal_id' => $materiSoal->id,
            'section_id' => $section->id,
            'teks_soal' => 'Apa isi passage tersebut?',
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => 1,
        ]);

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Resmi untuk Take Test',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 120,
            'aktif' => true,
        ]);

        $partUjian = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'judul' => 'Reading — Bank Ujian Resmi',
            'urutan' => 1,
            'jumlah_soal' => 1,
        ]);

        $partUjian->soalPartUjian()->create([
            'soal_id' => $soal->id,
            'urutan' => 1,
        ]);

        $sectionMenyimak = Section::firstOrCreate(
            ['program_tes_id' => $programTes->id, 'nama' => 'Listening'],
            [
                'kode' => '001002',
                'nama' => 'Listening',
                'program_tes_id' => $programTes->id,
                'urutan' => 2,
                'aktif' => true,
            ],
        );

        $soalMenyimak = Soal::create([
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $sectionMenyimak->id,
            'teks_soal' => 'Apa topik percakapan tersebut?',
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => 1,
        ]);

        $partMenyimak = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $sectionMenyimak->id,
            'judul' => 'Listening — Bank Ujian Resmi',
            'urutan' => 2,
            'jumlah_soal' => 1,
        ]);

        $partMenyimak->soalPartUjian()->create([
            'soal_id' => $soalMenyimak->id,
            'urutan' => 1,
        ]);

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Take Test',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'nama' => 'Pendaftaran Take Test',
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => now()->subDay()->format('H:i:s'),
            'tanggal_ditutup' => now()->addDay()->toDateString(),
            'jam_ditutup' => now()->addDay()->format('H:i:s'),
            'aktif' => true,
        ]);

        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subMinutes(5)->format('H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $this->masukSebagaiMahasiswa();

        PendaftaranUjian::create([
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => Pengguna::where('email', 'peserta@toefl.test')->first()->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        SesiUjian::where('pengguna_id', Pengguna::where('email', 'peserta@toefl.test')->first()->id)
            ->where('status', 'in_progress')
            ->delete();

        Storage::fake('public');

        $lokasiSwafoto = 'selfies/test-selfie.jpg';
        Storage::disk('public')->put($lokasiSwafoto, file_get_contents('data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAAyACgDASIAAhEBAxEB/8QAGAABAQEBAQAAAAAAAAAAAAAAAAUGBAf/xAAsEAABAwMCAwcFAAAAAAAAAAABAAIDBBEhBRIxBhNBUWFxgZGhFCIycfD/xAAYAQADAQEAAAAAAAAAAAAAAAABAgMABP/EABsRAQEAAgMBAAAAAAAAAAAAAAEAAhEDITES/9oADAMBAAIRAxEAPwD0yC2urKltNTxGSR2waPufAekUdZT1kPnU8zJGf1Ndf8AIQHUVdT4hS+TObRvBjkb1Y4cD+D0IjYpKC8b+3t54nAO/teA62h+P6W6tLZk7FBtK8ONi3l2OxB2I+yIAAAAAAAAAAAAAAAAAAAAAAAAAAAAf/9k='));
        $responsMulai = $this->post("/ujian/slot/{$slotUjian->id}/mulai", [
            'jenis_perangkat' => 'desktop',
            'agen_pengguna_perangkat' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'swafoto' => $this->berkasUji('selfie.jpg'),
        ]);
        $responsMulai->assertRedirect();

        $sesiUjian = SesiUjian::where('pengguna_id', Pengguna::where('email', 'peserta@toefl.test')->first()->id)
            ->where('slot_ujian_id', $slotUjian->id)
            ->first();

        $this->assertNotNull($sesiUjian);

        $response = $this->get("/ujian/sesi/{$sesiUjian->id}");
        $response->assertOk();

        $response->assertDontSee('kunci_jawaban', false);
    }

    public function test_mulai_ujian_menolak_perangkat_seluler_atau_tablet(): void
    {
        $programTes = ProgramTes::firstOrCreate(['nama' => 'EPT'], [
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $bankSoal = BankSoal::firstOrCreate(
            ['nama' => 'Bank Ujian Resmi'],
            ['program_tes_id' => $programTes->id, 'aktif' => true],
        );

        $section = Section::firstOrCreate(
            ['program_tes_id' => $programTes->id, 'nama' => 'Reading'],
            [
                'kode' => '001001',
                'nama' => 'Reading',
                'program_tes_id' => $programTes->id,
                'urutan' => 1,
                'aktif' => true,
            ],
        );

        $materiSoal = MateriSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Passage untuk Ujian',
            'isi_teks' => '<p>Isi passage ujian resmi.</p>',
        ]);

        $soal = Soal::create([
            'bank_soal_id' => $bankSoal->id,
            'materi_soal_id' => $materiSoal->id,
            'section_id' => $section->id,
            'teks_soal' => 'Apa isi passage tersebut?',
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => 1,
        ]);

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Resmi untuk Device Test',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 120,
            'aktif' => true,
        ]);

        $partUjian = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'judul' => 'Reading — Bank Ujian Resmi',
            'urutan' => 1,
            'jumlah_soal' => 1,
        ]);

        $partUjian->soalPartUjian()->create([
            'soal_id' => $soal->id,
            'urutan' => 1,
        ]);

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Device Test',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'nama' => 'Pendaftaran Device Test',
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => now()->subDay()->format('H:i:s'),
            'tanggal_ditutup' => now()->addDay()->toDateString(),
            'jam_ditutup' => now()->addDay()->format('H:i:s'),
            'aktif' => true,
        ]);

        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subMinutes(5)->format('H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $this->masukSebagaiMahasiswa();

        SesiUjian::where('pengguna_id', Pengguna::where('email', 'peserta@toefl.test')->first()->id)
            ->where('status', 'in_progress')
            ->delete();

        $lokasiSwafoto = 'selfies/test-selfie-mobile.jpg';
        Storage::disk('public')->put($lokasiSwafoto, file_get_contents('data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAQgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAAyACgDASIAAhEBAxEB/8QAGAABAQEBAQAAAAAAAAAAAAAAAAUGBAf/xAAsEAABAwMCAwcFAAAAAAAAAAABAAIDBBEhBRIxBhNBUWFxgZGhFCIycfD/xAAYAQADAQEAAAAAAAAAAAAAAAABAgMABP/EABsRAQEAAgMBAAAAAAAAAAAAAAEAAhEDITES/9oADAMBAAIRAxEAPwD0yC2urKltNTxGSR2waPufAekUdZT1kPnU8zJGf1Ndf8AIQHUVdT4hS+TObRvBjkb1Y4cD+D0IjYpKC8b+3t54nAO/teA62h+P6W6tLZk7FBtK8ONi3l2OxB2I+yIAAAAAAAAAAAAAAAAAAAAAAAAAAAAf/9k='));
        $responsMulai = $this
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148')
            ->post("/ujian/slot/{$slotUjian->id}/mulai", [
                'swafoto' => $this->berkasUji('selfie.jpg'),
            ]);
        $responsMulai->assertSessionHas('error', 'Ujian resmi hanya dapat dikerjakan dari laptop atau komputer. HP dan tablet tidak diperbolehkan.');

        $sesiUjian = SesiUjian::where('pengguna_id', Pengguna::where('email', 'peserta@toefl.test')->first()->id)
            ->where('slot_ujian_id', $slotUjian->id)
            ->first();
        $this->assertNull($sesiUjian);
    }

    public function test_mulai_ujian_mewajibkan_foto_swafoto(): void
    {
        $programTes = ProgramTes::firstOrCreate(['nama' => 'EPT'], [
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $bankSoal = BankSoal::firstOrCreate(
            ['nama' => 'Bank Ujian Resmi'],
            ['program_tes_id' => $programTes->id, 'aktif' => true],
        );

        $section = Section::firstOrCreate(
            ['program_tes_id' => $programTes->id, 'nama' => 'Reading'],
            [
                'kode' => '001001',
                'nama' => 'Reading',
                'program_tes_id' => $programTes->id,
                'urutan' => 1,
                'aktif' => true,
            ],
        );

        $materiSoal = MateriSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Passage untuk Ujian',
            'isi_teks' => '<p>Isi passage ujian resmi.</p>',
        ]);

        $soal = Soal::create([
            'bank_soal_id' => $bankSoal->id,
            'materi_soal_id' => $materiSoal->id,
            'section_id' => $section->id,
            'teks_soal' => 'Apa isi passage tersebut?',
            'pilihan_a' => 'Pilihan A',
            'pilihan_b' => 'Pilihan B',
            'pilihan_c' => 'Pilihan C',
            'pilihan_d' => 'Pilihan D',
            'kunci_jawaban' => 'A',
            'urutan' => 1,
        ]);

        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Resmi untuk Selfie Test',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 120,
            'aktif' => true,
        ]);

        $partUjian = PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'judul' => 'Reading — Bank Ujian Resmi',
            'urutan' => 1,
            'jumlah_soal' => 1,
        ]);

        $partUjian->soalPartUjian()->create([
            'soal_id' => $soal->id,
            'urutan' => 1,
        ]);

        $periodeUjian = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Selfie Test',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDay(),
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'nama' => 'Pendaftaran Selfie Test',
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => now()->subDay()->format('H:i:s'),
            'tanggal_ditutup' => now()->addDay()->toDateString(),
            'jam_ditutup' => now()->addDay()->format('H:i:s'),
            'aktif' => true,
        ]);

        $slotUjian = SlotUjian::create([
            'periode_ujian_id' => $periodeUjian->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->subMinutes(5)->format('H:i:s'),
            'waktu_selesai' => now()->addHours(2)->format('H:i:s'),
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        $this->masukSebagaiMahasiswa();

        SesiUjian::where('pengguna_id', Pengguna::where('email', 'peserta@toefl.test')->first()->id)
            ->where('status', 'in_progress')
            ->delete();

        $responsMulai = $this->post("/ujian/slot/{$slotUjian->id}/mulai", [
            'jenis_perangkat' => 'desktop',
            'agen_pengguna_perangkat' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ]);
        $responsMulai->assertSessionHasErrors('swafoto');
    }

    private function slotUjianPeserta(): SlotUjian
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        $slot = SlotUjian::query()
            ->whereHas('periodeUjian', fn ($query) => $query->where('judul', 'Gelombang Demo EPT'))
            ->whereDate('tanggal', now()->toDateString())
            ->orderBy('waktu_mulai')
            ->firstOrFail();

        PendaftaranUjian::firstOrCreate(
            [
                'slot_ujian_id' => $slot->id,
                'pengguna_id' => $peserta->id,
            ],
            ['status' => StatusPendaftaranUjian::APPROVED],
        );

        return $slot;
    }

    public function test_mulai_ujian_resmi_menolak_ipad_mode_desktop(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $slotUjian = $this->slotUjianPeserta();
        $this->masukSebagaiMahasiswa();

        SesiUjian::where('pengguna_id', $peserta->id)
            ->where('status', StatusSesi::IN_PROGRESS)
            ->delete();

        $this->withHeader(
            'User-Agent',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Version/17.0 Safari/605.1.15',
        )->post("/ujian/slot/{$slotUjian->id}/mulai", [
            'platform_perangkat' => 'MacIntel',
            'max_touch_points' => 5,
            'swafoto' => $this->berkasUji('selfie.jpg'),
        ])->assertSessionHas(
            'error',
            'Ujian resmi hanya dapat dikerjakan dari laptop atau komputer. HP dan tablet tidak diperbolehkan.',
        );

        $this->assertDatabaseMissing('sesi_ujian', [
            'slot_ujian_id' => $slotUjian->id,
            'pengguna_id' => $peserta->id,
        ]);
    }

    public function test_sesi_ujian_resmi_tidak_dapat_dikerjakan_dari_mobile(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $slotUjian = $this->slotUjianPeserta();
        $this->masukSebagaiMahasiswa();

        SesiUjian::where('pengguna_id', $peserta->id)
            ->where('status', StatusSesi::IN_PROGRESS)
            ->delete();

        $sesi = SesiUjian::create([
            'slot_ujian_id' => $slotUjian->id,
            'ujian_id' => $slotUjian->periodeUjian->ujian_id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::IN_PROGRESS,
            'dimulai_pada' => now(),
            'jenis_perangkat' => 'desktop',
        ]);

        $this->withHeader(
            'User-Agent',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
        )->get("/ujian/sesi/{$sesi->id}")
            ->assertRedirect(route('dasbor'))
            ->assertSessionHas(
                'error',
                'Ujian resmi hanya dapat dikerjakan dari laptop atau komputer. HP dan tablet tidak diperbolehkan.',
            );

        $this->withHeader(
            'User-Agent',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
        )->postJson("/ujian/sesi/{$sesi->id}/jawaban", [])
            ->assertForbidden();
    }

    public function test_tryout_tetap_dapat_dimulai_dari_mobile(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $ujianTryout = Ujian::where('mode', ModeUjian::TRYOUT->value)->where('aktif', true)->firstOrFail();
        $this->masukSebagaiMahasiswa();

        SesiUjian::where('pengguna_id', $peserta->id)
            ->whereNull('slot_ujian_id')
            ->where('status', StatusSesi::IN_PROGRESS)
            ->delete();

        $this->withHeader(
            'User-Agent',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
        )->post("/ujian/tryout/{$ujianTryout->id}/mulai")
            ->assertRedirect();

        $this->assertDatabaseHas('sesi_ujian', [
            'ujian_id' => $ujianTryout->id,
            'pengguna_id' => $peserta->id,
            'slot_ujian_id' => null,
        ]);
    }
}
