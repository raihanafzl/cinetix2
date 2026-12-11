@php
    use App\Enums\BookingStatus;

    $rupiah = fn (int $v) => 'Rp'.number_format($v, 0, ',', '.');
    $badge = [
        BookingStatus::Paid->value => 'bg-green-100 text-green-800',
        BookingStatus::Pending->value => 'bg-amber-100 text-amber-800',
        BookingStatus::Cancelled->value => 'bg-gray-200 text-gray-700',
        BookingStatus::Expired->value => 'bg-red-100 text-red-800',
    ];
    $isFiltered = request()->hasAny(['dari', 'sampai', 'bioskop', 'status', 'cari']);
@endphp

<x-admin-layout title="Rekap Transaksi">
    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.transactions.index') }}"
          class="bg-white shadow-sm rounded-lg p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
        <div>
            <x-input-label for="dari" value="Dari tanggal" />
            <x-text-input id="dari" type="date" name="dari" class="mt-1 block w-full"
                          :value="old('dari', $filters['from']->toDateString())" />
            <x-input-error :messages="$errors->get('dari')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="sampai" value="Sampai tanggal" />
            <x-text-input id="sampai" type="date" name="sampai" class="mt-1 block w-full"
                          :value="old('sampai', $filters['to']->toDateString())" />
            <x-input-error :messages="$errors->get('sampai')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="bioskop" value="Bioskop" />
            <select id="bioskop" name="bioskop" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">Semua bioskop</option>
                @foreach ($cinemas as $cinema)
                    <option value="{{ $cinema->id }}" @selected($filters['cinema_id'] === $cinema->id)>{{ $cinema->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('bioskop')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-1" />
        </div>
        <div>
            <x-input-label for="cari" value="Cari" />
            <x-text-input id="cari" type="search" name="cari" class="mt-1 block w-full"
                          :value="old('cari', $filters['search'])" placeholder="Kode, nama, atau email" />
            <x-input-error :messages="$errors->get('cari')" class="mt-1" />
        </div>
        <div class="flex items-center gap-3">
            <x-primary-button class="justify-center">Terapkan</x-primary-button>
            @if ($isFiltered)
                <a href="{{ route('admin.transactions.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
            @endif
        </div>
    </form>

    <p class="text-sm text-gray-600">
        Periode {{ $filters['from']->translatedFormat('j F Y') }} – {{ $filters['to']->translatedFormat('j F Y') }}
    </p>

    {{-- Ringkasan --}}
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-5" data-summary>
        <div class="bg-white shadow-sm rounded-lg p-4 col-span-2 lg:col-span-1">
            <dt class="text-sm text-gray-500">Pendapatan</dt>
            <dd class="mt-1 text-2xl font-semibold text-gray-900" data-stat="pendapatan">{{ $rupiah($summary['revenue']) }}</dd>
        </div>
        <div class="bg-white shadow-sm rounded-lg p-4">
            <dt class="text-sm text-gray-500">Transaksi Lunas</dt>
            <dd class="mt-1 text-2xl font-semibold text-gray-900" data-stat="lunas">{{ $summary['paid'] }}</dd>
        </div>
        <div class="bg-white shadow-sm rounded-lg p-4">
            <dt class="text-sm text-gray-500">Tiket Terjual</dt>
            <dd class="mt-1 text-2xl font-semibold text-gray-900" data-stat="tiket">{{ $summary['tickets'] }}</dd>
        </div>
        <div class="bg-white shadow-sm rounded-lg p-4">
            <dt class="text-sm text-gray-500">Menunggu Pembayaran</dt>
            <dd class="mt-1 text-2xl font-semibold text-gray-900" data-stat="menunggu">{{ $summary['pending'] }}</dd>
        </div>
        <div class="bg-white shadow-sm rounded-lg p-4">
            <dt class="text-sm text-gray-500">Dibatalkan / Kedaluwarsa</dt>
            <dd class="mt-1 text-2xl font-semibold text-gray-900" data-stat="batal">{{ $summary['failed'] }}</dd>
        </div>
    </dl>

    {{-- Per bioskop --}}
    <section class="bg-white shadow-sm rounded-lg" aria-labelledby="judul-per-bioskop">
        <h3 id="judul-per-bioskop" class="px-6 py-4 border-b font-semibold text-gray-800">Pendapatan per Bioskop</h3>
        @if ($perCinema->isEmpty())
            <p class="px-6 py-4 text-sm text-gray-500">Belum ada transaksi lunas pada periode ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-2">Bioskop</th>
                            <th class="px-6 py-2 text-right">Transaksi Lunas</th>
                            <th class="px-6 py-2 text-right">Tiket</th>
                            <th class="px-6 py-2 text-right">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($perCinema as $row)
                            <tr data-cinema="{{ $row->cinema_id }}">
                                <td class="px-6 py-2">{{ $row->cinema_name }}</td>
                                <td class="px-6 py-2 text-right tabular-nums">{{ $row->paid }}</td>
                                <td class="px-6 py-2 text-right tabular-nums">{{ $row->tickets }}</td>
                                <td class="px-6 py-2 text-right tabular-nums font-medium">{{ $rupiah($row->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Daftar transaksi --}}
    <section class="bg-white shadow-sm rounded-lg" aria-labelledby="judul-transaksi">
        <h3 id="judul-transaksi" class="px-6 py-4 border-b font-semibold text-gray-800">
            Daftar Transaksi <span class="font-normal text-gray-500">({{ $transactions->total() }})</span>
        </h3>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pemesan</th>
                        <th class="px-4 py-3">Film &amp; Jadwal</th>
                        <th class="px-4 py-3">Bioskop · Studio</th>
                        <th class="px-4 py-3 text-right">Kursi</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($transactions as $booking)
                        @php
                            $showtime = $booking->showtime;
                            $status = $booking->effectiveStatus();
                            $method = $booking->payment?->method
                                ? str_replace('_', ' ', $booking->payment->method)
                                : $booking->payment?->channel?->label();
                        @endphp
                        <tr data-booking="{{ $booking->booking_code }}">
                            <td class="px-4 py-2 font-mono whitespace-nowrap">
                                @if ($status === BookingStatus::Paid)
                                    <a href="{{ route('admin.tickets.index', ['kode' => $booking->booking_code]) }}" class="text-indigo-600 hover:underline">{{ $booking->booking_code }}</a>
                                @else
                                    {{ $booking->booking_code }}
                                @endif
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $booking->created_at->translatedFormat('j M Y H:i') }}</td>
                            <td class="px-4 py-2 min-w-[11rem]">
                                <div class="font-medium text-gray-900">{{ $booking->user->name }}</div>
                                <div class="text-xs text-gray-500">{{ $booking->user->email }}</div>
                            </td>
                            <td class="px-4 py-2 min-w-[12rem]">
                                <div class="font-medium text-gray-900">{{ $showtime->film->title }}</div>
                                <div class="text-xs text-gray-500">{{ $showtime->startsAt()->translatedFormat('D, j M Y') }} · {{ $showtime->startsAt()->format('H:i') }}</div>
                            </td>
                            <td class="px-4 py-2 min-w-[11rem]">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ $booking->booking_seats_count }}</td>
                            <td class="px-4 py-2 text-right tabular-nums whitespace-nowrap">{{ $rupiah($booking->total_price) }}</td>
                            <td class="px-4 py-2 capitalize">{{ $method ?? '–' }}</td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $badge[$status->value] }}" data-status="{{ $status->value }}">{{ $status->label() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-6 text-center text-gray-500">Tidak ada transaksi yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="px-4 py-3 border-t">{{ $transactions->links() }}</div>
        @endif
    </section>
</x-admin-layout>
