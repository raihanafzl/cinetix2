@php
    use App\Enums\BookingStatus;
    $showtime = $booking->showtime;
    $isActiveHold = $booking->status === BookingStatus::Pending && $booking->expires_at?->isFuture();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Pemesanan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <section class="bg-white rounded-lg shadow-sm p-6 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs text-gray-500">Kode pemesanan</p>
                        <p class="text-lg font-mono font-bold tracking-wider text-gray-900">{{ $booking->booking_code }}</p>
                    </div>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-amber-100 text-amber-800' => $booking->status === BookingStatus::Pending,
                        'bg-green-100 text-green-800' => $booking->status === BookingStatus::Paid,
                        'bg-gray-100 text-gray-700' => in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Expired], true),
                    ])>{{ $booking->status->label() }}</span>
                </div>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-500">Film</dt>
                        <dd class="font-medium text-gray-900">{{ $showtime->film->title }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Bioskop</dt>
                        <dd class="font-medium text-gray-900">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Jadwal</dt>
                        <dd class="font-medium text-gray-900">{{ $showtime->startsAt()->translatedFormat('l, j F Y') }} · {{ $showtime->startsAt()->format('H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Kursi ({{ $seatCodes->count() }})</dt>
                        <dd class="font-medium text-gray-900">{{ $seatCodes->isEmpty() ? '–' : $seatCodes->implode(', ') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Total</dt>
                        <dd class="text-lg font-bold text-gray-900">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                @if ($isActiveHold)
                    {{-- Hitung mundur hanya tampilan; batas waktu ditegakkan server lewat expires_at. --}}
                    <div class="rounded-md bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900"
                         x-data="{
                            deadline: {{ $booking->expires_at->getTimestampMs() }},
                            left: 0,
                            tick() { this.left = Math.max(0, Math.floor((this.deadline - Date.now()) / 1000)) },
                            get label() { return String(Math.floor(this.left / 60)).padStart(2, '0') + ':' + String(this.left % 60).padStart(2, '0') },
                         }"
                         x-init="tick(); setInterval(() => tick(), 1000)">
                        <p>
                            Selesaikan pembayaran sebelum
                            <strong>{{ $booking->expires_at->format('H:i') }}</strong>
                            @php $secondsLeft = max(0, (int) now()->diffInSeconds($booking->expires_at)); @endphp
                            (<span class="font-mono font-semibold" x-text="label">{{ sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</span> lagi).
                        </p>
                        <p class="mt-1" x-show="left === 0" x-cloak>Waktu habis. Kursi akan dilepas dan pemesanan menjadi kedaluwarsa.</p>
                        @if ($booking->payment?->snap_token)
                            <p class="mt-2">Menunggu konfirmasi pembayaran dari Midtrans. Status akan diperbarui otomatis; muat ulang halaman ini beberapa saat lagi.</p>
                        @endif
                        <a href="{{ route('checkout.show', $booking) }}" class="mt-2 inline-block font-semibold text-indigo-700 hover:underline">
                            {{ $booking->payment?->snap_token ? 'Kembali ke checkout' : 'Lanjut ke checkout' }} &rarr;
                        </a>
                    </div>
                @elseif ($booking->status === BookingStatus::Paid)
                    <div class="rounded-md bg-green-50 border border-green-200 p-4 text-sm text-green-900">
                        Pembayaran berhasil{{ $booking->paid_at ? ' pada '.$booking->paid_at->translatedFormat('j F Y H:i') : '' }}
                        @if ($booking->payment?->method)
                            via {{ str_replace('_', ' ', $booking->payment->method) }}
                        @endif.
                        <a href="{{ route('tickets.show', $booking) }}"
                           class="mt-3 inline-flex items-center rounded-md bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-800">
                            Lihat E-Ticket
                        </a>
                    </div>
                @elseif ($booking->status === BookingStatus::Pending || $booking->status === BookingStatus::Expired)
                    <div class="rounded-md bg-gray-50 border border-gray-200 p-4 text-sm text-gray-700">
                        Batas waktu pembayaran sudah lewat. Silakan <a href="{{ route('films.show', $showtime->film) }}" class="text-indigo-600 hover:underline">pesan ulang</a>.
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
