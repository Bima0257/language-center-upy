<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        $pengguna->update([
            'password' => Hash::make($validated['password']),
        ]);

        Auth::logoutOtherDevices($validated['password']);
        $request->session()->put(
            'auth.session_version',
            $pengguna->rotasiVersiSesi(),
        );

        activity()
            ->performedOn($pengguna)
            ->event('password_updated')
            ->log('Kata sandi diperbarui');

        return back();
    }
}
