<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutentikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_tamu_tetap_bisa_membuka_landing(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_pengguna_terautentikasi_diarahkan_ke_dasbor_dari_landing(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)
            ->get('/')
            ->assertRedirect(route('dasbor', absolute: false));
    }

    public function test_pengguna_terautentikasi_diarahkan_ke_dasbor_dari_halaman_login(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)
            ->get('/login')
            ->assertRedirect(route('dasbor', absolute: false));
    }

    public function test_pengguna_terautentikasi_diarahkan_ke_dasbor_dari_halaman_register(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)
            ->get('/register')
            ->assertRedirect(route('dasbor', absolute: false));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dasbor', absolute: false));
    }

    public function test_users_can_authenticate_with_email_in_different_case(): void
    {
        $pengguna = Pengguna::factory()->create([
            'email' => 'case-sensitive@example.com',
        ]);

        $response = $this->post('/login', [
            'email' => ' CASE-SENSITIVE@EXAMPLE.COM ',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($pengguna);
        $response->assertRedirect(route('dasbor', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['auth' => __('auth.failed')]);
    }

    public function test_invalid_email_format_remains_an_email_field_error(): void
    {
        $response = $this->post('/login', [
            'email' => 'bukan-email',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $response->assertSessionMissing('auth');
    }

    public function test_users_can_logout(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->actingAs($pengguna)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_dasbor_tidak_dapat_diakses_setelah_logout(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)->post('/logout');

        $this->get('/dasbor')->assertRedirect('/login');
    }

    public function test_halaman_terautentikasi_tidak_disimpan_di_cache_browser(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->actingAs($pengguna)->get('/dasbor');

        $response->assertOk();
        $this->assertStringContainsString(
            'no-store',
            (string) $response->headers->get('Cache-Control'),
        );
    }

    public function test_users_can_authenticate_with_remember_me(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dasbor', absolute: false));

        $this->assertNotNull($pengguna->fresh()->remember_token);
        $response->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_users_can_authenticate_without_remember_me(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
            'remember' => false,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dasbor', absolute: false));

        $this->assertNull($pengguna->fresh()->remember_token);
        $response->assertCookieMissing(auth()->guard()->getRecallerName());
    }

    public function test_recaller_cookie_restores_session(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $recallerName = auth()->guard()->getRecallerName();
        $recallerValue = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === $recallerName)
            ->getValue();

        $this->app['session']->flush();

        $this->call('GET', '/dasbor', [], [$recallerName => $recallerValue]);

        $this->assertAuthenticated();
    }

    public function test_login_baru_membatalkan_recaller_cookie_lama(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
            'remember' => true,
        ]);

        $recallerName = auth()->guard()->getRecallerName();
        $recallerValue = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === $recallerName)
            ->getValue();

        $this->app['session']->flush();
        $this->actingAsGuest();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->app['session']->flush();
        $this->actingAsGuest();

        $this->call('GET', '/profil', [], [$recallerName => $recallerValue])
            ->assertRedirect(route('login', absolute: false));
    }

    public function test_login_dibatasi_setelah_lima_percobaan_gagal_dengan_sisa_cooldown(): void
    {
        $pengguna = Pengguna::factory()->create();

        foreach (range(1, 5) as $ignored) {
            $this->post('/login', [
                'email' => $pengguna->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('auth');
        }

        $response = $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors(['auth', 'auth_cooldown']);
        $this->assertGuest();
    }

    public function test_login_route_dibatasi_setelah_sepuluh_percobaan(): void
    {
        foreach (range(1, 10) as $ignored) {
            $this->post('/login', [
                'email' => 'tidak-ada@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'tidak-ada@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
