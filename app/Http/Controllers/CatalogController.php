<?php

namespace App\Http\Controllers;

use App\Enums\FilmStatus;
use App\Enums\StudioType;
use App\Models\Cinema;
use App\Models\Film;
use App\Services\CatalogFilters;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private CatalogService $catalog)
    {
    }

    public function index(Request $request): View
    {
        $filters = CatalogFilters::fromRequest($request);

        return view('catalog.index', [
            'filters' => $filters,
            'films' => $this->catalog->films($filters),
            'cinemas' => Cinema::orderBy('city')->orderBy('name')->get(),
            'types' => StudioType::cases(),
            'dates' => CatalogFilters::selectableDates(),
        ]);
    }

    public function show(Request $request, Film $film): View
    {
        $filters = CatalogFilters::fromRequest($request);

        $dates = collect();
        $selectedDate = null;
        $schedule = collect();

        if ($film->status === FilmStatus::NowPlaying) {
            $dates = $this->catalog->availableDates($film, $filters);

            // Tanggal terpilih harus punya jadwal; jika tidak, pakai tanggal terdekat.
            $selectedDate = $dates->first(fn ($d) => $filters->date && $d->isSameDay($filters->date))
                ?? $dates->first();

            if ($selectedDate) {
                $schedule = $this->catalog->scheduleForDate($film, $selectedDate, $filters);
            }
        }

        return view('catalog.show', [
            'film' => $film,
            'filters' => $filters,
            'dates' => $dates,
            'selectedDate' => $selectedDate,
            'schedule' => $schedule,
            'cinemas' => Cinema::orderBy('city')->orderBy('name')->get(),
            'types' => StudioType::cases(),
        ]);
    }
}
