<?php

namespace App\Http\Requests;

use App\Services\BookingService;
use Illuminate\Foundation\Http\FormRequest;

class SeatSelectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'seats' => ['required', 'array', 'min:1', 'max:'.BookingService::MAX_SEATS],
            'seats.*' => ['required', 'integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'seats.required' => 'Pilih minimal satu kursi.',
            'seats.min' => 'Pilih minimal satu kursi.',
            'seats.max' => 'Maksimal '.BookingService::MAX_SEATS.' kursi per pemesanan.',
            'seats.*.distinct' => 'Kursi yang sama tidak boleh dipilih dua kali.',
            'seats.*.integer' => 'Kursi yang dipilih tidak valid.',
        ];
    }

    /** @return array<int, int> */
    public function seatIds(): array
    {
        return array_map('intval', $this->validated('seats'));
    }
}
