<?php

namespace Tests\Feature\DataInduk;

use App\Enums\JenisPeserta;
use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use Database\Seeders\DataIndukSeeder;
use Database\Seeders\PesertaAngkatanTestingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PesertaAngkatanTestingSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_seeder_membuat_30_peserta_pbi_angkatan_2024(): void
    {
        $this->seed(PesertaAngkatanTestingSeeder::class);

        $pbi = ProgramStudi::query()
            ->where('kode', 'PBI')
            ->with('fakultas')
            ->firstOrFail();

        $this->assertSame('FKIP', $pbi->fakultas->kode);
        $this->assertSame(30, Pengguna::role('peserta')->count());
        $this->assertSame(30, ProfilPeserta::count());
        $this->assertSame(30, Pengguna::whereHas(
            'programStudis',
            fn ($query) => $query->where('program_studi_id', $pbi->id),
        )->count());
        $this->assertSame(30, ProfilPeserta::query()
            ->where('program_studi_id', $pbi->id)
            ->where('tahun_mulai', 2024)
            ->count());

        $pesertaPertama = Pengguna::where('email', 'ayulestari07@gmail.com')->firstOrFail();

        $this->assertSame('Ayu Lestari', $pesertaPertama->name);
        $this->assertTrue(Hash::check('password', $pesertaPertama->password));
        $this->assertNotNull($pesertaPertama->email_verified_at);
        $this->assertSame('2400010001', $pesertaPertama->profilPeserta?->nomor_identitas);
        $this->assertSame($pbi->id, $pesertaPertama->profilPeserta?->program_studi_id);

        $pesertaTerakhir = Pengguna::where('email', 'ekoprasetyo30@gmail.com')->firstOrFail();

        $this->assertSame('2400010030', $pesertaTerakhir->profilPeserta?->nomor_identitas);

        $emails = Pengguna::where('email', 'like', '%@gmail.com')->pluck('email');

        $this->assertCount(30, $emails);
        $this->assertCount(30, $emails->unique());

        foreach ($emails as $email) {
            $this->assertStringNotContainsString('.', explode('@', $email)[0]);
        }

        $this->assertSame(0, ProfilPeserta::query()
            ->whereNull('nomor_identitas')
            ->orWhereNull('fakultas_id')
            ->orWhereNull('program_studi_id')
            ->orWhereNull('tahun_mulai')
            ->orWhereNull('lokasi_ktm')
            ->count());

        Storage::disk('public')->assertExists('photos/peserta-pbi-2024.png');
        Storage::disk('local')->assertExists('ktm/peserta-pbi-2024.png');
    }

    public function test_seeder_memperbarui_peserta_lama_berdasarkan_nim_tanpa_duplikat(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(DataIndukSeeder::class);

        $pbi = ProgramStudi::where('kode', 'PBI')->firstOrFail();

        $pesertaLama = Pengguna::create([
            'name' => 'Ayu Lestari',
            'email' => 'ayu.lestari@gmail.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'aktif' => true,
        ]);
        $pesertaLama->assignRole('peserta');

        ProfilPeserta::create([
            'pengguna_id' => $pesertaLama->id,
            'jenis_peserta' => JenisPeserta::MAHASISWA->value,
            'nomor_identitas' => '2400010001',
            'lokasi_ktm' => 'ktm/lama.png',
            'fakultas_id' => $pbi->fakultas_id,
            'program_studi_id' => $pbi->id,
            'tahun_mulai' => 2024,
        ]);

        $this->seed(PesertaAngkatanTestingSeeder::class);

        $this->assertSame(30, Pengguna::role('peserta')->count());
        $this->assertSame(30, ProfilPeserta::count());
        $this->assertDatabaseHas('users', [
            'id' => $pesertaLama->id,
            'email' => 'ayulestari07@gmail.com',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'ayu.lestari@gmail.com']);
    }

    public function test_seeder_dapat_dijalankan_ulang_tanpa_membuat_duplikat(): void
    {
        $this->seed(PesertaAngkatanTestingSeeder::class);
        $this->seed(PesertaAngkatanTestingSeeder::class);

        $this->assertSame(30, Pengguna::role('peserta')->count());
        $this->assertSame(30, ProfilPeserta::count());
        $this->assertSame(30, Pengguna::where('email', 'like', '%@gmail.com')->count());
    }
}
