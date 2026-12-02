<?php

namespace App\Exceptions;

use RuntimeException;

/** Midtrans gagal membuat transaksi (jaringan, kunci salah, dsb.). */
class PaymentGatewayException extends RuntimeException
{
}
