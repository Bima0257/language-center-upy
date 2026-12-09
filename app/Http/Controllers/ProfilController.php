<?php

namespace App\Http\Controllers;

use App\Exceptions\PesanPenggunaException;
use App\Http\Requests\Pengguna\PerbaruiFotoProfilRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Pengguna;
use App\Modules\Pengguna\Services\LayananOrientasi;
use App\Modules\Pengguna\Services\LayananProfil;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
        $user = $request->user();

        try {
            DB::transaction(function () use ($user, $validated): void {
                $user->fill([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'nomor_telepon' => filled($validated['nomor_telepon'] ?? null) ? $validated['nomor_telepon'] : null,
                ]);

                if ($user->isDirty('email')) {
                    $user->email_verified_at = null;
                }

                $user->save();

                if ($user->hasRole('peserta') && $user->profilPeserta !== null) {
                    $this->layananOrientasi->unggahIdentitas($user, [
                        'nomor_identitas' => $validated['nomor_identitas'] ?? null,
                        'institusi' => $validated['institusi'] ?? null,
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

        return Redirect::route('profile.edit');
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

        return Redirect::route('profile.edit')->with('success', 'Foto profil berhasil diperbarui.');
    }
}
