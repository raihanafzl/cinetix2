<?php

namespace App\Http\Requests\Admin;

use App\Models\Showtime;
use App\Services\ShowtimeService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ShowtimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        // Saat menambah, tanggal tidak boleh lewat. Saat mengubah, tanggal lama tetap boleh.
        $dateRule = $this->isMethod('post') ? 'after_or_equal:today' : 'date';

        return [
            'film_id' => ['required', 'integer', 'exists:films,id'],
            'studio_id' => ['required', 'integer', 'exists:studios,id'],
            'show_date' => ['required', 'date_format:Y-m-d', $dateRule],
            'start_time' => ['required', 'date_format:H:i'],
            'price_weekday' => ['required', 'integer', 'min:0', 'max:1000000'],
            'price_weekend' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'show_date.after_or_equal' => 'Tanggal tayang tidak boleh sebelum hari ini.',
        ];
    }

    /** Validasi bentrok jadwal di studio yang sama. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $service = app(ShowtimeService::class);
                /** @var Showtime|null $current */
                $current = $this->route('showtime');

                $conflict = $service->findConflict(
                    (int) $this->input('studio_id'),
                    (int) $this->input('film_id'),
                    $this->input('show_date'),
                    $this->input('start_time'),
                    $current?->id,
                );

                if ($conflict) {
                    $validator->errors()->add('start_time', $service->conflictMessage($conflict));
                }
            },
        ];
    }

    /** Data tervalidasi dengan jam dinormalisasi ke H:i:s. */
    public function showtimeData(): array
    {
        $data = $this->validated();
        $data['start_time'] = CarbonImmutable::createFromFormat('H:i', $data['start_time'])->format('H:i:s');

        return $data;
    }
}
