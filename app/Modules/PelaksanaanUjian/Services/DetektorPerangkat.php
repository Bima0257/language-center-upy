<?php

namespace App\Modules\PelaksanaanUjian\Services;

use Illuminate\Http\Request;

class DetektorPerangkat
{
    public function jenis(Request $request): string
    {
        $userAgent = (string) $request->userAgent();
        $mobileHint = strtolower((string) $request->header('Sec-CH-UA-Mobile', ''));
        $platformHeader = strtolower((string) $request->header('Sec-CH-UA-Platform', ''));
        $platformKlien = strtolower((string) $request->input('platform_perangkat', ''));
        $maxTouchPoints = (int) $request->input('max_touch_points', 0);

        if ($this->sinyalTablet($userAgent, $mobileHint, $platformHeader, $platformKlien, $maxTouchPoints)) {
            return 'tablet';
        }

        if ($this->sinyalMobile($userAgent, $mobileHint, $platformHeader)) {
            return 'mobile';
        }

        return 'desktop';
    }

    public function adalahDesktop(Request $request): bool
    {
        return $this->jenis($request) === 'desktop';
    }

    private function sinyalTablet(
        string $userAgent,
        string $mobileHint,
        string $platformHeader,
        string $platformKlien,
        int $maxTouchPoints,
    ): bool {
        if (preg_match('/iPad|Tablet|PlayBook|Silk|Kindle|Android(?!.*Mobile)/i', $userAgent) === 1) {
            return true;
        }

        if (str_contains($platformHeader, 'ipados')) {
            return true;
        }

        return $platformKlien === 'macintel' && $maxTouchPoints > 1;
    }

    private function sinyalMobile(string $userAgent, string $mobileHint, string $platformHeader): bool
    {
        if ($mobileHint === '?1') {
            return true;
        }

        if (preg_match('/Mobile|iPhone|iPod|Android|Opera Mini|Opera Mobi|IEMobile/i', $userAgent) === 1) {
            return true;
        }

        return str_contains($platformHeader, 'android') || str_contains($platformHeader, 'ios');
    }
}
