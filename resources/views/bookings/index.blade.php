@php
    use App\Enums\BookingStatus;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Riwayat Pemesanan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            @if ($watched->isEmpty() && $transactions->total() === 0)
                <div class="rounded-lg bg-white p-8 text-center shadow-sm">
                    <p class="text-gray-600">Belum ada pemesanan.</p>
                    <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">Cari film sekarang</a>
                </div>
            @endif

            @if ($watched->isNotEmpty())
                <section aria-labelledby="watched-heading">
                    <h3 id="watched-heading" class="text-lg font-semibold text-gray-800">Koleksi Watched</h3>
                    <p class="text-sm text-gray-500">Film yang sudah Anda tonton. Simpan kartunya sebagai kenang-kenangan.</p>

                    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($watched as $booking)
                            <x-watched-card :booking="$booking" :seat-codes="$history->seatCodes($booking)" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($transactions->total() > 0)
                <section aria-labelledby="transactions-heading">
                    <h3 id="transactions-heading" class="text-lg font-semibold text-gray-800">Transaksi</h3>

                    <ul class="mt-4 space-y-3">
                        @foreach ($transactions as $booking)
                            @php
                                $showtime = $booking->showtime;
                                $status = $history->displayStatus($booking);
                                $effective = $history->effectiveStatus($booking);
                            @endphp
                            <li class="rounded-lg bg-white p-4 shadow-sm" data-booking="{{ $booking->booking_code }}">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-900">{{ $showtime->film->title }}</p>
                                        <p class="text-sm text-gray-600">
                                            {{ $showtime->startsAt()->translatedFormat('D, j M Y') }} · {{ $showtime->startsAt()->format('H:i') }}
                                            · {{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            Kursi {{ $history->seatCodes($booking)->implode(', ') ?: '–' }}
                                            · Rp{{ number_format($booking->total_price, 0, ',', '.') }}
                                        </p>
                                        <p class="mt-1 font-mono text-xs text-gray-400">{{ $booking->booking_code }}</p>
                                    </div>
                                    <x-booking-status-badge :status="$status" />
                                </div>

                                <div class="mt-3 flex flex-wrap gap-3 text-sm">
                                    <a href="{{ route('bookings.show', $booking) }}" class="text-gray-600 hover:underline">Detail</a>
                                    @if ($effective === BookingStatus::Paid)
                                        <a href="{{ route('tickets.show', $booking) }}" class="font-medium text-indigo-600 hover:underline">Lihat E-Ticket</a>
                                    @elseif ($effective === BookingStatus::Pending)
                                        <a href="{{ route('checkout.show', $booking) }}" class="font-medium text-amber-700 hover:underline">Lanjutkan Pembayaran</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4">{{ $transactions->links() }}</div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
