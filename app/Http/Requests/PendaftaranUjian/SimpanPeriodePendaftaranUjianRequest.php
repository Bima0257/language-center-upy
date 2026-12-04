<?php

namespace App\Http\Requests\PendaftaranUjian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class SimpanPeriodePendaftaranUjianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'periode_ujian_id' => ['required', 'uuid', 'exists:periode_ujian,id'],
            'nama' => ['required', 'string', 'max:255'],
            'tanggal_dibuka' => ['required', 'date'],
            'jam_dibuka' => ['required', 'date_format:H:i'],
            'tanggal_ditutup' => ['required', 'date', 'after_or_equal:tanggal_dibuka'],
            'jam_ditutup' => ['required', 'date_format:H:i'],
            'aktif' => ['required', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:16000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $dibuka = Carbon::parse($this->input('tanggal_dibuka').' '.$this->input('jam_dibuka'));
            $ditutup = Carbon::parse($this->input('tanggal_ditutup').' '.$this->input('jam_ditutup'));

            if ($ditutup->lessThanOrEqualTo($dibuka)) {
                $validator->errors()->add('jam_ditutup', 'Waktu tutup harus setelah waktu buka.');
            }
        }];
    }
}
