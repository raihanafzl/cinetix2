<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TransactionReportRequest;
use App\Models\Cinema;
use App\Services\TransactionReportService;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private TransactionReportService $reports)
    {
    }

    public function index(TransactionReportRequest $request): View
    {
        $input = $request->validated();

        $filters = $this->reports->filters(
            $input['dari'] ?? null,
            $input['sampai'] ?? null,
            isset($input['bioskop']) ? (int) $input['bioskop'] : null,
            isset($input['status']) ? BookingStatus::from($input['status']) : null,
            $input['cari'] ?? null,
        );

        return view('admin.transactions.index', [
            'filters' => $filters,
            'summary' => $this->reports->summary($filters),
            'perCinema' => $this->reports->perCinema($filters),
            'transactions' => $this->reports->transactions($filters),
            'cinemas' => Cinema::orderBy('name')->get(['id', 'name']),
            'statuses' => BookingStatus::cases(),
        ]);
    }
}
