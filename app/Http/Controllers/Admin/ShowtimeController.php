<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShowtimeRequest;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use App\Services\ShowtimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShowtimeController extends Controller
{
    public function __construct(private ShowtimeService $showtimes)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'studio' => ['nullable', 'integer'],
        ]);

        $showtimes = Showtime::with(['film', 'studio.cinema'])
            ->withCount('bookings')
            ->when($filters['tanggal'] ?? null, fn ($q, $d) => $q->whereDate('show_date', $d))
            ->when($filters['studio'] ?? null, fn ($q, $s) => $q->where('studio_id', $s))
            ->orderBy('show_date')
            ->orderBy('studio_id')
            ->orderBy('start_time')
            ->paginate(10)
            ->withQueryString();

        return view('admin.showtimes.index', [
            'showtimes' => $showtimes,
            'filters' => $filters,
            'studios' => Studio::with('cinema')->orderBy('cinema_id')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.showtimes.create', $this->formData(new Showtime));
    }

    public function store(ShowtimeRequest $request): RedirectResponse
    {
        $this->showtimes->create($request->showtimeData());

        return redirect()->route('admin.showtimes.index')->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(Showtime $showtime): View
    {
        return view('admin.showtimes.edit', $this->formData($showtime));
    }

    public function update(ShowtimeRequest $request, Showtime $showtime): RedirectResponse
    {
        $this->showtimes->update($showtime, $request->showtimeData());

        return redirect()->route('admin.showtimes.index')->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Showtime $showtime): RedirectResponse
    {
        $this->showtimes->delete($showtime);

        return redirect()->route('admin.showtimes.index')->with('success', 'Jadwal berhasil dihapus.');
    }

    private function formData(Showtime $showtime): array
    {
        return [
            'showtime' => $showtime,
            'films' => Film::orderBy('title')->get(),
            'studios' => Studio::with('cinema')->orderBy('cinema_id')->orderBy('name')->get(),
        ];
    }
}
