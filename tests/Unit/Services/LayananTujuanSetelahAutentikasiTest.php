<?php

namespace Tests\Unit\Services;

use App\Services\LayananTujuanSetelahAutentikasi;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

class LayananTujuanSetelahAutentikasiTest extends TestCase
{
    public function test_host_request_diizinkan_meskipun_berbeda_dengan_app_url(): void
    {
        $service = app(LayananTujuanSetelahAutentikasi::class);
        $request = Request::create('http://127.0.0.1/login', 'GET');

        $this->assertTrue(
            $this->hostDiizinkan($service, $request, 'http://127.0.0.1/admin/data-induk/fakultas'),
        );
    }

    public function test_host_eksternal_ditolak(): void
    {
        $service = app(LayananTujuanSetelahAutentikasi::class);
        $request = Request::create('http://127.0.0.1/login', 'GET');

        $this->assertFalse(
            $this->hostDiizinkan($service, $request, 'https://contoh-domain-asing.test/admin'),
        );
    }

    private function hostDiizinkan(
        LayananTujuanSetelahAutentikasi $service,
        Request $request,
        string $intendedUrl,
    ): bool {
        $method = new ReflectionMethod($service, 'hostDiizinkan');
        $method->setAccessible(true);

        return (bool) $method->invoke($service, $request, $intendedUrl);
    }
}
