<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use App\Notifications\AturUlangSandi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class AturUlangSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $pengguna = Pengguna::factory()->create();

        $this->post('/forgot-password', ['email' => $pengguna->email]);

        Notification::assertSentTo($pengguna, AturUlangSandi::class);
    }

    public function test_reset_password_link_does_not_reveal_unknown_email(): void
    {
        Notification::fake();

        $response = $this->post('/forgot-password', [
            'email' => 'unknown@example.com',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'));
        Notification::assertNothingSent();
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $pengguna = Pengguna::factory()->create();

        $this->post('/forgot-password', ['email' => $pengguna->email]);

        Notification::assertSentTo($pengguna, AturUlangSandi::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $pengguna = Pengguna::factory()->create();

        $this->post('/forgot-password', ['email' => $pengguna->email]);

        Notification::assertSentTo($pengguna, AturUlangSandi::class, function ($notification) use ($pengguna) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $pengguna->email,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertSessionHas('reset_password_completed', true)
                ->assertRedirect(route('login'));

            return true;
        });

        $this->assertTrue(Hash::check('Password123!', $pengguna->fresh()->password));
    }

    public function test_login_page_exposes_reset_password_completed_flag(): void
    {
        $this->withSession(['reset_password_completed' => true])
            ->get('/login')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login/index')
                ->where('resetPasswordCompleted', true));
    }

    public function test_login_page_exposes_status_from_session(): void
    {
        $this->withSession(['status' => 'Password berhasil direset.'])
            ->get('/login')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login/index')
                ->where('status', 'Password berhasil direset.'));
    }

    public function test_password_reset_rejects_weak_password(): void
    {
        $pengguna = Pengguna::factory()->create();
        $token = Password::createToken($pengguna);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $pengguna->email,
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertFalse(Hash::check('weakpass', $pengguna->fresh()->password));
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->post('/reset-password', [
            'token' => 'token-invalid',
            'email' => $pengguna->email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors([
            'email' => __('passwords.token'),
        ]);
    }

    public function test_password_reset_rotates_session_version(): void
    {
        $pengguna = Pengguna::factory()->create();
        $token = Password::createToken($pengguna);
        $versiSebelum = (int) $pengguna->session_version;

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $pengguna->email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'));

        $this->assertGreaterThan($versiSebelum, (int) $pengguna->fresh()->session_version);
    }

    public function test_reset_password_email_uses_branding_and_logo(): void
    {
        $pengguna = Pengguna::factory()->create();

        $pengguna->notify(new AturUlangSandi('token-contoh'));

        $transport = Mail::mailer('array')->getSymfonyTransport();

        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $sentMessage = $transport->messages()->last();
        $this->assertNotNull($sentMessage);

        $email = $sentMessage->getOriginalMessage();

        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('Reset Password - '.config('app.name'), $email->getSubject());
        $this->assertStringContainsString(config('app.name'), $email->getHtmlBody());
        $this->assertStringContainsString('cid:', $email->getHtmlBody());
        $this->assertStringContainsString('target="_self"', $email->getHtmlBody());
        $this->assertStringNotContainsString('target="_blank"', $email->getHtmlBody());
        $this->assertNotEmpty($email->getAttachments());
    }

    public function test_password_reset_mengisi_password_set_at_akun_google(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Reset Password',
            'email' => 'google-reset@example.com',
            'password' => 'password-acak-awal',
            'google_id' => 'google-id-reset',
            'email_verified_at' => now(),
            'aktif' => true,
            'status' => true,
        ]);
        $this->assertNull($pengguna->fresh()->password_set_at);
        $token = Password::createToken($pengguna);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $pengguna->email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'));

        $this->assertNotNull($pengguna->fresh()->password_set_at);
        $this->assertFalse($pengguna->fresh()->perluMembuatPassword());
    }
}
