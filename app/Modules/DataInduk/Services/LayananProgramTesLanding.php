<?php

namespace App\Modules\DataInduk\Services;

use App\Models\ProgramTes;
use App\Models\Section;
use App\Modules\DataInduk\Repositories\Contracts\ProgramTesRepositoryInterface;
use Illuminate\Support\Str;

class LayananProgramTesLanding
{
    public function __construct(
        private ProgramTesRepositoryInterface $programTesRepo,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function dataAktif(): array
    {
        return $this->programTesRepo->semuaAktifDenganSection()
            ->map(fn (ProgramTes $program): array => [
                'id' => $program->id,
                'nama' => $program->nama,
                'deskripsi' => $this->teksBersih($program->deskripsi, 180),
                'jumlah_section' => $program->section->count(),
                'total_durasi_menit' => (int) $program->section->sum('durasi_menit'),
                'sections' => $program->section
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'nama' => $section->nama,
                        'durasi_menit' => $section->durasi_menit,
                    ])
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detailAktif(string $id): ?array
    {
        $program = $this->programTesRepo->findAktifDenganSection($id);

        if ($program === null) {
            return null;
        }

        return [
            'id' => $program->id,
            'nama' => $program->nama,
            'deskripsi' => $this->teksBersih($program->deskripsi),
            'jumlah_section' => $program->section->count(),
            'total_durasi_menit' => (int) $program->section->sum('durasi_menit'),
            'sections' => $program->section
                ->map(fn (Section $section): array => [
                    'id' => $section->id,
                    'nama' => $section->nama,
                    'deskripsi' => $this->teksBersih($section->deskripsi),
                    'durasi_menit' => $section->durasi_menit,
                ])
                ->values()
                ->all(),
        ];
    }

    private function teksBersih(?string $teks, ?int $batas = null): ?string
    {
        $bersih = Str::of(strip_tags(html_entity_decode((string) $teks, ENT_QUOTES | ENT_HTML5, 'UTF-8')))
            ->squish();

        if ($bersih->isEmpty()) {
            return null;
        }

        return $batas === null ? $bersih->value() : $bersih->limit($batas)->value();
    }
}
