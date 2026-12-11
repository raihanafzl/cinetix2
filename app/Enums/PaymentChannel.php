<?php

namespace App\Enums;

/**
 * Kelompok metode pembayaran yang dipilih user di checkout.
 * enabledPayments() dikirim ke Snap agar popup hanya menampilkan metode tersebut.
 */
enum PaymentChannel: string
{
    case Ewallet = 'ewallet';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Ewallet => 'E-Wallet',
            self::BankTransfer => 'Transfer Bank',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Ewallet => 'GoPay, ShopeePay, atau QRIS',
            self::BankTransfer => 'Virtual Account BCA, BNI, BRI, Mandiri, Permata, dan bank lain',
        };
    }

    /** @return list<string> kode enabled_payments Midtrans Snap */
    public function enabledPayments(): array
    {
        return match ($this) {
            self::Ewallet => ['gopay', 'shopeepay', 'other_qris'],
            self::BankTransfer => ['bca_va', 'bni_va', 'bri_va', 'echannel', 'permata_va', 'other_va'],
        };
    }
}
