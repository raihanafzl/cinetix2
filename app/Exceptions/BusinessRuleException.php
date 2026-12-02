<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis (mis. hapus film yang masih punya jadwal).
 * Pesan berbahasa Indonesia dan aman ditampilkan ke pengguna.
 * Dirender sebagai redirect back + flash 'error' (lihat bootstrap/app.php).
 */
class BusinessRuleException extends RuntimeException
{
}
