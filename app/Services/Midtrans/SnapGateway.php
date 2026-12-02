<?php

namespace App\Services\Midtrans;

/**
 * Pembatas ke API Midtrans Snap agar bisa diganti versi palsu di test.
 */
interface SnapGateway
{
    /**
     * Buat transaksi Snap dan kembalikan snap_token.
     *
     * @throws \Throwable jika Midtrans menolak atau tidak bisa dihubungi
     */
    public function createToken(array $params): string;
}
