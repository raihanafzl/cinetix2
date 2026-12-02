<?php

namespace Tests\Feature\Payment;

use App\Services\Midtrans\SnapGateway;
use RuntimeException;

/** Pengganti Midtrans di test: mencatat parameter, tidak memanggil jaringan. */
class FakeSnapGateway implements SnapGateway
{
    /** @var array<int, array> */
    public array $calls = [];

    public bool $fail = false;

    public function createToken(array $params): string
    {
        if ($this->fail) {
            throw new RuntimeException('Access denied due to unauthorized transaction');
        }

        $this->calls[] = $params;

        return 'snap-token-'.count($this->calls);
    }
}
