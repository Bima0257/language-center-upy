<?php

namespace Tests\Feature\Auth;

use App\Models\KodeVerifikasiEmail;
use App\Models\Pengguna;
use App\Notifications\VerifikasiEmail;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class VerifikasiEmailTest extends TestCase
{
    use RefreshDatabase;

    private function buatPenggunaBelumTerverifikasi(string $email = 'otp@example.com', bool $peserta = false): Pengguna
    {
        $pengguna = Pengguna::factory()->unverified()->create(['email' => $email]);

        if ($peserta) {
            $this->seed(RoleSeeder::class);
            $pengguna->assignRole('peserta');
        }

        return $pengguna;
    }

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $pengguna = $this->buatPenggunaBelumTerverifikasi();

        $response = $this->actingAs($pengguna)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_registrasi_mengirim_kode_otp_verifikasi(): void
    {
        $this->seed(RoleSeeder::class);
        Notification::fake();

        $this->post('/register', [
            'name' => 'Registrasi OTP',
            'email' => 'registrasi-otp@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('verification.notice', absolute: false));

        $pengguna = Pengguna::where('email', 'registrasi-otp@example.com')->firstOrFail();
        $record = KodeVerifikasiEmail::where('pengguna_id', $pengguna->id)->firstOrFail();

        $this->assertNull($pengguna->email_verified_at);
        $this->assertSame(0, $record->percobaan);
        $this->assertTrue($record->kedaluwarsa_pada->between(now()->addSeconds(58), now()->addSeconds(62)));

        Notification::assertSentTo($pengguna, VerifikasiEmail::class, function (VerifikasiEmail $notification) use ($record): bool {
            $this->assertMatchesRegularExpression('/^\d{6}$/', $notification->kode);
            $this->assertTrue(Hash::check($notification->kode, $record->kode_hash));

            return true;
        });
    }

    public function test_verifikasi_kode_otp_berhasil_dan_langsung_ke_verifikasi_identitas(): void
    {
        Notification::fake();
        $pengguna = $this->buatPenggunaBelumTerverifikasi('verifikasi-berhasil@example.com', true);
        $pengguna->sendEmailVerificationNotification();

        $kodeTerkirim = null;
        Notification::assertSentTo($pengguna, VerifikasiEmail::class, function (VerifikasiEmail $notification) use (&$kodeTerkirim): bool {
            $kodeTerkirim = $notification->kode;

            return true;
        });

        Event::fake([Verified::class]);

        $response = $this->actingAs($pengguna)->post(route('verification.code.verify'), [
            'kode' => $kodeTerkirim,
        ]);

        $response->assertRedirect(route('onboarding.verify-identity'));
        $this->assertTrue($pengguna->fresh()->hasVerifiedEmail());
        $this->assertDatabaseMissing('kode_verifikasi_email', ['pengguna_id' => $pengguna->id]);
        Event::assertDispatched(Verified::class);
        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_halaman_verifikasi_email_menampilkan_countdown_dan_tombol_kirim_ulang(): void
    {
        Notification::fake();
        $pengguna = $this->buatPenggunaBelumTerverifikasi();
        $pengguna->sendEmailVerificationNotification();

        $this->travel(10)->seconds();

        $this->actingAs($pengguna)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/VerifyEmail/index')
                ->where('sisaDetik', 50)
                ->where('bisaKirimUlang', false));

        $this->travel(51)->seconds();

        $this->actingAs($pengguna)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/VerifyEmail/index')
                ->where('sisaDetik', 0)
                ->where('bisaKirimUlang', true));
    }

    public function test_halaman_verifikasi_email_mengarahkan_peserta_terverifikasi_ke_verifikasi_identitas(): void
    {
        $this->seed(RoleSeeder::class);

        $pengguna = Pengguna::factory()->create();
        $pengguna->assignRole('peserta');

        $response = $this->actingAs($pengguna)->get('/verify-email');

        $response->assertRedirect(route('onboarding.verify-identity'));
    }

    public function test_kode_otp_salah_ditolak_dan_menambah_percobaan(): void
    {
        Notification::fake();
        $pengguna = $this->buatPenggunaBelumTerverifikasi();
        $pengguna->sendEmailVerificationNotification();

        $response = $this->actingAs($pengguna)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['kode' => '000000']);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors([
            'kode' => 'Kode verifikasi salah.',
        ]);
        $this->assertFalse($pengguna->fresh()->hasVerifiedEmail());
        $this->assertDatabaseHas('kode_verifikasi_email', [
            'pengguna_id' => $pengguna->id,
            'percobaan' => 1,
        ]);
    }

    public function test_batas_percobaan_kode_otp_menolak_kode_benar(): void
    {
        config(['auth.verification.otp_max_attempts' => 3]);
        Notification::fake();
        $pengguna = $this->buatPenggunaBelumTerverifikasi();
        $pengguna->sendEmailVerificationNotification();

        $kodeTerkirim = null;
        Notification::assertSentTo($pengguna, VerifikasiEmail::class, function (VerifikasiEmail $notification) use (&$kodeTerkirim): bool {
            $kodeTerkirim = $notification->kode;

            return true;
        });

        for ($percobaan = 0; $percobaan < 3; $percobaan++) {
            $this->actingAs($pengguna)
                ->from(route('verification.notice'))
                ->post(route('verification.code.verify'), ['kode' => '000000']);
        }

        $response = $this->actingAs($pengguna)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['kode' => $kodeTerkirim]);

        $response->assertSessionHasErrors([
            'kode' => 'Batas percobaan kode verifikasi terlampaui. Silakan kirim ulang kode setelah countdown selesai.',
        ]);
        $this->assertFalse($pengguna->fresh()->hasVerifiedEmail());
    }

    public function test_kode_otp_kedaluwarsa_ditolak(): void
    {
        Notification::fake();
        $pengguna = $this->buatPenggunaBelumTerverifikasi();
        $pengguna->sendEmailVerificationNotification();

        $kodeTerkirim = null;
        Notification::assertSentTo($pengguna, VerifikasiEmail::class, function (VerifikasiEmail $notification) use (&$kodeTerkirim): bool {
            $kodeTerkirim = $notification->kode;

            return true;
        });

        $this->travel(61)->seconds();

        $response = $this->actingAs($pengguna)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['kode' => $kodeTerkirim]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors([
            'kode' => 'Kode verifikasi sudah kedaluwarsa. Silakan kirim ulang kode.',
        ]);
        $this->assertFalse($pengguna->fresh()->hasVerifiedEmail());
    }

    public function test_kirim_ulang_sebelum_countdown_selesai_ditolak(): void
    {
        Notification::fake();
        $pengguna = $this->buatPenggunaBelumTerverifikasi();
        $pengguna->sendEmailVerificationNotification();

        $response = $this->actingAs($pengguna)
            ->from(route('verification.notice'))
            ->post(route('verification.code.send'));

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas(
            'error',
            'Kode verifikasi masih berlaku. Tunggu countdown selesai sebelum mengirim ulang kode.',
        );
        Notification::assertSentToTimes($pengguna, VerifikasiEmail::class, 1);
    }

    public function test_kirim_ulang_kode_setelah_kedaluwarsa_mengganti_kode_lama(): void
    {
        Notification::fake();
        $pengguna = $this->buatPenggunaBelumTerverifikasi();
        $pengguna->sendEmailVerificationNotification();

        $semuaKode = [];
        Notification::assertSentTo($pengguna, VerifikasiEmail::class, function (VerifikasiEmail $notification) use (&$semuaKode): bool {
            $semuaKode[] = $notification->kode;

            return true;
        });

        $this->travel(61)->seconds();

        $response = $this->actingAs($pengguna)
            ->from(route('verification.notice'))
            ->post(route('verification.code.send'));

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('status', 'verification-code-sent');

        Notification::assertSentTo($pengguna, VerifikasiEmail::class, function (VerifikasiEmail $notification) use (&$semuaKode): bool {
            $semuaKode[] = $notification->kode;

            return true;
        });

        $kodeBaru = end($semuaKode);

        $this->actingAs($pengguna)
            ->post(route('verification.code.verify'), ['kode' => $kodeBaru])
            ->assertRedirect(route('dasbor', absolute: false));

        $this->assertTrue($pengguna->fresh()->hasVerifiedEmail());
    }

    public function test_verification_notification_uses_app_branding_and_otp_code(): void
    {
        $pengguna = Pengguna::factory()->unverified()->create();

        $pengguna->notify(new VerifikasiEmail('123456', 60));

        $transport = Mail::mailer('array')->getSymfonyTransport();

        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $sentMessage = $transport->messages()->last();
        $this->assertNotNull($sentMessage);

        $email = $sentMessage->getOriginalMessage();

        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('Kode Verifikasi Email - '.config('app.name'), $email->getSubject());
        $this->assertStringContainsString(config('app.name'), $email->getHtmlBody());
        $this->assertStringContainsString('cid:', $email->getHtmlBody());
        $this->assertStringContainsString('123456', $email->getHtmlBody());
        $this->assertStringContainsString('1 menit', $email->getHtmlBody());
        $this->assertStringNotContainsString('target="_blank"', $email->getHtmlBody());
        $this->assertNotEmpty($email->getAttachments());
    }

    public function test_kirim_ulang_email_verifikasi_mengembalikan_error_saat_gagal(): void
    {
        Notification::fake();
        $pengguna = $this->buatPenggunaBelumTerverifikasi();
        $pengguna->sendEmailVerificationNotification();

        $this->travel(61)->seconds();

        $this->mock(Dispatcher::class, function ($mock): void {
            $mock->shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP gagal.'));
        });

        $this->actingAs($pengguna)
            ->from(route('verification.notice'))
            ->post(route('verification.code.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas(
                'error',
                'Gagal mengirim kode verifikasi. Silakan coba lagi beberapa saat lagi.',
            );
    }
}
