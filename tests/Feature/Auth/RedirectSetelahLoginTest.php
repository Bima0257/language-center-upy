<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedirectSetelahLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_peserta_diarahkan_ke_dasbor_saat_halaman_tujuan_admin(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        $this->get('/admin/data-induk/fakultas')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $peserta->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($peserta);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('status');
        $this->get(route('dasbor'))->assertOk();
    }

    public function test_peserta_selalu_diarahkan_ke_dasbor_meskipun_tujuan_halaman_peserta(): void
    {
        $peserta = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        $this->get('/ujian/riwayat')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $peserta->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($peserta);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('status');
    }

    public function test_admin_diarahkan_ke_halaman_admin_yang_diizinkan(): void
    {
        $admin = Pengguna::where('email', 'admin@toefl.test')->firstOrFail();

        $this->get('/admin/data-induk/fakultas')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect('/admin/data-induk/fakultas');
        $this->get('/admin/data-induk/fakultas')->assertOk();
    }

    public function test_admin_tidak_diarahkan_ke_halaman_superadmin(): void
    {
        $admin = Pengguna::where('email', 'admin@toefl.test')->firstOrFail();

        $this->get('/admin/identity/users')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('status');
    }

    public function test_superadmin_diarahkan_ke_halaman_superadmin(): void
    {
        $superadmin = Pengguna::where('email', 'superadmin@toefl.test')->firstOrFail();

        $this->get('/admin/identity/users')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $superadmin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($superadmin);
        $response->assertRedirect('/admin/identity/users');
        $this->get('/admin/identity/users')->assertOk();
    }
}
