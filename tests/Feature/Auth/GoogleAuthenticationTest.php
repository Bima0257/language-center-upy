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
            ->assertSessionHas('error', 'Login dengan Google gagal. Silakan coba lagi.');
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
        $this->assertTrue($pengguna->hasVerifiedEmail());
    }

    public function test_google_callback_menemukan_akun_dengan_subject_google(): void
    {
        $pengguna = Pengguna::factory()->create([
            'email' => 'email-lama@example.com',
            'google_id' => 'google-subject-terhubung',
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
}
