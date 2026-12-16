<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_google_callback_menolak_email_yang_belum_terverifikasi(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn(GoogleUser::fake([
                'email' => 'belum-terverifikasi@example.com',
                'email_verified' => false,
            ]));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->withSession([
            'google_auth_action' => 'login',
        ])->get(route('google.callback', ['code' => 'oauth-code']));

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Email Google belum terverifikasi.');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'belum-terverifikasi@example.com',
        ]);
    }

    public function test_google_callback_membuat_akun_dengan_identitas_google_unik(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn(GoogleUser::fake([
                'id' => 'google-subject-baru',
                'email' => 'google-baru@example.com',
                'email_verified' => true,
            ]));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->withSession([
            'google_auth_action' => 'login',
        ])->get(route('google.callback', ['code' => 'oauth-code']));

        $pengguna = Pengguna::where('email', 'google-baru@example.com')->firstOrFail();

        $response->assertRedirect(route('google.set-password'));
        $this->assertAuthenticatedAs($pengguna);
        $this->assertSame('google-subject-baru', $pengguna->google_id);
        $this->assertNotEmpty($pengguna->fresh()->password);
        $this->assertNull($pengguna->fresh()->password_set_at);
        $this->assertTrue($pengguna->hasVerifiedEmail());
    }

    public function test_google_callback_menemukan_akun_dengan_subject_google(): void
    {
        $pengguna = Pengguna::factory()->create([
            'email' => 'email-lama@example.com',
            'google_id' => 'google-subject-terhubung',
            'password_set_at' => now(),
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn(GoogleUser::fake([
                'id' => 'google-subject-terhubung',
                'email' => 'email-baru@example.com',
                'email_verified' => true,
            ]));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->withSession([
            'google_auth_action' => 'login',
        ])->get(route('google.callback', ['code' => 'oauth-code']));

        $response->assertRedirect(route('dasbor'));
        $this->assertAuthenticatedAs($pengguna);
        $this->assertDatabaseMissing('users', [
            'email' => 'email-baru@example.com',
        ]);
    }

    public function test_akun_google_lama_tanpa_password_diarahkan_ke_set_password(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Lama',
            'email' => 'google-lama@example.com',
            'password' => 'password-acak-awal',
            'google_id' => 'google-subject-lama',
            'email_verified_at' => now(),
            'aktif' => true,
            'status' => true,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn(GoogleUser::fake([
                'id' => 'google-subject-lama',
                'email' => 'google-lama@example.com',
                'email_verified' => true,
            ]));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->withSession(['google_auth_action' => 'login'])
            ->get(route('google.callback', ['code' => 'oauth-code']))
            ->assertRedirect(route('google.set-password'));

        $this->assertAuthenticatedAs($pengguna);
        $this->assertNull($pengguna->fresh()->password_set_at);
    }

    public function test_daftar_google_dengan_akun_google_tanpa_password_tidak_diarahkan_ke_login(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Daftar Lama',
            'email' => 'google-daftar-lama@example.com',
            'password' => 'password-acak-awal',
            'google_id' => 'google-subject-daftar-lama',
            'email_verified_at' => now(),
            'aktif' => true,
            'status' => true,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn(GoogleUser::fake([
                'id' => 'google-subject-daftar-lama',
                'email' => 'google-daftar-lama@example.com',
                'email_verified' => true,
            ]));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->withSession(['google_auth_action' => 'register'])
            ->get(route('google.callback', ['code' => 'oauth-code']))
            ->assertRedirect(route('google.set-password'));

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_google_callback_menautkan_akun_manual_dengan_email_sama(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create([
            'email' => 'manual-google@example.com',
            'google_id' => null,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn(GoogleUser::fake([
                'id' => 'google-subject-manual',
                'email' => 'manual-google@example.com',
                'email_verified' => true,
            ]));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->withSession(['google_auth_action' => 'login'])
            ->get(route('google.callback', ['code' => 'oauth-code']))
            ->assertRedirect(route('dasbor'));

        $this->assertAuthenticatedAs($pengguna);
        $this->assertSame('google-subject-manual', $pengguna->fresh()->google_id);
        $this->assertNotNull($pengguna->fresh()->email_verified_at);
        $this->assertSame(1, Pengguna::where('email', 'manual-google@example.com')->count());
    }

    public function test_google_callback_menolak_akun_nonaktif(): void
    {
        $pengguna = Pengguna::factory()->create([
            'email' => 'nonaktif-google@example.com',
            'google_id' => 'google-subject-nonaktif',
            'aktif' => false,
            'status' => false,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn(GoogleUser::fake([
                'id' => 'google-subject-nonaktif',
                'email' => 'nonaktif-google@example.com',
                'email_verified' => true,
            ]));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->withSession(['google_auth_action' => 'login'])
            ->get(route('google.callback', ['code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.');

        $this->assertGuest();
    }

    public function test_google_callback_menolak_konflik_google_id_dan_email(): void
    {
        Pengguna::factory()->create([
            'email' => 'pemilik-google-lama@example.com',
            'google_id' => 'google-subject-konflik',
        ]);
        Pengguna::factory()->create([
            'email' => 'pemilik-email-baru@example.com',
            'google_id' => null,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn(GoogleUser::fake([
                'id' => 'google-subject-konflik',
                'email' => 'pemilik-email-baru@example.com',
                'email_verified' => true,
            ]));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->withSession(['google_auth_action' => 'login'])
            ->get(route('google.callback', ['code' => 'oauth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Identitas Google terhubung ke akun yang berbeda.');

        $this->assertGuest();
    }

    public function test_google_callback_mengembalikan_pesan_saat_dibatalkan(): void
    {
        $this->withSession(['google_auth_action' => 'login'])
            ->get(route('google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Login dengan Google dibatalkan.');

        $this->assertGuest();
    }

    public function test_google_redirect_memberi_pesan_saat_konfigurasi_belum_lengkap(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.redirect' => null,
        ]);

        $this->get(route('google.redirect', ['action' => 'login']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Login dengan Google belum tersedia.');
    }
}
