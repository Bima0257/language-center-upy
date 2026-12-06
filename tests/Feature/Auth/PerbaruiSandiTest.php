<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PerbaruiSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('NewPassword123!', $pengguna->refresh()->password));
    }

    public function test_password_update_merotasi_versi_sesi(): void
    {
        $pengguna = Pengguna::factory()->create();
        $versiSesiSebelum = $pengguna->session_version;

        $this->actingAs($pengguna)
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($versiSesiSebelum + 1, $pengguna->fresh()->session_version);
    }

    public function test_current_password_is_required_to_update_password(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->from('/profile')
            ->put('/password', [
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('password', $pengguna->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('password', $pengguna->refresh()->password));
    }

    public function test_new_password_must_meet_registration_password_rules(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'weakpass',
                'password_confirmation' => 'weakpass',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('password', $pengguna->refresh()->password));
    }

    public function test_password_confirmation_must_match(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this
            ->actingAs($pengguna)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword124!',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('password', $pengguna->refresh()->password));
    }
}
