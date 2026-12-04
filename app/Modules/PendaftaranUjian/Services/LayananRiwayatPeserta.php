<?php

namespace App\Modules\PendaftaranUjian\Services;

use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Modules\PelaksanaanUjian\Repositories\Contracts\SesiUjianRepositoryInterface;
use Illuminate\Support\Collection;

class LayananRiwayatPeserta
{
    public function __construct(
        private SesiUjianRepositoryInterface $sesiRepo,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(Pengguna $pengguna): array
    {
        $riwayat = $this->sesiRepo->riwayatUntukPeserta($pengguna->id);

        $groups = $riwayat
            ->groupBy(fn (SesiUjian $sesi): string => $this->idUjian($sesi))
            ->map(function (Collection $sesi): array {
                /** @var SesiUjian $pertama */
                $pertama = $sesi->first();
                $ujian = $pertama->ujian ?? $pertama->slotUjian?->periodeUjian?->ujian;

                return [
                    'ujian_id' => $ujian?->id,
                    'judul_ujian' => $ujian ? $ujian->judul : 'Ujian',
                    'program_tes' => $ujian?->programTes?->nama,
                    'mode' => $pertama->slot_ujian_id !== null ? 'official' : 'tryout',
                    'jumlah_percobaan' => $sesi->count(),
                    'sesi' => $sesi
                        ->map(fn (SesiUjian $item): array => $this->petakanSesi($item))
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'pengguna' => [
                'id' => $pengguna->id,
                'name' => $pengguna->name,
                'email' => $pengguna->email,
            ],
            'groups' => $groups,
        ];
    }

    private function idUjian(SesiUjian $sesi): string
    {
        $ujianId = $sesi->ujian_id;

        if ($ujianId === null) {
            $ujianId = $sesi->slotUjian?->periodeUjian?->ujian_id;
        }

        return (string) ($ujianId ?? 'tanpa-ujian');
    }

    /**
     * @return array<string, mixed>
     */
    private function petakanSesi(SesiUjian $sesi): array
    {
        return [
            'id' => $sesi->id,
            'tanggal' => ($sesi->diserahkan_pada ?? $sesi->dihentikan_pada ?? $sesi->created_at)
                ?->toIso8601String(),
            'status' => $sesi->status->value,
            'skor_total' => $sesi->skor_total,
            'skor_total_maksimum' => $sesi->skor_total_maksimum,
            'lulus' => $sesi->lulus,
            'tingkat_cefr' => $sesi->tingkat_cefr,
            'label_tingkat' => $sesi->label_tingkat,
        ];
    }
}
