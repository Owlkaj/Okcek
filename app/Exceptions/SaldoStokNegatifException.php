<?php

namespace App\Exceptions;

use RuntimeException;

class SaldoStokNegatifException extends RuntimeException
{
    public function __construct(
        string $message = 'Koreksi/penghapusan dibatalkan karena akan membuat saldo stok produk menjadi negatif.'
    ) {
        parent::__construct($message);
    }
}
