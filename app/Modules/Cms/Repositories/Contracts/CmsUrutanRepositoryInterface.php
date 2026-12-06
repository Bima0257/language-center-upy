<?php

namespace App\Modules\Cms\Repositories\Contracts;

interface CmsUrutanRepositoryInterface
{
    public function nilaiBerikutnya(string $kunci, int $nilaiMinimum = 0): int;
}
