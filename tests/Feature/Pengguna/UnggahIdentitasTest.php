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

        $this->pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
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
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
            'tahun_mulai' => 2022,
        ];
    }

    public function test_jenis_kelamin_wajib_dipilih(): void
    {
        $payload = $this->dataIdentitas();
        unset($payload['jenis_kelamin']);

        $this->post('/onboarding/upload-identity', $payload)
            ->assertSessionHasErrors('jenis_kelamin');
    }

    public function test_dosen_wajib_mengisi_fakultas_dan_prodi(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@ept.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '2200010002',
        ])->assertSessionHasErrors(['fakultas_id', 'program_studi_id']);
    }

    public function test_dosen_dapat_melengkapi_identitas_dengan_fakultas_dan_prodi(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@ept.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'jenis_kelamin' => 'perempuan',
            'nomor_identitas' => '2200010002',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ])->assertRedirect(route('dasbor'));

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'dosen',
            'jenis_kelamin' => 'perempuan',
            'nomor_identitas' => '2200010002',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ]);
    }

    public function test_dosen_tidak_menyimpan_tahun(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@ept.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '2200010002',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
            'tahun_mulai' => 2015,
        ])->assertRedirect(route('dasbor'));

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => '2200010002',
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
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '2200010001',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $programStudiLain->id,
            'tahun_mulai' => 2022,
        ])->assertSessionHasErrors('program_studi_id');
    }

    public function test_mahasiswa_wajib_mengisi_tahun_angkatan(): void
    {
        $this->post('/onboarding/upload-identity', [
            'jenis_kelamin' => 'laki-laki',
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
            'email' => 'dosen@ept.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => 'NIDN2200010002',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ])->assertSessionHasErrors('nomor_identitas');
    }

    public function test_nidn_dosen_berupa_angka_dapat_disimpan(): void
    {
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dosen@ept.test',
            'password' => 'password',
        ]);

        $this->post('/onboarding/upload-identity', [
            'jenis_kelamin' => 'perempuan',
            'nomor_identitas' => '2200019997',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('profil_peserta', [
            'jenis_peserta' => 'dosen',
            'nomor_identitas' => '2200019997',
        ]);
    }

    public function test_mahasiswa_baru_wajib_mengunggah_foto_dan_ktm(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penggunaBaru = Pengguna::factory()->create();
        $penggunaBaru->assignRole('peserta');

        $this->post('/logout');
        $this->post('/login', [
            'email' => $penggunaBaru->email,
            'password' => 'password',
        ]);

        $dataMahasiswa = [
            ...$this->dataIdentitas(),
            'nomor_identitas' => '2200019996',
        ];

        $this->post('/onboarding/upload-identity', $dataMahasiswa)
            ->assertSessionHasErrors(['foto', 'ktm']);

        $this->post('/onboarding/upload-identity', [
            ...$dataMahasiswa,
            'foto' => UploadedFile::fake()->image('wajah.jpg', 600, 600),
        ])->assertSessionHasErrors('ktm');

        $this->post('/onboarding/upload-identity', [
            ...$dataMahasiswa,
            'foto' => UploadedFile::fake()->image('wajah.jpg', 600, 600),
            'ktm' => UploadedFile::fake()->image('ktm.jpg', 1200, 800),
        ])->assertRedirect(route('dasbor'));

        $profil = $penggunaBaru->fresh()->profilPeserta;

        $this->assertNotNull($profil?->lokasi_ktm);
        $this->assertTrue(Storage::disk('local')->exists($profil->lokasi_ktm));
    }

    public function test_dosen_baru_wajib_foto_tetapi_tidak_wajib_ktm(): void
    {
        Storage::fake('public');

        $penggunaBaru = Pengguna::factory()->create();
        $penggunaBaru->assignRole('peserta');

        $this->post('/logout');
        $this->post('/login', [
            'email' => $penggunaBaru->email,
            'password' => 'password',
        ]);

        $dataDosen = [
            'jenis_peserta' => 'dosen',
            'jenis_kelamin' => 'laki-laki',
            'nomor_identitas' => '2200019998',
            'fakultas_id' => $this->fakultas->id,
            'program_studi_id' => $this->programStudi->id,
        ];

        $this->post('/onboarding/upload-identity', $dataDosen)
            ->assertSessionHasErrors('foto');

        $this->post('/onboarding/upload-identity', [
            ...$dataDosen,
            'foto' => UploadedFile::fake()->image('wajah.jpg', 600, 600),
        ])->assertRedirect(route('dasbor'));

        $this->assertNull($penggunaBaru->fresh()->profilPeserta?->lokasi_ktm);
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
        $fotoLama = $this->pengguna->foto;

        $this->post('/onboarding/upload-identity', [
            ...$this->dataIdentitas(),
            'foto' => UploadedFile::fake()->image('lebar.jpg', 6001, 100),
        ])->assertSessionHasErrors('foto');

        $this->assertSame($fotoLama, $this->pengguna->fresh()->foto);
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
            'email' => 'admin@ept.test',
            'password' => 'password',
        ]);

        $this->get('/onboarding/verify-identity')->assertForbidden();
        $this->post('/onboarding/upload-identity', $this->dataIdentitas())->assertForbidden();
    }
}
