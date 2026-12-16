<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class VerifikasiEmailRequest extends EmailVerificationRequest
{
    protected function failedAuthorization(): never
    {
        throw new HttpResponseException(
            redirect()
                ->route('verification.notice')
                ->with(
                    'error',
                    'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Silakan kirim ulang email verifikasi.',
                ),
        );
    }
}
