<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GoogleSetPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_user_biasa_tidak_dapat_membuka_set_password_google(): void
    {
        $pengguna = Pengguna::where('email', 'peserta@toefl.test')->firstOrFail();

        $this->actingAs($pengguna)
            ->get(route('google.set-password'))
            ->assertForbidden();
    }

    public function test_user_google_baru_dengan_session_pending_dapat_set_password(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Baru',
            'email' => 'google-baru@toefl.test',
            'password' => 'password-acak-awal',
            'google_id' => 'google-id-baru',
            'email_verified_at' => now(),
            'status' => true,
            'aktif' => true,
        ]);

        $this->actingAs($pengguna)
            ->withSession(['google_set_password_user' => $pengguna->id])
            ->get(route('google.set-password'))
            ->assertOk();

        $this->post(route('google.set-password.store'), [
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('Password123!', $pengguna->fresh()->password));

        $this->get(route('google.set-password'))->assertForbidden();
    }

    public function test_password_lemah_ditolak_dan_tidak_mengubah_password(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Lemah',
            'email' => 'google-lemah@toefl.test',
            'password' => 'password-acak-awal',
            'google_id' => 'google-id-lemah',
            'email_verified_at' => now(),
            'status' => true,
            'aktif' => true,
        ]);

        $this->actingAs($pengguna)
            ->withSession(['google_set_password_user' => $pengguna->id])
            ->post(route('google.set-password.store'), [
                'password' => 'weakpass',
                'password_confirmation' => 'weakpass',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password-acak-awal', $pengguna->fresh()->password));
    }
}
