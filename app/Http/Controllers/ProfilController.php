<?php

namespace App\Http\Controllers;

use App\Enums\JenisPeserta;
use App\Exceptions\PesanPenggunaException;
use App\Http\Requests\Pengguna\PerbaruiFotoProfilRequest;
use App\Http\Requests\Pengguna\PerbaruiKtmRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Pengguna;
use App\Models\ProfilPeserta;
use App\Modules\Pengguna\Services\LayananOrientasi;
use App\Modules\Pengguna\Services\LayananProfil;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfilController extends Controller
{
    public function __construct(
        private LayananProfil $layananProfil,
        private LayananOrientasi $layananOrientasi,
    ) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profil/Ubah/edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'profil' => $this->layananProfil->dataProfil($request->user()),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        /** @var Pengguna $user */
        $user = $request->user();
        $emailBerubah = false;
        $perubahan = [];
        $profilSebelum = $user->loadMissing('profilPeserta')->profilPeserta;
        $identitasSebelum = $profilSebelum !== null ? $this->snapshotIdentitas($profilSebelum) : null;

        try {
            DB::transaction(function () use ($user, $validated, &$emailBerubah, &$perubahan): void {
                $user->fill([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'nomor_telepon' => filled($validated['nomor_telepon'] ?? null) ? $validated['nomor_telepon'] : null,
                ]);

                $emailBerubah = $user->isDirty('email');
                $perubahan = array_values(array_diff(array_keys($user->getDirty()), ['updated_at']));

                if ($emailBerubah) {
                    $user->email_verified_at = null;
                }

                $user->save();

                if ($user->hasRole('peserta') && $user->profilPeserta !== null) {
                    $this->layananOrientasi->unggahIdentitas($user, [
                        'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
                        'nomor_identitas' => $validated['nomor_identitas'] ?? null,
                        'fakultas_id' => $validated['fakultas_id'] ?? null,
                        'program_studi_id' => $validated['program_studi_id'] ?? null,
                        'tahun_mulai' => $validated['tahun_mulai'] ?? null,
                    ]);
                }
            });
        } catch (PesanPenggunaException $exception) {
            return Redirect::back()
                ->withErrors(['program_studi_id' => $exception->getMessage()])
                ->withInput();
        }

        $user->refresh()->loadMissing('profilPeserta');
        $identitasSesudah = $user->profilPeserta !== null
            ? $this->snapshotIdentitas($user->profilPeserta)
            : null;

        if ($identitasSebelum !== null && $identitasSesudah !== null) {
            foreach (array_keys($identitasSebelum) as $field) {
                if ($identitasSebelum[$field] !== $identitasSesudah[$field]) {
                    $perubahan[] = $field;
                }
            }
        }

        $perubahan = array_values(array_unique($perubahan));

        if ($perubahan !== []) {
            activity()
                ->performedOn($user)
                ->event('profile_updated')
                ->withProperties(['changed_fields' => $perubahan])
                ->log('Profil diperbarui');
        }

        if ($emailBerubah) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $exception) {
                Log::error('Email verifikasi gagal dikirim setelah perubahan email.', [
                    'pengguna_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);

                return Redirect::route('profile.edit')->with(
                    'error',
                    'Profil diperbarui, tetapi kode verifikasi gagal dikirim. Silakan buka halaman verifikasi email untuk mengirim ulang kode.',
                );
            }
        }

        return Redirect::route('profile.edit');
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotIdentitas(ProfilPeserta $profil): array
    {
        return [
            'jenis_kelamin' => $profil->jenis_kelamin?->value,
            'nomor_identitas' => $profil->nomor_identitas,
            'fakultas_id' => $profil->fakultas_id,
            'program_studi_id' => $profil->program_studi_id,
            'tahun_mulai' => $profil->tahun_mulai,
        ];
    }

    /**
     * Update the authenticated user's profile photo.
     */
    public function updatePhoto(PerbaruiFotoProfilRequest $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        /** @var UploadedFile $foto */
        $foto = $request->file('foto');

        try {
            $this->layananProfil->perbaruiFoto($pengguna, $foto);
        } catch (PesanPenggunaException $exception) {
            return Redirect::back()->withErrors(['foto' => $exception->getMessage()]);
        }

        activity()
            ->performedOn($pengguna)
            ->event('profile_photo_updated')
            ->log('Foto profil diperbarui');

        return Redirect::route('profile.edit')->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function updateKtm(PerbaruiKtmRequest $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $profil = $pengguna->loadMissing('profilPeserta')->profilPeserta;

        if ($profil?->jenis_peserta !== JenisPeserta::MAHASISWA) {
            return Redirect::back()->withErrors(['ktm' => 'KTM hanya diperlukan untuk mahasiswa.']);
        }

        /** @var UploadedFile $ktm */
        $ktm = $request->file('ktm');

        try {
            $this->layananProfil->perbaruiKtm($pengguna, $ktm);
        } catch (PesanPenggunaException $exception) {
            return Redirect::back()->withErrors(['ktm' => $exception->getMessage()]);
        }

        activity()
            ->performedOn($pengguna)
            ->event('ktm_updated')
            ->log('KTM diperbarui');

        return Redirect::route('profile.edit')->with('success', 'KTM berhasil diperbarui.');
    }
}
