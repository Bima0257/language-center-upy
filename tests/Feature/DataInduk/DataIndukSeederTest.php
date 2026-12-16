<?php

namespace Tests\Feature\DataInduk;

use App\Enums\JenisSection;
use App\Models\Fakultas;
use App\Models\ProgramStudi;
use App\Models\Section;
use Database\Seeders\DataIndukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataIndukSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, array<int, string>>
     */
    private const PROGRAM_STUDI_PER_FAKULTAS = [
        'FKIP' => [
            'BK',
            'PBSI',
            'PBI',
            'PGPAUD',
            'PGSD',
            'PMAT',
            'PLB',
            'PPKN',
            'PVTO',
            'PSEJ',
            'MPD',
            'MPIPS',
            'PPG',
        ],
        'FST' => [
            'ARS',
            'FAR',
            'GIZ',
            'IKOR',
            'TI',
            'TBMD',
            'TIND',
            'VOKELMED',
            'SI',
        ],
        'FBH' => [
            'AKT',
            'MAN',
            'BISDIG',
            'HKMB',
            'MM',
        ],
        'FP' => [
            'AGRO',
            'THP',
        ],
    ];

    public function test_seeder_mengisi_fakultas_dan_program_studi_upy_terbaru(): void
    {
        $this->seed(DataIndukSeeder::class);

        $this->assertSame(4, Fakultas::count());
        $this->assertSame(29, ProgramStudi::count());

        foreach (self::PROGRAM_STUDI_PER_FAKULTAS as $kodeFakultas => $kodeProgramStudi) {
            $fakultas = Fakultas::where('kode', $kodeFakultas)->firstOrFail();

            $this->assertEqualsCanonicalizing(
                $kodeProgramStudi,
                $fakultas->programStudi()->pluck('kode')->all(),
            );
        }

        $this->assertDatabaseMissing('fakultas', ['kode' => 'FT']);
        $this->assertDatabaseHas('fakultas', [
            'kode' => 'FST',
            'nama' => 'Fakultas Sains dan Teknologi',
        ]);
        $this->assertDatabaseHas('program_studi', [
            'kode' => 'TI',
            'nama' => 'Informatika',
        ]);
    }

    public function test_seeder_mengganti_fakultas_teknik_lama_menjadi_fst(): void
    {
        $fakultasTeknik = Fakultas::create([
            'kode' => 'FT',
            'nama' => 'Fakultas Teknik',
            'aktif' => true,
        ]);
        $teknikInformatika = ProgramStudi::create([
            'fakultas_id' => $fakultasTeknik->id,
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
            'aktif' => true,
        ]);

        $this->seed(DataIndukSeeder::class);

        $fakultasSainsTeknologi = Fakultas::where('kode', 'FST')->firstOrFail();

        $this->assertSame($fakultasTeknik->id, $fakultasSainsTeknologi->id);
        $this->assertSame('Fakultas Sains dan Teknologi', $fakultasSainsTeknologi->nama);
        $this->assertSame($fakultasSainsTeknologi->id, $teknikInformatika->fresh()->fakultas_id);
        $this->assertSame('Informatika', $teknikInformatika->fresh()->nama);
        $this->assertDatabaseMissing('fakultas', ['kode' => 'FT']);
    }

    public function test_seeder_dapat_dijalankan_ulang_tanpa_membuat_duplikat(): void
    {
        $this->seed(DataIndukSeeder::class);
        $this->seed(DataIndukSeeder::class);

        $this->assertSame(4, Fakultas::count());
        $this->assertSame(29, ProgramStudi::count());
    }

    public function test_seeder_mengisi_system_key_section_dan_tetap_jalan_setelah_nama_diubah(): void
    {
        $this->seed(DataIndukSeeder::class);

        $listening = Section::where('system_key', JenisSection::LISTENING->value)->firstOrFail();
        $reading = Section::where('system_key', JenisSection::READING->value)->firstOrFail();

        $this->assertSame('Listening', $listening->nama);
        $this->assertSame('Reading', $reading->nama);

        $listening->update(['nama' => 'Menyimak']);
        $reading->update(['nama' => 'Membaca']);

        $this->seed(DataIndukSeeder::class);

        $this->assertSame(2, Section::count());
        $this->assertSame('Menyimak', $listening->fresh()->nama);
        $this->assertSame('Membaca', $reading->fresh()->nama);
    }
}
