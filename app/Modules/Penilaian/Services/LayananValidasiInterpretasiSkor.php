<?php

namespace App\Modules\Penilaian\Services;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class LayananValidasiInterpretasiSkor
{
    /**
     * @param  array<int, array{skor_minimum: int|float|string, skor_maksimum: int|float|string}>  $ranges
     */
    public function pastikanValid(
        array $ranges,
        ?float $totalMinimum = null,
        ?float $totalMaksimum = null,
        bool $wajibMenutupTotal = false,
        string $atribut = 'interpretasi_skor',
    ): void {
        $rentang = collect($ranges)
            ->map(fn (array $range): array => [
                'minimum' => (int) $range['skor_minimum'],
                'maksimum' => (int) $range['skor_maksimum'],
            ])
            ->sortBy('minimum')
            ->values();

        foreach ($rentang as $item) {
            if ($item['minimum'] > $item['maksimum']) {
                throw ValidationException::withMessages([
                    $atribut => 'Skor maksimum harus lebih besar atau sama dengan skor minimum.',
                ]);
            }
        }

        $this->pastikanTidakOverlap($rentang, $atribut);
        $this->pastikanTanpaGap($rentang, $atribut);

        if ($wajibMenutupTotal) {
            $this->pastikanMenutupTotal($rentang, $totalMinimum, $totalMaksimum, $atribut);
        }
    }

    /**
     * @param  Collection<int, array{minimum: int, maksimum: int}>  $rentang
     */
    private function pastikanTidakOverlap(Collection $rentang, string $atribut): void
    {
        for ($index = 1; $index < $rentang->count(); $index++) {
            $sebelumnya = $rentang->get($index - 1);
            $sekarang = $rentang->get($index);

            if ($sekarang['minimum'] <= $sebelumnya['maksimum']) {
                throw ValidationException::withMessages([
                    $atribut => 'Rentang interpretasi skor tidak boleh saling overlap.',
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, array{minimum: int, maksimum: int}>  $rentang
     */
    private function pastikanTanpaGap(Collection $rentang, string $atribut): void
    {
        for ($index = 1; $index < $rentang->count(); $index++) {
            $sebelumnya = $rentang->get($index - 1);
            $sekarang = $rentang->get($index);

            if ($sekarang['minimum'] > $sebelumnya['maksimum'] + 1) {
                throw ValidationException::withMessages([
                    $atribut => 'Rentang interpretasi skor harus berurutan tanpa gap.',
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, array{minimum: int, maksimum: int}>  $rentang
     */
    private function pastikanMenutupTotal(
        Collection $rentang,
        ?float $totalMinimum,
        ?float $totalMaksimum,
        string $atribut,
    ): void {
        if ($totalMinimum === null || $totalMaksimum === null) {
            throw ValidationException::withMessages([
                $atribut => 'Total skor skema penilaian belum dikonfigurasi.',
            ]);
        }

        if ($rentang->isEmpty()) {
            throw ValidationException::withMessages([
                $atribut => 'Interpretasi skor belum dikonfigurasi.',
            ]);
        }

        $pertama = $rentang->first();
        $terakhir = $rentang->last();

        if ($pertama['minimum'] > (int) $totalMinimum) {
            throw ValidationException::withMessages([
                $atribut => 'Rentang interpretasi belum mencakup skor total minimum.',
            ]);
        }

        if ($terakhir['maksimum'] < (int) $totalMaksimum) {
            throw ValidationException::withMessages([
                $atribut => 'Rentang interpretasi belum mencakup skor total maksimum.',
            ]);
        }
    }
}
