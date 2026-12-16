<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class VerifikasiEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $response = $this->actingAs($pengguna)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_verification_status_is_false_for_unverified_user(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $response = $this->actingAs($pengguna)->getJson(route('verification.status', absolute: false));

        $response->assertOk()->assertJson(['verified' => false]);
    }

    public function test_verification_status_is_true_for_verified_user(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->actingAs($pengguna)->getJson(route('verification.status', absolute: false));

        $response->assertOk()->assertJson(['verified' => true]);
    }

    public function test_email_can_be_verified(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire')),
            ['id' => $pengguna->id, 'hash' => sha1($pengguna->email)],
            false,
        );

        $response = $this->actingAs($pengguna)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($pengguna->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dasbor', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire')),
            ['id' => $pengguna->id, 'hash' => sha1('wrong-email')],
            false,
        );

        $response = $this->actingAs($pengguna)->get($verificationUrl);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas(
            'error',
            'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Silakan kirim ulang email verifikasi.',
        );
        $this->assertFalse($pengguna->fresh()->hasVerifiedEmail());
    }

    public function test_email_can_be_verified_when_host_changes(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire')),
            ['id' => $pengguna->id, 'hash' => sha1($pengguna->email)],
            false,
        );

        $response = $this->actingAs($pengguna)->get('http://127.0.0.1'.$verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($pengguna->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dasbor', absolute: false).'?verified=1');
    }

    public function test_expired_email_verification_link_redirects_to_verification_notice(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->subMinute(),
            ['id' => $pengguna->id, 'hash' => sha1($pengguna->email)],
            false,
        );

        $response = $this->actingAs($pengguna)->get($verificationUrl);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas(
            'error',
            'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Silakan kirim ulang email verifikasi.',
        );
        $this->assertFalse($pengguna->fresh()->hasVerifiedEmail());
    }

    public function test_invalid_email_verification_signature_redirects_to_verification_notice(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire')),
            ['id' => $pengguna->id, 'hash' => sha1($pengguna->email)],
            false,
        );
        $invalidUrl = (string) preg_replace('/signature=[^&]+/', 'signature=invalid', $verificationUrl);

        $response = $this->actingAs($pengguna)->get($invalidUrl);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas(
            'error',
            'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Silakan kirim ulang email verifikasi.',
        );
        $this->assertFalse($pengguna->fresh()->hasVerifiedEmail());
    }

    public function test_verification_notification_uses_app_branding_and_logo(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $pengguna->sendEmailVerificationNotification();

        $transport = Mail::mailer('array')->getSymfonyTransport();

        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $sentMessage = $transport->messages()->last();
        $this->assertNotNull($sentMessage);

        $email = $sentMessage->getOriginalMessage();

        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('Verifikasi Email - '.config('app.name'), $email->getSubject());
        $this->assertStringContainsString(config('app.name'), $email->getHtmlBody());
        $this->assertStringContainsString('cid:', $email->getHtmlBody());
        $this->assertStringContainsString('target="_self"', $email->getHtmlBody());
        $this->assertStringNotContainsString('target="_blank"', $email->getHtmlBody());
        $this->assertNotEmpty($email->getAttachments());
    }

    public function test_tautan_verifikasi_yang_dibuka_saat_belum_login_dilanjutkan_setelah_login(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire')),
            ['id' => $pengguna->id, 'hash' => sha1($pengguna->email)],
            false,
        );

        $this->get($verificationUrl)->assertRedirect(route('login'));

        $response = $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($pengguna);
        $response->assertRedirectContains('/verify-email/'.$pengguna->id.'/');
        $this->assertStringContainsString('signature=', (string) $response->headers->get('Location'));

        $this->get($verificationUrl)
            ->assertRedirect(route('dasbor', absolute: false).'?verified=1');

        $this->assertTrue($pengguna->fresh()->hasVerifiedEmail());
    }

    public function test_kirim_ulang_email_verifikasi_mengembalikan_error_saat_gagal(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $this->mock(Dispatcher::class, function ($mock): void {
            $mock->shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP gagal.'));
        });

        $this->actingAs($pengguna)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas(
                'error',
                'Gagal mengirim email verifikasi. Silakan coba lagi beberapa saat lagi.',
            );
    }
}
