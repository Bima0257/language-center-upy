<?php

namespace Tests\Feature;

use App\Enums\JenisPeserta;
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
use App\Models\Role;
use App\Models\SesiUjian;
use App\Models\SlotUjian;
use App\Models\Ujian;
use App\Modules\Pengguna\Services\LayananOrientasi;
use App\Notifications\VerifikasiEmail;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    private function tandaiDokumenLengkap(Pengguna $pengguna, ProfilPeserta $profil): void
    {
        $pengguna->update(['foto' => 'photos/test.png']);

        if ($profil->jenis_peserta === JenisPeserta::MAHASISWA) {
            $profil->update(['lokasi_ktm' => 'ktm/test.png']);
        }
    }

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

        $profil = ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '2200019999',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
        ]);
        $this->tandaiDokumenLengkap($pengguna, $profil);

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
        $this->tandaiDokumenLengkap($pengguna, $profil);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => 'Peserta Diperbarui',
                'email' => $pengguna->email,
                'jenis_kelamin' => 'perempuan',
                'nomor_identitas' => '2200010099',
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudi->id,
                'tahun_mulai' => 2023,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $profil->refresh();

        $this->assertSame('2200010099', $profil->nomor_identitas);
        $this->assertSame('perempuan', $profil->jenis_kelamin?->value);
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

        $profil = ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
        ]);
        $this->tandaiDokumenLengkap($pengguna, $profil);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'jenis_kelamin' => 'laki-laki',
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

        $profil = ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => '2200010002',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
        ]);
        $this->tandaiDokumenLengkap($pengguna, $profil);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'jenis_kelamin' => 'perempuan',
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
        $this->tandaiDokumenLengkap($pengguna, $profil);

        PendaftaranUjian::create([
            'slot_ujian_id' => $slot->id,
            'pengguna_id' => $pengguna->id,
            'status' => StatusPendaftaranUjian::APPROVED,
        ]);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'jenis_kelamin' => 'laki-laki',
                'nomor_identitas' => '2200010001',
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudiLain->id,
                'tahun_mulai' => 2022,
            ])
            ->assertSessionHasErrors('program_studi_id');

        $profil->refresh();

        $this->assertSame($programStudi->id, $profil->program_studi_id);
    }

    public function test_mahasiswa_dapat_memperbarui_ktm_secara_privat(): void
    {
        Storage::fake('local');
        $this->seed();

        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->actingAs($pengguna)
            ->post('/profil/ktm', [
                'ktm' => UploadedFile::fake()->image('ktm.jpg', 1200, 800),
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasNoErrors();

        $profil = $pengguna->fresh()->profilPeserta;

        $this->assertStringStartsWith('ktm/', $profil->lokasi_ktm);
        Storage::disk('local')->assertExists($profil->lokasi_ktm);
    }

    public function test_dosen_tidak_dapat_mengunggah_ktm(): void
    {
        Storage::fake('local');
        $this->seed();

        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();

        $this->actingAs($dosen)
            ->post('/profil/ktm', [
                'ktm' => UploadedFile::fake()->image('ktm.jpg', 1200, 800),
            ])
            ->assertSessionHasErrors('ktm');
    }

    public function test_ktm_privat_hanya_dapat_diakses_pemilik_dan_admin(): void
    {
        Storage::fake('local');
        $this->seed();

        $pemilik = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $pemilik->profilPeserta->update(['lokasi_ktm' => 'ktm/uji-privat.webp']);
        Storage::disk('local')->put('ktm/uji-privat.webp', 'ktm');

        $this->actingAs($pemilik)
            ->get('/media-privat/ktm/uji-privat.webp')
            ->assertOk();

        $this->post('/logout');
        $pesertaLain = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $this->actingAs($pesertaLain)
            ->get('/media-privat/ktm/uji-privat.webp')
            ->assertForbidden();

        $this->post('/logout');
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();
        $this->actingAs($admin)
            ->get('/media-privat/ktm/uji-privat.webp')
            ->assertOk();
    }

    public function test_profil_tidak_lengkap_tanpa_foto_atau_ktm(): void
    {
        $this->seed();

        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $this->assertTrue($peserta->profilTerverifikasi());

        $peserta->update(['foto' => null]);
        $this->assertFalse($peserta->fresh()->profilTerverifikasi());

        $peserta->update(['foto' => 'photos/demo-peserta.png']);
        $peserta->profilPeserta->update(['lokasi_ktm' => null]);
        $this->assertFalse($peserta->fresh()->profilTerverifikasi());

        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $dosen->update(['foto' => null]);
        $this->assertFalse($dosen->fresh()->profilTerverifikasi());

        $dosen->update(['foto' => 'photos/demo-dosen.png']);
        $this->assertTrue($dosen->fresh()->profilTerverifikasi());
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
                'foto' => UploadedFile::fake()->image('besar.jpg', 400, 400)->size(6 * 1024),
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

    public function test_profil_dosen_tidak_menyimpan_tahun(): void
    {
        $this->seed();

        $dosen = Pengguna::where('email', 'dosen@ept.test')->firstOrFail();
        $profil = $dosen->profilPeserta;
        $profil->update([
            'tahun_mulai' => 2015,
        ]);

        $this->actingAs($dosen)
            ->patch('/profil', [
                'name' => $dosen->name,
                'email' => $dosen->email,
                'jenis_kelamin' => 'laki-laki',
                'nomor_identitas' => $profil->nomor_identitas,
                'fakultas_id' => $profil->fakultas_id,
                'program_studi_id' => $profil->program_studi_id,
                'tahun_mulai' => 2015,
            ])
            ->assertRedirect('/profil');

        $profil->refresh();

        $this->assertNull($profil->tahun_mulai);
    }

    public function test_peserta_tetap_dapat_memperbarui_profil_saat_fakultas_dan_prodi_nonaktif(): void
    {
        $this->seed(RoleSeeder::class);

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Nonaktif',
            'kode' => 'FNR',
            'aktif' => true,
        ]);
        $programStudi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Prodi Nonaktif',
            'kode' => 'PNR',
            'aktif' => true,
        ]);

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole('peserta');

        $profil = ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '2200017777',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
        ]);
        $this->tandaiDokumenLengkap($pengguna, $profil);

        $fakultas->update(['aktif' => false]);
        $programStudi->update(['aktif' => false]);

        $page = $this->actingAs($pengguna)->get('/profil')->assertOk()->inertiaPage();
        $fakultasProps = collect($page['props']['profil']['fakultas']);
        $prodiProps = collect($page['props']['profil']['programStudi']);

        $this->assertTrue($fakultasProps->contains('id', $fakultas->id));
        $this->assertTrue($prodiProps->contains('id', $programStudi->id));

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => 'Peserta Prodi Nonaktif',
                'email' => $pengguna->email,
                'jenis_kelamin' => 'laki-laki',
                'nomor_identitas' => '2200017777',
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudi->id,
                'tahun_mulai' => 2022,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $this->assertSame('Peserta Prodi Nonaktif', $pengguna->fresh()->name);
        $this->assertSame($programStudi->id, $profil->fresh()->program_studi_id);
    }

    public function test_perubahan_email_mengirim_notifikasi_verifikasi(): void
    {
        Notification::fake();

        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => 'email-baru@example.com',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profil');

        $this->assertNull($pengguna->fresh()->email_verified_at);
        Notification::assertSentTo($pengguna, VerifikasiEmail::class);
    }

    public function test_perubahan_email_tetap_tersimpan_saat_notifikasi_verifikasi_gagal(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->mock(Dispatcher::class, function ($mock): void {
            $mock->shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP gagal.'));
        });

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => 'email-gagal-kirim@example.com',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHas(
                'error',
                'Profil diperbarui, tetapi kode verifikasi gagal dikirim. Silakan buka halaman verifikasi email untuk mengirim ulang kode.',
            );

        $this->assertSame('email-gagal-kirim@example.com', $pengguna->fresh()->email);
        $this->assertNull($pengguna->fresh()->email_verified_at);
    }

    public function test_perubahan_profil_dicatat_di_aktivitas(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => 'Nama Profil Baru',
                'email' => $pengguna->email,
            ])
            ->assertRedirect('/profil');

        $this->assertDatabaseHas('activity_log', [
            'event' => 'profile_updated',
            'subject_type' => Pengguna::class,
            'subject_id' => $pengguna->id,
        ]);

        $log = Activity::query()->where('event', 'profile_updated')->latest('id')->firstOrFail();

        $this->assertContains('name', $log->properties->get('changed_fields'));
        $this->assertNotContains('password', $log->properties->get('changed_fields'));
    }

    public function test_perubahan_foto_ktm_dan_password_dicatat_di_aktivitas(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->seed();

        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->actingAs($peserta)
            ->post('/profil/foto', [
                'foto' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ])->assertRedirect('/profil');

        $this->actingAs($peserta)
            ->post('/profil/ktm', [
                'ktm' => UploadedFile::fake()->image('ktm.jpg', 1200, 800),
            ])->assertRedirect('/profil');

        $this->actingAs($peserta)
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'Sandi-Baru-123!',
                'password_confirmation' => 'Sandi-Baru-123!',
            ])->assertRedirect();

        foreach (['profile_photo_updated', 'ktm_updated', 'password_updated'] as $event) {
            $this->assertDatabaseHas('activity_log', [
                'event' => $event,
                'subject_type' => Pengguna::class,
                'subject_id' => $peserta->id,
            ]);
        }
    }

    public function test_rollback_onboarding_mempertahankan_foto_lama(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Rollback',
            'kode' => 'FRB',
            'aktif' => true,
        ]);
        $programStudi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Prodi Rollback',
            'kode' => 'PRB',
            'aktif' => true,
        ]);

        $pengguna = Pengguna::factory()->create(['foto' => 'photos/foto-lama.webp']);
        $pengguna->assignRole('peserta');
        Storage::disk('public')->put('photos/foto-lama.webp', 'foto lama');

        $profil = ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '2200018888',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
            'lokasi_ktm' => 'ktm/ktm-lama.webp',
        ]);
        Storage::disk('local')->put('ktm/ktm-lama.webp', 'ktm lama');

        try {
            app(LayananOrientasi::class)->unggahIdentitas($pengguna, [
                'jenis_kelamin' => 'laki-laki',
                'nomor_identitas' => '2200018888',
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudi->id,
                'tahun_mulai' => 2022,
                'foto' => UploadedFile::fake()->image('foto-baru.jpg', 400, 400),
                'ktm' => UploadedFile::fake()->create('ktm-bukan-gambar.pdf', 10, 'application/pdf'),
            ]);

            $this->fail('Seharusnya proses onboarding gagal karena KTM bukan gambar.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('ktm', $exception->errors());
        }

        $this->assertSame('photos/foto-lama.webp', $pengguna->fresh()->foto);
        Storage::disk('public')->assertExists('photos/foto-lama.webp');
        $this->assertSame(['photos/foto-lama.webp'], Storage::disk('public')->allFiles());
        Storage::disk('local')->assertExists('ktm/ktm-lama.webp');
        $this->assertSame('ktm/ktm-lama.webp', $profil->fresh()->lokasi_ktm);
    }

    public function test_ktm_privat_dapat_diakses_role_custom_dengan_permission_approval(): void
    {
        Storage::fake('local');
        $this->seed();

        $pemilik = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $pemilik->profilPeserta->update(['lokasi_ktm' => 'ktm/uji-permission.webp']);
        Storage::disk('local')->put('ktm/uji-permission.webp', 'ktm');

        $role = Role::create(['name' => 'verifikator-ktm', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.pendaftaran-ujian.approval']);

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole($role);

        $this->actingAs($pengguna)
            ->get('/media-privat/ktm/uji-permission.webp')
            ->assertOk();
    }

    public function test_statistik_profil_hasil_ujian_tidak_menghitung_sesi_tidak_sah(): void
    {
        $pengguna = Pengguna::factory()->create();

        SesiUjian::create([
            'pengguna_id' => $pengguna->id,
            'status' => StatusSesi::SUBMITTED,
            'status_tinjauan' => 'tidak_sah',
            'dimulai_pada' => now(),
            'diserahkan_pada' => now(),
            'skor_total' => 500,
        ]);

        SesiUjian::create([
            'pengguna_id' => $pengguna->id,
            'status' => StatusSesi::SUBMITTED,
            'status_tinjauan' => 'sah',
            'dimulai_pada' => now(),
            'diserahkan_pada' => now(),
            'skor_total' => 400,
        ]);

        $page = $this->actingAs($pengguna)->get('/profil')->assertOk()->inertiaPage();

        $this->assertSame(2, $page['props']['profil']['statistik']['ujian_diikuti']);
        $this->assertSame(1, $page['props']['profil']['statistik']['hasil_ujian']);
    }

    public function test_identitas_terkunci_menolak_perubahan_jenis_kelamin_dan_tahun_mulai(): void
    {
        $this->seed(RoleSeeder::class);

        $fakultas = Fakultas::create([
            'nama' => 'Fakultas Lock',
            'kode' => 'FLK',
            'aktif' => true,
        ]);
        $programStudi = ProgramStudi::create([
            'fakultas_id' => $fakultas->id,
            'nama' => 'Prodi Lock',
            'kode' => 'PLK',
            'aktif' => true,
        ]);

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole('peserta');

        $profil = ProfilPeserta::create([
            'pengguna_id' => $pengguna->id,
            'jenis_peserta' => 'mahasiswa',
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '2200019991',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $programStudi->id,
            'tahun_mulai' => 2022,
            'identitas_terkunci_pada' => now(),
        ]);
        $this->tandaiDokumenLengkap($pengguna, $profil);

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'jenis_kelamin' => 'perempuan',
                'nomor_identitas' => '2200019991',
                'fakultas_id' => $fakultas->id,
                'program_studi_id' => $programStudi->id,
                'tahun_mulai' => 2024,
            ])
            ->assertSessionHasErrors(['jenis_kelamin', 'tahun_mulai']);

        $profil->refresh();
        $this->assertSame('laki-laki', $profil->jenis_kelamin?->value);
        $this->assertSame(2022, $profil->tahun_mulai);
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

        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $profil = $pengguna->profilPeserta;

        $this->actingAs($pengguna)
            ->patch('/profil', [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
                'jenis_kelamin' => 'laki-laki',
                'nomor_identitas' => $profil->nomor_identitas,
                'fakultas_id' => $profil->fakultas_id,
                'program_studi_id' => $prodiLain->id,
                'tahun_mulai' => $profil->tahun_mulai,
            ])
            ->assertSessionHasErrors('program_studi_id');

        $this->assertSame($profil->program_studi_id, $profil->fresh()->program_studi_id);
    }
}
