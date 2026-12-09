<?php

namespace Tests\Feature\Keamanan;

use App\Exceptions\PesanPenggunaException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PesanExceptionTest extends TestCase
{
    public function test_query_exception_tidak_membocorkan_detail_teknis(): void
    {
        Route::middleware('web')->get('/_test/query-exception', function (): never {
            throw new QueryException(
                'mysql',
                'select * from users where rahasia = ?',
                ['nilai-rahasia'],
                new \PDOException('SQLSTATE[42S22] Unknown column rahasia'),
            );
        });

        $response = $this->from('/login')->get('/_test/query-exception');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Terjadi kesalahan pada sistem. Silakan coba lagi.');

        $pesan = (string) session('error');
        $this->assertStringNotContainsString('select', $pesan);
        $this->assertStringNotContainsString('SQLSTATE', $pesan);
        $this->assertStringNotContainsString('rahasia', $pesan);
    }

    public function test_pesan_pengguna_exception_ditampilkan_aman(): void
    {
        Route::middleware('web')->get('/_test/pesan-pengguna', function (): never {
            throw new PesanPenggunaException('Data tidak dapat diproses.', 'email');
        });

        $response = $this->from('/login')->get('/_test/pesan-pengguna');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => 'Data tidak dapat diproses.']);
    }
}
