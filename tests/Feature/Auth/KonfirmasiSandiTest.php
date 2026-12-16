<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KonfirmasiSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->actingAs($pengguna)->get('/confirm-password');

        $response->assertStatus(200);
    }

    public function test_password_can_be_confirmed(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->actingAs($pengguna)->post('/confirm-password', [
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    public function test_password_is_not_confirmed_with_invalid_password(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->actingAs($pengguna)->post('/confirm-password', [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors(['password' => __('auth.password')]);
    }

    public function test_konfirmasi_password_dibatasi_setelah_enam_percobaan(): void
    {
        $pengguna = Pengguna::factory()->create();

        foreach (range(1, 6) as $ignored) {
            $this->actingAs($pengguna)
                ->post('/confirm-password', ['password' => 'wrong-password'])
                ->assertSessionHasErrors('password');
        }

        $this->actingAs($pengguna)
            ->post('/confirm-password', ['password' => 'wrong-password'])
            ->assertStatus(429);
    }
}
