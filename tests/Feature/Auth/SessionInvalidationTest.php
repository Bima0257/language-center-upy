<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_lama_ditolak_setelah_versi_sesi_dirotasi(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ])->assertRedirect();

        $pengguna->increment('session_version');
        $this->actingAs($pengguna->fresh());

        $response = $this->get('/profil');

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Sesi Anda telah berakhir. Silakan login kembali.');
        $this->assertGuest();
    }

    public function test_sesi_ditolak_setelah_akun_dinonaktifkan(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ])->assertRedirect();

        $pengguna->update([
            'aktif' => false,
            'status' => false,
        ]);
        $this->actingAs($pengguna->fresh());

        $response = $this->get('/profil');

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.');
        $this->assertGuest();
    }
}
