<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'bioskop' => ['nullable', 'integer', 'exists:cinemas,id'],
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'cari' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'status.enum' => 'Status tidak dikenal.',
            'bioskop.exists' => 'Bioskop tidak ditemukan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'dari' => 'tanggal awal',
            'sampai' => 'tanggal akhir',
            'bioskop' => 'bioskop',
            'status' => 'status',
            'cari' => 'pencarian',
        ];
    }
}
