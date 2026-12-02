<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FilmStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilmRequest;
use App\Models\Film;
use App\Services\FilmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FilmController extends Controller
{
    public function __construct(private FilmService $films)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $films = Film::query()
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->withCount('showtimes')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.films.index', compact('films', 'search'));
    }

    public function create(): View
    {
        return view('admin.films.create', ['film' => new Film, 'statuses' => FilmStatus::cases()]);
    }

    public function store(FilmRequest $request): RedirectResponse
    {
        $film = $this->films->create($request->filmData(), $request->file('poster'));

        return redirect()->route('admin.films.index')->with('success', "Film \"{$film->title}\" berhasil ditambahkan.");
    }

    public function edit(Film $film): View
    {
        return view('admin.films.edit', ['film' => $film, 'statuses' => FilmStatus::cases()]);
    }

    public function update(FilmRequest $request, Film $film): RedirectResponse
    {
        $this->films->update($film, $request->filmData(), $request->file('poster'));

        return redirect()->route('admin.films.index')->with('success', "Film \"{$film->title}\" berhasil diperbarui.");
    }

    public function destroy(Film $film): RedirectResponse
    {
        $this->films->delete($film);

        return redirect()->route('admin.films.index')->with('success', "Film \"{$film->title}\" berhasil dihapus.");
    }
}
