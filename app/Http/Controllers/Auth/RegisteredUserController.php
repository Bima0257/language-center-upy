<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Rules\Turnstile;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register/index', [
            'canUseGoogle' => filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret'))
                && filled(config('services.google.redirect')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.Pengguna::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'cf-turnstile-response' => [config('services.turnstile.verify') ? 'required' : 'sometimes', new Turnstile('register')],
        ]);

        $pengguna = DB::transaction(function () use ($validated) {
            $pengguna = Pengguna::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $pengguna->assignRole('peserta');

            return $pengguna;
        });

        $emailVerifikasiGagal = false;

        try {
            event(new Registered($pengguna));
        } catch (\Throwable $exception) {
            $emailVerifikasiGagal = true;
            Log::error('Email verifikasi gagal dikirim saat registrasi.', [
                'pengguna_id' => $pengguna->id,
                'error' => $exception->getMessage(),
            ]);
        }

        Auth::login($pengguna);
        $request->session()->regenerate();
        $pengguna->update(['last_login' => now()]);
        $request->session()->put(
            'auth.session_version',
            $pengguna->rotasiVersiSesi(),
        );
        cookie()->queue(cookie('_logged', '1', config('session.lifetime')));

        $redirect = redirect(route('verification.notice', absolute: false));

        return $emailVerifikasiGagal
            ? $redirect->with(
                'error',
                'Akun berhasil dibuat, tetapi email verifikasi gagal dikirim. Silakan gunakan tombol kirim ulang email verifikasi.',
            )
            : $redirect;
    }
}
