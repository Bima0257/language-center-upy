<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PengaturanController extends Controller
{
    private const DEFAULTS = [
        'certificate' => [
            'certificate_validity_days' => '365',
            'certificate_number_format' => '{nomor}/{program}-S1/PB.UPY/{bulan_romawi}/{tahun}',
        ],
    ];

    public function index(): Response
    {
        $this->pastikanBawaan();

        $pengaturan = Pengaturan::query()
            ->whereIn('kelompok', array_keys(self::DEFAULTS))
            ->orderBy('kelompok')
            ->orderBy('kunci')
            ->get()
            ->groupBy('kelompok');

        $settings = $pengaturan
            ->map(fn (Collection $items): array => $items
                ->map(fn (Pengaturan $item): array => [
                    'key' => $item->kunci,
                    'value' => $item->nilai,
                ])
                ->values()
                ->all())
            ->all();

        return Inertia::render('Admin/Pengaturan/index', [
            'settings' => $settings,
            'groups' => array_keys(self::DEFAULTS),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nilai' => 'required|array',
            'nilai.*.kunci' => 'required|string',
            'nilai.*.nilai' => 'nullable|string',
        ]);

        $nilai = collect($validated['nilai'])->keyBy('kunci');
        $kunciDiizinkan = collect(self::DEFAULTS)
            ->flatMap(fn (array $items): array => array_keys($items))
            ->all();

        foreach ($nilai as $item) {
            if (! in_array($item['kunci'], $kunciDiizinkan, true)) {
                throw ValidationException::withMessages([
                    'nilai' => "Pengaturan dengan kunci {$item['kunci']} tidak dikenal.",
                ]);
            }
        }

        if ($nilai->has('certificate_validity_days')) {
            $hari = (string) ($nilai->get('certificate_validity_days')['nilai'] ?? '');

            if (! ctype_digit($hari) || (int) $hari < 1) {
                throw ValidationException::withMessages([
                    'nilai' => 'Masa berlaku sertifikat harus berupa angka hari minimal 1.',
                ]);
            }
        }

        if ($nilai->has('certificate_number_format')) {
            $format = (string) ($nilai->get('certificate_number_format')['nilai'] ?? '');

            if (! str_contains($format, '{nomor}') || ! str_contains($format, '{tahun}')) {
                throw ValidationException::withMessages([
                    'nilai' => 'Format nomor sertifikat wajib memakai placeholder {nomor} dan {tahun}.',
                ]);
            }

            $tanpaPlaceholder = str_replace(
                ['{nomor}', '{program}', '{kode_program}', '{tahun}', '{bulan}', '{bulan_romawi}'],
                '',
                $format,
            );

            if (str_contains($tanpaPlaceholder, '{') || str_contains($tanpaPlaceholder, '}')) {
                throw ValidationException::withMessages([
                    'nilai' => 'Format nomor sertifikat memakai placeholder yang tidak didukung.',
                ]);
            }

            if (strlen($format) > 50) {
                throw ValidationException::withMessages([
                    'nilai' => 'Format nomor sertifikat maksimal 50 karakter.',
                ]);
            }
        }

        foreach ($validated['nilai'] as $item) {
            Pengaturan::atur($item['kunci'], $item['nilai']);
        }

        activity()
            ->event('updated')
            ->withProperties(['keys' => array_keys($nilai->all())])
            ->log('Pengaturan diperbarui');

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    private function pastikanBawaan(): void
    {
        foreach (self::DEFAULTS as $group => $items) {
            foreach ($items as $key => $value) {
                Pengaturan::firstOrCreate(
                    ['kunci' => $key],
                    ['nilai' => $value, 'kelompok' => $group],
                );
            }
        }
    }
}
