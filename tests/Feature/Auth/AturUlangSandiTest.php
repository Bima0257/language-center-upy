<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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

        Notification::assertSentTo($pengguna, ResetPassword::class);
    }

    public function test_reset_password_link_does_not_reveal_unknown_email(): void
    {
        Notification::fake();

        $response = $this->post('/forgot-password', [
            'email' => 'unknown@example.com',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', trans('passwords.sent'));
        Notification::assertNothingSent();
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $pengguna = Pengguna::factory()->create();

        $this->post('/forgot-password', ['email' => $pengguna->email]);

        Notification::assertSentTo($pengguna, ResetPassword::class, function ($notification) {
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

        Notification::assertSentTo($pengguna, ResetPassword::class, function ($notification) use ($pengguna) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $pengguna->email,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
