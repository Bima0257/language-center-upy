<?php

namespace Tests\Feature\Admin;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagaiAdmin(): Pengguna
    {
        $pengguna = Pengguna::where('email', 'admin@toefl.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    private function masukSebagaiSuperadmin(): Pengguna
    {
        $pengguna = Pengguna::where('email', 'superadmin@toefl.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    public function test_admin_dapat_melihat_setting_sertifikat(): void
    {
        $this->masukSebagaiAdmin();

        $page = $this->get(route('admin.pengaturan.daftar'))
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/Pengaturan/index', $page['component']);
        $this->assertSame(['certificate'], $page['props']['groups']);
        $this->assertArrayHasKey('certificate', $page['props']['settings']);
        $this->assertArrayNotHasKey('general', $page['props']['settings']);
        $this->assertArrayNotHasKey('exam', $page['props']['settings']);

        $certificateSettings = collect($page['props']['settings']['certificate'])->keyBy('key');

        $this->assertSame('365', $certificateSettings['certificate_validity_days']['value']);
        $this->assertArrayHasKey('certificate_number_format', $certificateSettings);
    }

    public function test_superadmin_dapat_mengubah_setting_sertifikat(): void
    {
        $this->masukSebagaiSuperadmin();

        $this->patch(route('admin.pengaturan.perbarui'), [
            'nilai' => [
                ['kunci' => 'certificate_validity_days', 'nilai' => '730'],
                ['kunci' => 'certificate_number_format', 'nilai' => '{nomor}/{program}/{tahun}'],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pengaturan', [
            'kunci' => 'certificate_validity_days',
            'nilai' => '730',
        ]);
        $this->assertDatabaseHas('pengaturan', [
            'kunci' => 'certificate_number_format',
            'nilai' => '{nomor}/{program}/{tahun}',
        ]);
    }

    public function test_key_pengaturan_tidak_dikenal_ditolak(): void
    {
        $this->masukSebagaiSuperadmin();

        $this->patch(route('admin.pengaturan.perbarui'), [
            'nilai' => [
                ['kunci' => 'key_tidak_dikenal', 'nilai' => 'nilai'],
            ],
        ])->assertSessionHasErrors('nilai');

        $this->assertDatabaseMissing('pengaturan', ['kunci' => 'key_tidak_dikenal']);
    }

    public function test_format_nomor_sertifikat_wajib_memiliki_placeholder_nomor_dan_tahun(): void
    {
        $this->masukSebagaiSuperadmin();

        $this->patch(route('admin.pengaturan.perbarui'), [
            'nilai' => [
                ['kunci' => 'certificate_number_format', 'nilai' => '{program}/{tahun}'],
            ],
        ])->assertSessionHasErrors('nilai');
    }
}
