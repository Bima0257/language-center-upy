<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class PesanPenggunaException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $konteks
     */
    public function __construct(
        public readonly string $pesanPengguna,
        public readonly ?string $field = null,
        public readonly array $konteks = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($pesanPengguna, 0, $previous);
    }
}
