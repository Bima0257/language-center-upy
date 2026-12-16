<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterCatatanAktivitasRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', 'string', 'max:100'],
            'subject_type' => ['nullable', 'string', 'max:255'],
            'f_event' => ['nullable', 'string', 'max:100'],
            'f_subject_type' => ['nullable', 'string', 'max:255'],
            'causer_id' => ['nullable', 'uuid', 'exists:users,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => [
                'nullable',
                'date',
                Rule::when(
                    $this->filled('tanggal_mulai'),
                    ['after_or_equal:tanggal_mulai'],
                ),
            ],
            'f_tanggal_mulai' => ['nullable', 'date'],
            'f_tanggal_selesai' => [
                'nullable',
                'date',
                Rule::when(
                    $this->filled('f_tanggal_mulai'),
                    ['after_or_equal:f_tanggal_mulai'],
                ),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
            'sort' => ['nullable', Rule::in([
                'name',
                'email',
                'logs_count',
                'last_activity_at',
                'event',
                'subject_type',
                'created_at',
            ])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
