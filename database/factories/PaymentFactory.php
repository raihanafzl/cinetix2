<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'method' => null,
            'midtrans_order_id' => 'ORDER-'.Str::upper(Str::random(10)),
            'snap_token' => null,
            'status' => 'pending',
            'raw_response' => null,
        ];
    }
}
