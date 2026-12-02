<?php

namespace App\Http\Requests\Admin;

use App\Enums\StudioType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'cinema_id' => ['required', 'integer', 'exists:cinemas,id'],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('studios')
                    ->where('cinema_id', $this->input('cinema_id'))
                    ->ignore($this->route('studio')),
            ],
            'type' => ['required', Rule::enum(StudioType::class)],
            'rows' => ['required', 'integer', 'min:1', 'max:26'],
            'seats_per_row' => ['required', 'integer', 'min:1', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama studio sudah dipakai di bioskop ini.',
        ];
    }
}
