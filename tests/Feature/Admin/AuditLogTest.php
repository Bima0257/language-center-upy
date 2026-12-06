<?php

namespace Tests\Feature\Admin;

use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\BankSoal;
use App\Models\PartSoal;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\Role;
use App\Models\Section;
use App\Models\Sertifikat;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Soal;
use App\Models\Ujian;
use App\Modules\DataInduk\Actions\TerbitkanSertifikat;
use App\Modules\Identity\Contracts\IdentityContract;
use App\Modules\PendaftaranUjian\Services\LayananPendaftaranUjian;
use App\Modules\Ujian\Services\LayananBankSoal;
use App\Modules\Ujian\Services\LayananSoal;
use App\Modules\Ujian\Services\LayananUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagaiAdmin(): Pengguna
    {
        $admin = Pengguna::where('email', 'admin@toefl.test')->firstOrFail();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        return $admin;
    }

    private function masukSebagaiSuperadmin(): Pengguna
    {
        $superadmin = Pengguna::where('email', 'superadmin@toefl.test')->firstOrFail();

        $this->post('/login', [
            'email' => $superadmin->email,
            'password' => 'password',
        ]);

        return $superadmin;
    }

    public function test_pembuatan_perubahan_dan_penghapusan_pengguna_dicatat(): void
    {
        $this->masukSebagaiAdmin();

        $identitas = app(IdentityContract::class);
        $role = Role::findByName('peserta');
        $programStudi = ProgramStudi::firstOrFail();

        $pengguna = $identitas->createUser([
            'name' => 'Pengguna Audit',
            'username' => 'pengguna-audit',
            'email' => 'pengguna-audit@toefl.test',
            'password' => 'Password123!',
            'status' => true,
            'role_ids' => [$role->id],
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => 'AUDIT-001',
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'created',
            'subject_type' => Pengguna::class,
            'subject_id' => $pengguna->id,
        ]);

        $identitas->updateUser($pengguna, ['name' => 'Pengguna Audit Diubah']);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'updated',
            'subject_type' => Pengguna::class,
            'subject_id' => $pengguna->id,
        ]);

        $identitas->deleteUser($pengguna);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'deleted',
            'subject_type' => Pengguna::class,
            'subject_id' => $pengguna->id,
        ]);
    }

    public function test_pembuatan_dan_perubahan_ujian_dicatat(): void
    {
        $this->masukSebagaiAdmin();

        $layanan = app(LayananUjian::class);
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $ujian = $layanan->buatDenganPart([
            'program_tes_id' => $programTes->id,
            'bank_soal_id' => $bankSoal->id,
            'judul' => 'Ujian Audit Log',
            'deskripsi' => 'Ujian untuk test audit log.',
            'mode' => ModeUjian::TRYOUT->value,
            'lingkup' => 'umum',
            'durasi_menit' => 120,
            'aktif' => true,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'created',
            'subject_type' => Ujian::class,
            'subject_id' => $ujian->id,
        ]);

        $layanan->perbarui($ujian, [
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Audit Log Diubah',
            'deskripsi' => 'Ujian untuk test audit log.',
            'mode' => ModeUjian::TRYOUT->value,
            'lingkup' => 'umum',
            'durasi_menit' => 120,
            'aktif' => true,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'updated',
            'subject_type' => Ujian::class,
            'subject_id' => $ujian->id,
        ]);
    }

    public function test_approval_pendaftaran_dicatat(): void
    {
        $admin = $this->masukSebagaiAdmin();
        $pendaftaran = $this->buatPendaftaranPending();

        app(LayananPendaftaranUjian::class)->setujui($pendaftaran->id, $admin->id);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'approved',
            'subject_type' => PendaftaranUjian::class,
            'subject_id' => $pendaftaran->id,
        ]);
    }

    public function test_pembuatan_sertifikat_dicatat(): void
    {
        $this->masukSebagaiAdmin();

        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $ujian = Ujian::where('judul', 'Ujian Resmi EPT')->firstOrFail();
        $sesi = SesiUjian::create([
            'ujian_id' => $ujian->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now()->subHour(),
            'diserahkan_pada' => now(),
            'skor_total' => 80,
            'skor_total_maksimum' => 100,
            'lulus' => true,
        ]);

        app(TerbitkanSertifikat::class)->executeManual($sesi);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'created',
            'subject_type' => Sertifikat::class,
        ]);
    }

    public function test_perubahan_pengaturan_dicatat(): void
    {
        $this->masukSebagaiSuperadmin();

        $this->patch(route('admin.pengaturan.perbarui'), [
            'nilai' => [
                ['kunci' => 'certificate_validity_days', 'nilai' => '730'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'event' => 'updated',
        ]);
    }

    public function test_pembuatan_bank_soal_dan_soal_dicatat(): void
    {
        $this->masukSebagaiAdmin();

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $section = Section::where('program_tes_id', $programTes->id)
            ->where('nama', 'Reading')
            ->firstOrFail();

        app(LayananBankSoal::class)->simpan([
            'program_tes_id' => $programTes->id,
            'nama' => 'Bank Soal Audit Log',
            'deskripsi' => 'Bank soal untuk test audit log.',
            'aktif' => true,
        ]);

        $bankSoal = BankSoal::where('nama', 'Bank Soal Audit Log')->firstOrFail();

        $this->assertDatabaseHas('activity_log', [
            'event' => 'created',
            'subject_type' => BankSoal::class,
            'subject_id' => $bankSoal->id,
        ]);

        $partSoal = PartSoal::create([
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'nama' => 'Part Audit Log',
            'urutan' => 1,
            'aktif' => true,
        ]);

        app(LayananSoal::class)->simpan([
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'part_soal_id' => $partSoal->id,
            'teks_soal' => 'Soal audit log',
            'pilihan_a' => 'A',
            'pilihan_b' => 'B',
            'pilihan_c' => 'C',
            'pilihan_d' => 'D',
            'kunci_jawaban' => 'A',
            'urutan' => 1,
        ]);

        $soal = Soal::where('teks_soal', 'Soal audit log')->firstOrFail();

        $this->assertDatabaseHas('activity_log', [
            'event' => 'created',
            'subject_type' => Soal::class,
            'subject_id' => $soal->id,
        ]);
    }

    private function buatPendaftaranPending(): PendaftaranUjian
    {
        $programTes = ProgramTes::firstOrFail();
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Audit Pendaftaran',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Audit Pendaftaran',
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
            'aktif' => true,
        ]);
        PeriodePendaftaranUjian::create([
            'periode_ujian_id' => $periode->id,
            'nama' => 'Pendaftaran Audit',
            'tanggal_dibuka' => now()->subDay()->toDateString(),
            'jam_dibuka' => '00:00:00',
            'tanggal_ditutup' => now()->addDays(2)->toDateString(),
            'jam_ditutup' => '23:59:59',
            'aktif' => true,
        ]);
        $slot = SlotUjian::create([
            'periode_ujian_id' => $periode->id,
            'tanggal' => now()->addDay()->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 30,
            'aktif' => true,
        ]);

        return PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $peserta->id,
            'status' => StatusPendaftaranUjian::PENDING,
            'lokasi_bukti_pembayaran' => 'payments/audit.png',
        ]);
    }
}
