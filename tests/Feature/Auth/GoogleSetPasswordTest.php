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
        $pengguna = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->actingAs($pengguna)
            ->get(route('google.set-password'))
            ->assertForbidden();
    }

    private function buatPenggunaGoogleTanpaPassword(string $email, string $googleId): Pengguna
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Tanpa Password',
            'email' => $email,
            'password' => 'password-acak-awal',
            'google_id' => $googleId,
            'email_verified_at' => now(),
            'status' => true,
            'aktif' => true,
        ]);

        $pengguna->assignRole('peserta');

        return $pengguna;
    }

    public function test_akun_google_tanpa_password_tidak_dapat_mengakses_lengkapi_identitas(): void
    {
        $pengguna = $this->buatPenggunaGoogleTanpaPassword('google-belum-password@ept.test', 'google-belum-password');

        $this->actingAs($pengguna)
            ->get(route('onboarding.verify-identity'))
            ->assertRedirect(route('google.set-password'));
    }

    public function test_akun_google_tanpa_password_tidak_dapat_mengakses_dasbor(): void
    {
        $pengguna = $this->buatPenggunaGoogleTanpaPassword('google-belum-dasbor@ept.test', 'google-belum-dasbor');

        $this->actingAs($pengguna)
            ->get(route('dasbor'))
            ->assertRedirect(route('google.set-password'));
    }

    public function test_upload_identitas_ditolak_sebelum_password_dibuat(): void
    {
        $pengguna = $this->buatPenggunaGoogleTanpaPassword('google-belum-upload@ept.test', 'google-belum-upload');

        $this->actingAs($pengguna)
            ->post(route('onboarding.upload-identity'), [])
            ->assertRedirect(route('google.set-password'));
    }

    public function test_akun_google_sudah_membuat_password_dapat_membuka_lengkapi_identitas(): void
    {
        $pengguna = $this->buatPenggunaGoogleTanpaPassword('google-sudah-password@ept.test', 'google-sudah-password');
        $pengguna->forceFill(['password_set_at' => now()])->save();

        $this->actingAs($pengguna)
            ->get(route('onboarding.verify-identity'))
            ->assertOk();
    }

    public function test_user_google_tanpa_password_dapat_set_password_tanpa_session(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Baru',
            'email' => 'google-baru@ept.test',
            'password' => 'password-acak-awal',
            'google_id' => 'google-id-baru',
            'email_verified_at' => now(),
            'status' => true,
            'aktif' => true,
        ]);

        $this->assertNull($pengguna->fresh()->password_set_at);

        $this->actingAs($pengguna)
            ->get(route('google.set-password'))
            ->assertOk();

        $this->post(route('google.set-password.store'), [
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('Password123!', $pengguna->fresh()->password));
        $this->assertNotNull($pengguna->fresh()->password_set_at);
        $this->assertDatabaseHas('activity_log', [
            'event' => 'password_created',
            'subject_type' => Pengguna::class,
            'subject_id' => $pengguna->id,
        ]);

        $this->get(route('google.set-password'))->assertForbidden();
    }

    public function test_password_lemah_ditolak_dan_tidak_mengubah_password(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Lemah',
            'email' => 'google-lemah@ept.test',
            'password' => 'password-acak-awal',
            'google_id' => 'google-id-lemah',
            'email_verified_at' => now(),
            'status' => true,
            'aktif' => true,
        ]);

        $this->actingAs($pengguna)
            ->post(route('google.set-password.store'), [
                'password' => 'weakpass',
                'password_confirmation' => 'weakpass',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password-acak-awal', $pengguna->fresh()->password));
        $this->assertNull($pengguna->fresh()->password_set_at);
    }

    public function test_registrasi_manual_menandai_password_sudah_dibuat(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Pengguna Manual',
            'email' => 'manual@ept.test',
            'password' => 'Password123!',
            'email_verified_at' => now(),
            'status' => true,
            'aktif' => true,
        ]);

        $this->assertNotNull($pengguna->fresh()->password_set_at);
        $this->assertFalse($pengguna->fresh()->perluMembuatPassword());
    }

    public function test_set_password_dibatasi_setelah_enam_percobaan(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Terbatas',
            'email' => 'google-terbatas@ept.test',
            'password' => 'password-acak-awal',
            'google_id' => 'google-id-terbatas',
            'email_verified_at' => now(),
            'status' => true,
            'aktif' => true,
        ]);

        foreach (range(1, 6) as $ignored) {
            $this->actingAs($pengguna)
                ->post(route('google.set-password.store'), [
                    'password' => 'weakpass',
                    'password_confirmation' => 'weakpass',
                ])
                ->assertSessionHasErrors('password');
        }

        $this->actingAs($pengguna)
            ->post(route('google.set-password.store'), [
                'password' => 'weakpass',
                'password_confirmation' => 'weakpass',
            ])
            ->assertStatus(429);
    }

    public function test_set_password_merotasi_token_ingat_yang_ada(): void
    {
        $pengguna = Pengguna::create([
            'name' => 'Google Token Ingat',
            'email' => 'google-token-ingat@ept.test',
            'password' => 'password-acak-awal',
            'google_id' => 'google-id-token-ingat',
            'email_verified_at' => now(),
            'status' => true,
            'aktif' => true,
        ]);
        $pengguna->forceFill(['remember_token' => 'token-lama'])->save();

        $this->actingAs($pengguna)
            ->post(route('google.set-password.store'), [
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect();

        $tokenBaru = $pengguna->fresh()->remember_token;
        $this->assertNotNull($tokenBaru);
        $this->assertNotSame('token-lama', $tokenBaru);
    }
}
