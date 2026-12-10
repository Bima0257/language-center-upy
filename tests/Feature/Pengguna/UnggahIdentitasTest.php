<?php

namespace Tests\Feature\Pengguna;

use App\Models\Fakultas;
use App\Models\Pengguna;
use App\Models\ProgramStudi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnggahIdentitasTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $pengguna;

    private Fakultas $fakultas;

    private ProgramStudi $programStudi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->pengguna = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();
        $this->fakultas = Fakultas::where('kode', 'FKIP')->firstOrFail();
        $this->programStudi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $this->post('/login', [
            'email' => $this->pengguna->email,
            'password' => 'password',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dataIdentitas(): array
    {
        return [
            'jenis_peserta' => 'mahasiswa',
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
            'tahun_mulai' => 2022,
        ];
    }

    public function test_dosen_wajib_mengisi_fakultas_dan_prodi(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@toefl.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => '2200010002',
        ])->assertSessionHasErrors(['fakultas_id', 'program_studi_id']);
    }

    public function test_dosen_dapat_melengkapi_identitas_dengan_fakultas_dan_prodi(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@toefl.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => '2200010002',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ])->assertRedirect(route('dasbor'));

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => '2200010002',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ]);
    }

    public function test_umum_wajib_mengisi_institusi(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'umum@toefl.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => 'NIK-3400000000000001',
        ])->assertSessionHasErrors('institusi');
    }

    public function test_umum_dapat_melengkapi_identitas_dengan_institusi(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'umum@toefl.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => 'NIK-3400000000000001',
            'institusi' => 'Masyarakat Umum',
        ])->assertRedirect(route('dasbor'));

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'umum',
            'nomor_identitas' => 'NIK-3400000000000001',
            'institusi' => 'Masyarakat Umum',
        ]);
    }

    public function test_dosen_tidak_menyimpan_tahun_dan_institusi(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@toefl.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => '2200010002',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
            'tahun_mulai' => 2015,
            'institusi' => 'Institusi Tidak Relevan',
        ])->assertRedirect(route('dasbor'));

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => '2200010002',
            'tahun_mulai' => null,
            'institusi' => null,
        ]);
    }

    public function test_umum_tidak_menyimpan_data_akademik(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'umum@toefl.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => 'NIK-3400000000000001',
            'institusi' => 'Masyarakat Umum',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
            'tahun_mulai' => 2020,
        ])->assertRedirect(route('dasbor'));

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'umum',
            'nomor_identitas' => 'NIK-3400000000000001',
            'institusi' => 'Masyarakat Umum',
            'fakultas_id' => null,
            'program_studi_id' => null,
            'tahun_mulai' => null,
        ]);
    }

    public function test_fakultas_dan_program_studi_harus_cocok(): void
    {
        $fakultasLain = Fakultas::create([
            'nama' => 'Fakultas Lain '.uniqid(),
            'kode' => 'FL'.substr(uniqid(), -6),
            'aktif' => true,
        ]);
        $programStudiLain = ProgramStudi::create([
            'fakultas_id' => $fakultasLain->id,
            'nama' => 'Prodi Lain '.uniqid(),
            'kode' => 'PL'.substr(uniqid(), -6),
            'aktif' => true,
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $programStudiLain->id,
            'tahun_mulai' => 2022,
        ])->assertSessionHasErrors('program_studi_id');
    }

    public function test_mahasiswa_wajib_mengisi_tahun_angkatan(): void
    {
        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ])->assertSessionHasErrors('tahun_mulai');
    }

    public function test_nim_mahasiswa_harus_berupa_angka(): void
    {
        $this->post('/onboarding/upload-identity', [
            ...$this->dataIdentitas(),
            'nomor_identitas' => 'NIM2200010001',
        ])->assertSessionHasErrors('nomor_identitas');
    }

    public function test_nim_mahasiswa_berupa_angka_dapat_disimpan(): void
    {
        $this->post('/onboarding/upload-identity', [
            ...$this->dataIdentitas(),
            'nomor_identitas' => '2200019998',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('profil_peserta', [
            'pengguna_id' => $this->pengguna->id,
            'nomor_identitas' => '2200019998',
        ]);
    }

    public function test_nidn_dosen_harus_berupa_angka(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@toefl.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => 'NIDN2200010002',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ])->assertSessionHasErrors('nomor_identitas');
    }

    public function test_nidn_dosen_berupa_angka_dapat_disimpan(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@toefl.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'nomor_identitas' => '2200019997',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => '2200019997',
        ]);
    }

    public function test_foto_profil_opsional_dapat_diunggah_saat_onboarding(): void
    {
        Storage::fake('public');

        $this->post('/onboarding/upload-identity', [
            ...$this->dataIdentitas(),
            'foto' => UploadedFile::fake()->image('wajah.jpg', 600, 600),
        ])->assertSessionHasNoErrors();

        $pengguna = $this->pengguna->fresh();

        $this->assertNotNull($pengguna->foto);
        Storage::disk('public')->assertExists($pengguna->foto);
    }

    public function test_foto_profil_harus_berupa_gambar(): void
    {
        Storage::fake('public');

        $this->post('/onboarding/upload-identity', [
            ...$this->dataIdentitas(),
            'foto' => UploadedFile::fake()->create('identitas.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('foto');
    }

    public function test_foto_identitas_menolak_dimensi_lebih_dari_6000(): void
    {
        Storage::fake('public');

        $this->post('/onboarding/upload-identity', [
            ...$this->dataIdentitas(),
            'foto' => UploadedFile::fake()->image('lebar.jpg', 6001, 100),
        ])->assertSessionHasErrors('foto');

        $this->assertNull($this->pengguna->fresh()->foto);
    }

    public function test_foto_profil_lama_tetap_disimpan_jika_tidak_mengunggah_baru(): void
    {
        Storage::fake('public');

        $this->pengguna->update(['foto' => 'photos/foto-lama.webp']);
        Storage::disk('public')->put('photos/foto-lama.webp', 'foto lama');

        $this->post('/onboarding/upload-identity', $this->dataIdentitas())
            ->assertSessionHasNoErrors();

        $this->assertSame('photos/foto-lama.webp', $this->pengguna->fresh()->foto);
    }

    public function test_peserta_belum_verifikasi_tidak_dapat_mengakses_onboarding_identitas(): void
    {
        $this->post('/logout');

        $pengguna = Pengguna::factory()->unverified()->create();
        $pengguna->assignRole('peserta');

        $response = $this->actingAs($pengguna)->get('/onboarding/verify-identity');

        $response->assertRedirect(route('verification.notice'));
    }

    public function test_peserta_belum_verifikasi_tidak_dapat_mengunggah_identitas(): void
    {
        $this->post('/logout');

        $pengguna = Pengguna::factory()->unverified()->create();
        $pengguna->assignRole('peserta');

        $response = $this->actingAs($pengguna)->post('/onboarding/upload-identity', $this->dataIdentitas());

        $response->assertRedirect(route('verification.notice'));
    }

    public function test_admin_tidak_dapat_mengakses_onboarding_identitas(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'admin@toefl.test',
            'password' => 'password',
        ]);

        $this->get('/onboarding/verify-identity')->assertForbidden();
        $this->post('/onboarding/upload-identity', $this->dataIdentitas())->assertForbidden();
    }
}
