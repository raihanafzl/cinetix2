<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StudioType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudioRequest;
use App\Models\Cinema;
use App\Models\Studio;
use App\Services\StudioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudioController extends Controller
{
    public function __construct(private StudioService $studios)
    {
    }

    public function index(): View
    {
        $studios = Studio::with('cinema')
            ->withCount('seats')
            ->orderBy('cinema_id')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.studios.index', compact('studios'));
    }

    public function create(): View
    {
        return view('admin.studios.create', $this->formData(new Studio));
    }

    public function store(StudioRequest $request): RedirectResponse
    {
        $studio = $this->studios->create($request->validated());

        return redirect()->route('admin.studios.index')->with('success', "Studio \"{$studio->name}\" berhasil ditambahkan dengan {$studio->seats()->count()} kursi.");
    }

    public function edit(Studio $studio): View
    {
        return view('admin.studios.edit', $this->formData($studio));
    }

    public function update(StudioRequest $request, Studio $studio): RedirectResponse
    {
        $this->studios->update($studio, $request->validated());

        return redirect()->route('admin.studios.index')->with('success', "Studio \"{$studio->name}\" berhasil diperbarui.");
    }

    public function destroy(Studio $studio): RedirectResponse
    {
        $this->studios->delete($studio);

        return redirect()->route('admin.studios.index')->with('success', "Studio \"{$studio->name}\" berhasil dihapus.");
    }

    private function formData(Studio $studio): array
    {
        return [
            'studio' => $studio,
            'cinemas' => Cinema::orderBy('name')->get(),
            'types' => StudioType::cases(),
        ];
    }
}
