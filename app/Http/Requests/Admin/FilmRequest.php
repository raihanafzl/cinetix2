<?php

namespace App\Http\Requests\Admin;

use App\Enums\FilmStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        // Poster wajib saat menambah film, opsional saat mengubah.
        $posterRequired = $this->isMethod('post') ? 'required' : 'nullable';

        return [
            'title' => ['required', 'string', 'max:255'],
            'synopsis' => ['required', 'string', 'max:5000'],
            'duration_min' => ['required', 'integer', 'min:1', 'max:600'],
            'genre' => ['required', 'string', 'max:100'],
            'rating' => ['required', 'string', 'max:10'],
            'release_date' => ['required', 'date'],
            'status' => ['required', Rule::enum(FilmStatus::class)],
            'poster' => [$posterRequired, 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** Data film tanpa file poster (poster ditangani FilmService). */
    public function filmData(): array
    {
        return collect($this->validated())->except('poster')->all();
    }
}
