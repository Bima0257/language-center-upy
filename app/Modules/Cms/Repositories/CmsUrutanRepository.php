<?php

namespace App\Modules\Cms\Repositories;

use App\Models\CmsUrutan;
use App\Modules\Cms\Repositories\Contracts\CmsUrutanRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CmsUrutanRepository implements CmsUrutanRepositoryInterface
{
    public function nilaiBerikutnya(string $kunci, int $nilaiMinimum = 0): int
    {
        return DB::transaction(function () use ($kunci, $nilaiMinimum): int {
            $urutan = CmsUrutan::query()
                ->whereKey($kunci)
                ->lockForUpdate()
                ->first();

            if ($urutan === null) {
                throw new \RuntimeException("Counter urutan CMS untuk {$kunci} tidak ditemukan.");
            }

            $nilaiBerikutnya = max($urutan->nilai_terakhir, $nilaiMinimum) + 1;

            $urutan->update(['nilai_terakhir' => $nilaiBerikutnya]);

            return $nilaiBerikutnya;
        });
    }
}
