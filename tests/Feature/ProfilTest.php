<?php

namespace Tests\Feature;

use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Enums\StatusSesi;
use App\Models\Fakultas;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodeUjian;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->get('/profil');

        $response
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profil/Ubah/edit')
                ->where('profil.peserta', null)
                ->missing('profil.verifikasi')
                ->where('profil.statistik.pendaftaran', 0)
                ->where('profil.statistik.ujian_diikuti', 0)
                ->where('profil.statistik.hasil_ujian', 0));
    }

    public function test_profile_page_shares_participant_profile_and_statistics(): void
    {
        $this->seed(RoleSeeder::class);

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Profil',
            'kode' => 'FPR',
            'aktif' => true,
        ]);
        $programStudi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Program Studi Profil',
            'kode' => 'PSP',
            'aktif' => true,
        ]);
        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole('peserta');

        ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '2200019999',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
        ]);

        SesiUjian::create([
            'pengguna_id' => $pengguna->id,
            'status' => StatusSesi::SUBMITTED,
            'dimulai_pada' => now(),
            'diserahkan_pada' => now(),
            'skor_total' => 500,
        ]);

        SesiUjian::create([
            'pengguna_id' => $pengguna->id,
            'status' => StatusSesi::PENDING,
        ]);

        $response = $this
            ->actingAs($pengguna)
            ->get('/profil');

        $response
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profil/Ubah/edit')
                ->where('profil.peserta.jenis_peserta', 'mahasiswa')
                ->where('profil.peserta.label_identitas', 'NIM')
                ->where('profil.peserta.nomor_identitas', '2200019999')
                ->where('profil.statistik.pendaftaran', 0)
                ->where('profil.statistik.ujian_diikuti', 1)
                ->where('profil.statistik.hasil_ujian', 1));
    }

    public function test_profile_information_can_be_updated(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->patch('/profil', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $pengguna->refresh();

        $this->assertSame('Test User', $pengguna->name);
        $this->assertSame('test@example.com', $pengguna->email);
        $this->assertNull($pengguna->email_verified_at);
    }

    public function test_nomor_telepon_dapat_diperbarui_dari_profil(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'nomor_telepon' => '081234567890',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $this->assertSame('081234567890', $pengguna->refresh()->nomor_telepon);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->patch('/profil', [
                'name' => 'Test User',
                'email' => $pengguna->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $this->assertNotNull($pengguna->refresh()->email_verified_at);
    }

    public function test_peserta_dapat_memperbarui_identitas_dari_profil(): void
    {
        $this->seed(RoleSeeder::class);

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Teknik',
            'kode' => 'FT',
            'aktif' => true,
        ]);
        $programStudi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Teknik Informatika',
            'kode' => 'TI',
            'aktif' => true,
        ]);

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole('peserta');

        $profil = ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
        ]);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => 'Peserta Diperbarui',
                'email' => $pengguna->email,
                'nomor_identitas' => '2200010099',
                'institusi' => null,
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudi->id,
                'tahun_mulai' => 2023,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $profil->refresh();

        $this->assertSame('2200010099', $profil->nomor_identitas);
        $this->assertSame(2023, $profil->tahun_mulai);
    }

    public function test_nim_mahasiswa_harus_berupa_angka_dari_profil(): void
    {
        $this->seed(RoleSeeder::class);

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Teknik',
            'kode' => 'FT',
            'aktif' => true,
        ]);
        $programStudi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Teknik Informatika',
            'kode' => 'TI',
            'aktif' => true,
        ]);

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole('peserta');

        ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
        ]);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'nomor_identitas' => 'NIM-2200010001',
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudi->id,
                'tahun_mulai' => 2022,
            ])
            ->assertSessionHasErrors('nomor_identitas');
    }

    public function test_nidn_dosen_harus_berupa_angka_dari_profil(): void
    {
        $this->seed(RoleSeeder::class);

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Teknik',
            'kode' => 'FT',
            'aktif' => true,
        ]);
        $programStudi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Teknik Informatika',
            'kode' => 'TI',
            'aktif' => true,
        ]);

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole('peserta');

        ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => '2200010002',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
        ]);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'nomor_identitas' => 'NIDN-2200010002',
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudi->id,
            ])
            ->assertSessionHasErrors('nomor_identitas');
    }

    public function test_peserta_tidak_dapat_mengubah_prodi_jika_pendaftaran_disetujui(): void
    {
        $this->seed(RoleSeeder::class);

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Teknik',
            'kode' => 'FT',
            'aktif' => true,
        ]);
        $programStudi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Teknik Informatika',
            'kode' => 'TI',
            'aktif' => true,
        ]);
        $programStudiLain = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Teknik Sipil',
            'kode' => 'TS',
            'aktif' => true,
        ]);

        $programTes = ProgramTes::create([
            'kode' => 'PT'.substr(uniqid(), -6),
            'nama' => 'Program Tes Uji',
            'batas_pelanggaran' => 3,
            'aktif' => true,
        ]);
        $ujian = Ujian::create([
            'program_tes_id' => $programTes->id,
            'judul' => 'Ujian Resmi Uji',
            'mode' => ModeUjian::OFFICIAL->value,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);
        $periode = PeriodeUjian::create([
            'ujian_id' => $ujian->id,
            'judul' => 'Periode Uji',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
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

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole('peserta');

        $profil = ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
        ]);

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $pengguna->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'nomor_identitas' => '2200010001',
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudiLain->id,
                'tahun_mulai' => 2022,
            ])
            ->assertSessionHasErrors('program_studi_id');

        $profil->refresh();

        $this->assertSame($programStudi->id, $profil->program_studi_id);
    }

    public function test_profile_photo_can_be_updated(): void
    {
        Storage::fake('public');

        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $pengguna->refresh();

        $this->assertNotNull($pengguna->foto);
        $this->assertStringStartsWith('photos/', $pengguna->foto);
        $this->assertStringEndsWith('.webp', $pengguna->foto);
        Storage::disk('public')->assertExists($pengguna->foto);
    }

    public function test_old_profile_photo_is_deleted_when_replaced(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('photos/lama.webp', 'old-photo');

        $pengguna = Pengguna::factory()->create([
            'foto' => 'photos/lama.webp',
        ]);

        $response = $this
            ->actingAs($pengguna)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->image('baru.jpg', 400, 400),
            ]);

        $response->assertSessionHasNoErrors();

        $pengguna->refresh();

        Storage::disk('public')->assertMissing('photos/lama.webp');
        Storage::disk('public')->assertExists($pengguna->foto);
    }

    public function test_profile_photo_must_be_an_image(): void
    {
        Storage::fake('public');

        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]);

        $response->assertSessionHasErrors('foto');
        $this->assertNull($pengguna->refresh()->foto);
    }

    public function test_profile_photo_size_is_limited(): void
    {
        Storage::fake('public');

        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->image('besar.jpg', 400, 400)->size(11 * 1024),
            ]);

        $response->assertSessionHasErrors('foto');
        $this->assertNull($pengguna->refresh()->foto);
    }

    public function test_profile_photo_dimensions_are_limited(): void
    {
        Storage::fake('public');

        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->image('lebar.jpg', 6001, 100),
            ]);

        $response->assertSessionHasErrors('foto');
        $this->assertNull($pengguna->refresh()->foto);
    }

    public function test_profile_photo_content_must_be_an_image(): void
    {
        Storage::fake('public');

        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->create('palsu.jpg', 100, 'application/pdf'),
            ]);

        $response->assertSessionHasErrors('foto');
        $this->assertNull($pengguna->refresh()->foto);
    }

    public function test_profile_photo_above_two_megabytes_is_compressed_and_stored(): void
    {
        Storage::fake('public');

        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->image('besar.jpg', 400, 400)->size(3000),
            ]);

        $response->assertSessionHasNoErrors();

        $pengguna->refresh();

        $this->assertNotNull($pengguna->foto);
        $this->assertStringEndsWith('.webp', $pengguna->foto);
        Storage::disk('public')->assertExists($pengguna->foto);
        $this->assertLessThanOrEqual(
            config('image.max_kb') * 1024,
            Storage::disk('public')->size($pengguna->foto),
        );
    }

    public function test_profil_dosen_tidak_menyimpan_tahun_dan_institusi(): void
    {
        $this->seed();

        $dosen = Pengguna::where('email', 'dosen@toefl.test')->firstOrFail();
        $profil = $dosen->profilPeserta;
        $profil->update([
            'tahun_mulai' => 2015,
            'institusi' => 'Institusi Lama',
        ]);

        $this->actingAs($dosen)
            ->patch('/profil', [
                'name' => $dosen->name,
                'email' => $dosen->email,
                'nomor_identitas' => $profil->nomor_identitas,
                'fakultas_id' => $profil->fakultas_id,
                'program_studi_id' => $profil->program_studi_id,
                'tahun_mulai' => 2015,
                'institusi' => 'Institusi Baru',
            ])
            ->assertRedirect('/profil');

        $profil->refresh();

        $this->assertNull($profil->tahun_mulai);
        $this->assertNull($profil->institusi);
    }

    public function test_profil_menolak_fakultas_dan_prodi_yang_tidak_cocok(): void
    {
        $this->seed();

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Uji '.uniqid(),
            'kode' => 'FU'.substr(uniqid(), -6),
            'aktif' => true,
        ]);
        $prodiLain = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Prodi Uji '.uniqid(),
            'kode' => 'PU'.substr(uniqid(), -6),
            'aktif' => true,
        ]);

        $pengguna = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $profil = $pengguna->profilPeserta;

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'nomor_identitas' => $profil->nomor_identitas,
                'fakultas_id' => $profil->fakultas_id,
                'program_studi_id' => $prodiLain->id,
                'tahun_mulai' => $profil->tahun_mulai,
            ])
            ->assertSessionHasErrors('program_studi_id');

        $this->assertSame($profil->program_studi_id, $profil->fresh()->program_studi_id);
    }
}
