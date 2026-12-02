<?php

namespace App\Services\Midtrans;

use Midtrans\Config;
use Midtrans\Snap;
use RuntimeException;

class MidtransSnapGateway implements SnapGateway
{
    public function __construct(
        private ?string $serverKey,
        private bool $isProduction,
    ) {
    }

    public function createToken(array $params): string
    {
        if (blank($this->serverKey)) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi di .env.');
        }

        Config::$serverKey = $this->serverKey;
        Config::$isProduction = $this->isProduction;
        Config::$isSanitized = true;
        Config::$is3ds = true;

        return Snap::getSnapToken($params);
    }
}
