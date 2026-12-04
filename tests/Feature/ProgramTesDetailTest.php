<?php

namespace Tests\Feature;

use App\Models\ProgramTes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramTesDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_detail_program_tes_aktif_dapat_dibuka(): void
    {
        $program = ProgramTes::where('nama', 'EPT')->firstOrFail();

        $page = $this->get(route('program-tes.detail', $program->id))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('ProgramTes/Show', $page['component']);
        $this->assertSame('EPT', $page['props']['program']['nama']);
        $this->assertSame('English Proficiency Test', $page['props']['program']['deskripsi']);
        $this->assertSame(2, $page['props']['program']['jumlah_section']);
        $this->assertSame(120, $page['props']['program']['total_durasi_menit']);
        $this->assertSame(
            ['Listening', 'Reading'],
            collect($page['props']['program']['sections'])->pluck('nama')->all(),
        );
        $this->assertTrue($page['props']['canLogin']);
    }

    public function test_detail_program_tes_nonaktif_menghasilkan_404(): void
    {
        $program = ProgramTes::create([
            'kode' => '998',
            'nama' => 'Program Nonaktif Detail',
            'batas_pelanggaran' => 3,
            'deskripsi' => 'Tidak boleh diakses',
            'aktif' => false,
        ]);

        $this->get(route('program-tes.detail', $program->id))->assertNotFound();
    }
}
