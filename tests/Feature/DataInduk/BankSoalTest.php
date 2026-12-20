<?php

namespace Tests\Feature\DataInduk;

use App\Models\BankSoal;
use App\Models\PartUjian;
use App\Models\Pengguna;
use App\Models\ProgramTes;
use App\Models\Section;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankSoalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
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

    private function buatUjianDenganPart(BankSoal $bankSoal, bool $aktif): Ujian
    {
        $section = Section::where('program_tes_id', $bankSoal->program_tes_id)->firstOrFail();
        $ujian = Ujian::create([
            'program_tes_id' => $bankSoal->program_tes_id,
            'judul' => 'Ujian Bank Soal '.($aktif ? 'Aktif' : 'Nonaktif').' '.uniqid(),
            'mode' => 'tryout',
            'lingkup' => 'umum',
            'durasi_menit' => 60,
            'aktif' => $aktif,
        ]);

        PartUjian::create([
            'ujian_id' => $ujian->id,
            'bank_soal_id' => $bankSoal->id,
            'section_id' => $section->id,
            'judul' => $section->nama,
            'urutan' => 1,
            'jumlah_soal' => 0,
        ]);

        return $ujian;
    }

    public function test_nama_bank_soal_harus_unik_per_program_tes(): void
    {
        $this->masukSebagai('admin');

        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $bankLama = BankSoal::where('program_tes_id', $programTes->id)->firstOrFail();

        $this->post('/pustaka-soal/bank-soal', [
            'program_tes_id' => $programTes->id,
            'nama' => $bankLama->nama,
            'deskripsi' => '',
            'aktif' => true,
        ])->assertSessionHasErrors('nama');

        $bankLain = BankSoal::create([
            'program_tes_id' => $programTes->id,
            'nama' => 'Bank Soal Unik Lain',
            'aktif' => true,
        ]);

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankLain), [
            'program_tes_id' => $programTes->id,
            'nama' => $bankLama->nama,
            'deskripsi' => '',
            'aktif' => true,
        ])->assertSessionHasErrors('nama');

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankLain), [
            'program_tes_id' => $programTes->id,
            'nama' => $bankLain->nama,
            'deskripsi' => 'Deskripsi sendiri tetap boleh.',
            'aktif' => true,
        ])->assertSessionHasNoErrors();

        $programTesLain = ProgramTes::create([
            'kode' => '777',
            'nama' => 'Program Tes Bank Unik Lain',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $this->post('/pustaka-soal/bank-soal', [
            'program_tes_id' => $programTesLain->id,
            'nama' => $bankLama->nama,
            'deskripsi' => '',
            'aktif' => true,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bank_soal', [
            'program_tes_id' => $programTesLain->id,
            'nama' => $bankLama->nama,
        ]);
    }

    public function test_bank_soal_yang_hanya_dipakai_ujian_nonaktif_tetap_dapat_diubah(): void
    {
        $this->masukSebagai('admin');

        $bankSoal = BankSoal::where('nama', 'Bank Soal Latihan')->firstOrFail();
        $ujian = $this->buatUjianDenganPart($bankSoal, false);
        $namaBaru = 'Bank Soal Latihan Diedit';

        $page = $this->get(route('pustaka-soal.bank-soal.program-tes', $bankSoal->program_tes_id))
            ->assertOk()
            ->inertiaPage();
        $bankPayload = collect($page['props']['bankSoal'])->firstWhere('id', $bankSoal->id);

        $this->assertSame(1, (int) $bankPayload['part_ujian_count']);
        $this->assertSame(0, (int) $bankPayload['part_ujian_aktif_count']);

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankSoal), [
            'program_tes_id' => $bankSoal->program_tes_id,
            'nama' => $namaBaru,
            'deskripsi' => 'Deskripsi baru dari ujian nonaktif.',
            'aktif' => true,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bankSoal->id,
            'nama' => $namaBaru,
        ]);

        $programTesLain = ProgramTes::create([
            'kode' => '778',
            'nama' => 'Program Tes Tujuan Bank Nonaktif',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankSoal), [
            'program_tes_id' => $programTesLain->id,
            'nama' => $namaBaru,
            'deskripsi' => 'Tetap tidak boleh pindah program tes.',
            'aktif' => true,
        ])->assertSessionHasErrors('program_tes_id');

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bankSoal->id,
            'program_tes_id' => $bankSoal->program_tes_id,
        ]);

        $ujian->update(['aktif' => true]);

        $namaSetelahAktif = 'Nama Bank Setelah Ujian Aktif';

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankSoal), [
            'program_tes_id' => $bankSoal->program_tes_id,
            'nama' => $namaSetelahAktif,
            'deskripsi' => '',
            'aktif' => true,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bankSoal->id,
            'nama' => $namaSetelahAktif,
        ]);
    }

    public function test_admin_tidak_dapat_mengubah_bank_soal_yang_ujiannya_sudah_menghasilkan_skor(): void
    {
        $this->masukSebagai('admin');

        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankSoal->id), [
            'program_tes_id' => $bankSoal->program_tes_id,
            'nama' => 'Nama Tidak Boleh Berubah',
            'deskripsi' => $bankSoal->deskripsi,
            'aktif' => $bankSoal->aktif,
        ])->assertSessionHasErrors([
            'bank_soal_id' => 'Bank soal tidak bisa diubah karena ujian yang menggunakan bank soal ini sudah memiliki skor peserta.',
        ]);

        $this->assertDatabaseHas('bank_soal', [
            'id' => $bankSoal->id,
            'nama' => 'Bank Soal Ujian Resmi',
        ]);
    }

    public function test_superadmin_tetap_dapat_mengubah_bank_soal_yang_ujiannya_sudah_menghasilkan_skor(): void
    {
        $this->masukSebagai('superadmin');

        $bankSoal = BankSoal::where('nama', 'Bank Soal Ujian Resmi')->firstOrFail();
        $namaBaru = 'Bank Soal Ujian Resmi Diperbaiki';

        $page = $this->get(route('pustaka-soal.bank-soal.program-tes', $bankSoal->program_tes_id))
            ->assertOk()
            ->inertiaPage();

        $bankPayload = collect($page['props']['bankSoal'])->firstWhere('id', $bankSoal->id);

        $this->assertGreaterThan(0, (int) $bankPayload['part_ujian_berskor_count']);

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
    }

    public function test_ujian_tidak_dapat_diaktifkan_jika_bank_soalnya_nonaktif(): void
    {
        $this->masukSebagai('admin');

        $bankSoal = BankSoal::where('nama', 'Bank Soal Latihan')->firstOrFail();
        $ujian = $this->buatUjianDenganPart($bankSoal, false);

        $this->put(route('pustaka-soal.bank-soal.perbarui', $bankSoal), [
            'program_tes_id' => $bankSoal->program_tes_id,
            'nama' => $bankSoal->nama,
            'deskripsi' => $bankSoal->deskripsi,
            'aktif' => false,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($bankSoal->fresh()->aktif);

        $this->put(route('admin.ujian.perbarui', $ujian), [
            'program_tes_id' => $ujian->program_tes_id,
            'judul' => $ujian->judul,
            'deskripsi' => $ujian->deskripsi,
            'mode' => $ujian->mode->value,
            'lingkup' => 'umum',
            'durasi_menit' => $ujian->durasi_menit,
            'aktif' => true,
        ])->assertSessionHasErrors('aktif');

        $this->assertFalse($ujian->fresh()->aktif);
    }
}
