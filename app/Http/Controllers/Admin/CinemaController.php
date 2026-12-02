<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CinemaRequest;
use App\Models\Cinema;
use App\Services\CinemaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CinemaController extends Controller
{
    public function __construct(private CinemaService $cinemas)
    {
    }

    public function index(): View
    {
        $cinemas = Cinema::withCount('studios')->orderBy('name')->paginate(10);

        return view('admin.cinemas.index', compact('cinemas'));
    }

    public function create(): View
    {
        return view('admin.cinemas.create', ['cinema' => new Cinema]);
    }

    public function store(CinemaRequest $request): RedirectResponse
    {
        $cinema = Cinema::create($request->validated());

        return redirect()->route('admin.cinemas.index')->with('success', "Bioskop \"{$cinema->name}\" berhasil ditambahkan.");
    }

    public function edit(Cinema $cinema): View
    {
        return view('admin.cinemas.edit', compact('cinema'));
    }

    public function update(CinemaRequest $request, Cinema $cinema): RedirectResponse
    {
        $cinema->update($request->validated());

        return redirect()->route('admin.cinemas.index')->with('success', "Bioskop \"{$cinema->name}\" berhasil diperbarui.");
    }

    public function destroy(Cinema $cinema): RedirectResponse
    {
        $this->cinemas->delete($cinema);

        return redirect()->route('admin.cinemas.index')->with('success', "Bioskop \"{$cinema->name}\" berhasil dihapus.");
    }
}
