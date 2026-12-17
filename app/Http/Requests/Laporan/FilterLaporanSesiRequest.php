<?php

namespace App\Http\Requests\Laporan;

use App\Enums\StatusSesi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterLaporanSesiRequest extends FormRequest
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
            'program_tes_id' => ['nullable', 'uuid', 'exists:program_tes,id'],
            'f_program_tes_id' => ['nullable', 'uuid', 'exists:program_tes,id'],
            'f_ujian_id' => ['nullable', 'uuid', 'exists:ujian,id'],
            'f_periode_ujian_id' => ['nullable', 'uuid', 'exists:periode_ujian,id'],
            'f_status' => ['nullable', Rule::enum(StatusSesi::class)],
            'f_kelulusan' => ['nullable', Rule::in(['lulus', 'tidak_lulus'])],
            'pelaksanaan' => ['nullable', Rule::in(['online', 'offline'])],
            'f_pelaksanaan' => ['nullable', Rule::in(['online', 'offline'])],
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
                'created_at',
                'dimulai_pada',
                'diserahkan_pada',
                'skor_total',
                'jumlah_pelanggaran',
                'status',
            ])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
