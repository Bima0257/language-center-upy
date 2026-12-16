<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $this->seed(RoleSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $this->assertAuthenticated();
        $this->assertTrue(Pengguna::where('email', 'test@example.com')->firstOrFail()->hasRole('peserta'));
        $response->assertRedirect(route('verification.notice', absolute: false));
        $response->assertCookie('_logged');
    }

    public function test_new_users_cannot_access_onboarding_before_verifying_email(): void
    {
        $this->seed(RoleSeeder::class);

        $this->post('/register', [
            'name' => 'Unverified User',
            'email' => 'unverified@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('verification.notice', absolute: false));

        $this->get('/onboarding/verify-identity')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_registration_rejects_weak_password(): void
    {
        $this->seed(RoleSeeder::class);

        $this->post('/register', [
            'name' => 'Weak Password',
            'email' => 'weak-password@example.com',
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', [
            'email' => 'weak-password@example.com',
        ]);
    }

    public function test_registrasi_tetap_berhasil_saat_email_verifikasi_gagal_dikirim(): void
    {
        $this->seed(RoleSeeder::class);

        $this->app['events']->listen(Registered::class, function (): void {
            throw new \RuntimeException('SMTP gagal.');
        });

        $response = $this->post('/register', [
            'name' => 'Registrasi Tetap Jalan',
            'email' => 'tetap-jalan@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'tetap-jalan@example.com']);
        $response
            ->assertRedirect(route('verification.notice', absolute: false))
            ->assertSessionHas(
                'error',
                'Akun berhasil dibuat, tetapi email verifikasi gagal dikirim. Silakan gunakan tombol kirim ulang email verifikasi.',
            );
    }
}
