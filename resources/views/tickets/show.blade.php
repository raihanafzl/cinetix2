@php
    $studio = $showtime->studio;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between print:hidden">
            <a href="{{ route('bookings.show', $booking) }}" class="text-sm text-indigo-600 hover:underline">&larr; Detail pesanan</a>
            <button type="button" onclick="window.print()"
                    class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cetak
            </button>
        </div>
    </x-slot>

    <div class="py-8 print:py-0">
        <div class="max-w-md mx-auto px-4 print:px-0">
            <article class="overflow-hidden rounded-2xl bg-white shadow-md print:shadow-none print:border print:border-gray-300"
                     aria-label="E-ticket {{ $booking->booking_code }}">
                {{-- Kepala tiket --}}
                <header class="bg-indigo-700 px-6 py-4 text-white">
                    <p class="text-xs uppercase tracking-widest text-indigo-200">E-Ticket CineTix</p>
                    <h1 class="mt-1 text-xl font-bold leading-tight">{{ $showtime->film->title }}</h1>
                    <p class="text-sm text-indigo-100">{{ $showtime->film->genre }} · {{ $showtime->film->duration_min }} menit · {{ $showtime->film->rating }}</p>
                </header>

                {{-- QR --}}
                <div class="flex flex-col items-center px-6 pt-6">
                    <div class="rounded-lg border border-gray-200 p-2 [&>svg]:h-auto [&>svg]:w-48" data-qr>
                        {!! $qrSvg !!}
                    </div>
                    <p class="mt-3 text-xs text-gray-500">Kode booking</p>
                    <p class="font-mono text-2xl font-bold tracking-widest text-gray-900">{{ $booking->booking_code }}</p>

                    @if ($booking->checked_in_at)
                        <p class="mt-2 rounded-full bg-gray-200 px-3 py-1 text-xs font-semibold text-gray-700">
                            Sudah digunakan {{ $booking->checked_in_at->translatedFormat('j M Y H:i') }}
                        </p>
                    @else
                        <p class="mt-2 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">Lunas · Siap digunakan</p>
                    @endif
                </div>

                {{-- Sobekan --}}
                <div class="relative my-5 border-t-2 border-dashed border-gray-200">
                    <span class="absolute -left-3 -top-3 h-6 w-6 rounded-full bg-gray-100 print:hidden"></span>
                    <span class="absolute -right-3 -top-3 h-6 w-6 rounded-full bg-gray-100 print:hidden"></span>
                </div>

                {{-- Detail --}}
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 px-6 pb-6 text-sm">
                    <div class="col-span-2">
                        <dt class="text-xs text-gray-500">Bioskop</dt>
                        <dd class="font-semibold text-gray-900">{{ $studio->cinema->name }}</dd>
                        <dd class="text-xs text-gray-500">{{ $studio->cinema->address }}, {{ $studio->cinema->city }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Tanggal</dt>
                        <dd class="font-semibold text-gray-900">{{ $showtime->startsAt()->translatedFormat('D, j M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Jam</dt>
                        <dd class="font-semibold text-gray-900">{{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Studio</dt>
                        <dd class="font-semibold text-gray-900">{{ $studio->name }} ({{ $studio->type->label() }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Kursi ({{ $seatCodes->count() }})</dt>
                        <dd class="font-semibold text-gray-900">{{ $seatCodes->implode(', ') }}</dd>
                    </div>
                    <div class="col-span-2 border-t pt-3 flex justify-between">
                        <dt class="text-xs text-gray-500">Total dibayar</dt>
                        <dd class="font-semibold text-gray-900">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <footer class="bg-gray-50 px-6 py-3 text-center text-xs text-gray-500">
                    Tunjukkan QR Code ini kepada petugas di pintu masuk studio.
                </footer>
            </article>
        </div>
    </div>
</x-app-layout>
