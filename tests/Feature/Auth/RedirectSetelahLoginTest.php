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

    public function test_peserta_selalu_diarahkan_ke_dasbor_meskipun_tujuan_halaman_admin(): void
    {
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->get('/admin/data-induk/fakultas')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $peserta->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($peserta);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('url.intended');
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('status');
        $this->get(route('dasbor'))->assertOk();
    }

    public function test_peserta_selalu_diarahkan_ke_dasbor_meskipun_tujuan_halaman_peserta(): void
    {
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->get('/ujian/tersedia')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $peserta->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($peserta);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('url.intended');
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('status');
    }

    public function test_admin_selalu_diarahkan_ke_dasbor_meskipun_tujuan_halaman_admin(): void
    {
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

        $this->get('/admin/data-induk/fakultas')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('url.intended');
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('status');
        $this->get(route('dasbor'))->assertOk();
    }

    public function test_admin_tetap_diarahkan_ke_dasbor_saat_session_url_intended_ada(): void
    {
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

        $response = $this->withSession([
            'url.intended' => '/admin/data-induk/fakultas',
        ])->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('url.intended');
    }

    public function test_admin_tidak_diarahkan_ke_halaman_superadmin(): void
    {
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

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

    public function test_superadmin_selalu_diarahkan_ke_dasbor_meskipun_tujuan_halaman_superadmin(): void
    {
        $superadmin = Pengguna::where('email', 'superadmin@ept.test')->firstOrFail();

        $this->get('/admin/identity/users')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $superadmin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($superadmin);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('url.intended');
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('status');
        $this->get(route('dasbor'))->assertOk();
    }

    public function test_logout_lalu_login_kembali_selalu_diarahkan_ke_dasbor(): void
    {
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/data-induk/fakultas')
            ->assertOk();

        $this->post('/logout')->assertRedirect('/');

        $this->get('/admin/data-induk/fakultas')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('url.intended');
    }

    public function test_intended_url_verifikasi_dari_host_luar_tidak_dipakai(): void
    {
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

        $response = $this->withSession([
            'url.intended' => 'https://evil.example/verify-email/foo/bar?signature=palsu',
        ])->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('dasbor', absolute: false));
        $response->assertSessionMissing('url.intended');
    }
}
