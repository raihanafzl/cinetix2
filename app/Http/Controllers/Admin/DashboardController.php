<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FilmStatus;
use App\Http\Controllers\Controller;
use App\Models\Cinema;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use App\Services\TransactionReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(TransactionReportService $reports): View
    {
        $today = now()->toDateString();

        return view('admin.dashboard', [
            'todaySales' => $reports->summary($reports->todayFilters()),
            'stats' => [
                'Film Sedang Tayang' => Film::where('status', FilmStatus::NowPlaying)->count(),
                'Film Segera Tayang' => Film::where('status', FilmStatus::Upcoming)->count(),
                'Bioskop' => Cinema::count(),
                'Studio' => Studio::count(),
                'Jadwal Hari Ini' => Showtime::whereDate('show_date', $today)->count(),
            ],
            'todayShowtimes' => Showtime::with(['film', 'studio.cinema'])
                ->whereDate('show_date', $today)
                ->orderBy('start_time')
                ->limit(10)
                ->get(),
        ]);
    }
}
