@php
    $rupiah = fn (int $v) => 'Rp'.number_format($v, 0, ',', '.');
    $studio = $showtime->studio;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Checkout</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            {{-- Countdown: hanya tampilan. Batas waktu ditegakkan server lewat bookings.expires_at. --}}
            <div x-data="{
                    deadline: {{ $booking->expires_at->getTimestampMs() }},
                    left: {{ $secondsLeft }},
                    reloaded: false,
                    tick() {
                        this.left = Math.max(0, Math.floor((this.deadline - Date.now()) / 1000));
                        if (this.left === 0 && ! this.reloaded) {
                            this.reloaded = true;
                            setTimeout(() => window.location.reload(), 1500);
                        }
                    },
                    get label() {
                        return String(Math.floor(this.left / 60)).padStart(2, '0') + ':' + String(this.left % 60).padStart(2, '0');
                    },
                 }"
                 x-init="tick(); setInterval(() => tick(), 1000)"
                 :class="left <= 120 ? 'bg-red-50 border-red-200 text-red-900' : 'bg-amber-50 border-amber-200 text-amber-900'"
                 class="rounded-lg border bg-amber-50 border-amber-200 text-amber-900 p-4 flex items-center justify-between gap-4"
                 role="timer" aria-live="polite">
                <div class="text-sm">
                    <p class="font-semibold">Selesaikan pembayaran sebelum {{ $booking->expires_at->format('H:i') }}</p>
                    <p x-show="left > 0">Kursi Anda ditahan sementara. Setelah waktu habis, kursi akan dilepas.</p>
                    <p x-show="left === 0" x-cloak>Waktu habis. Memuat ulang halaman…</p>
                </div>
                <div class="text-right">
                    <p class="text-xs">Sisa waktu</p>
                    <p class="font-mono text-3xl font-bold tabular-nums" x-text="label" data-countdown>{{ sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</p>
                </div>
            </div>

            {{-- Ringkasan --}}
            <section class="bg-white rounded-lg shadow-sm p-6" aria-labelledby="judul-ringkasan">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h3 id="judul-ringkasan" class="text-lg font-semibold text-gray-900">Ringkasan Pemesanan</h3>
                    <p class="text-sm text-gray-500">Kode: <span class="font-mono font-semibold text-gray-900">{{ $booking->booking_code }}</span></p>
                </div>

                <dl class="mt-4 divide-y text-sm">
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-gray-500">Film</dt>
                        <dd class="text-right font-medium text-gray-900">{{ $showtime->film->title }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-gray-500">Bioskop</dt>
                        <dd class="text-right font-medium text-gray-900">{{ $studio->cinema->name }}, {{ $studio->cinema->city }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-gray-500">Studio</dt>
                        <dd class="text-right font-medium text-gray-900">{{ $studio->name }} ({{ $studio->type->label() }})</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-gray-500">Tanggal</dt>
                        <dd class="text-right font-medium text-gray-900">{{ $showtime->startsAt()->translatedFormat('l, j F Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-gray-500">Jam</dt>
                        <dd class="text-right font-medium text-gray-900">{{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-gray-500">Kursi</dt>
                        <dd class="text-right font-medium text-gray-900">{{ $seatCodes->implode(', ') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-gray-500">Harga</dt>
                        <dd class="text-right text-gray-900">
                            {{ $seatCodes->count() }} × {{ $rupiah($pricePerSeat) }}
                            <span class="text-gray-500">({{ $showtime->isWeekend() ? 'weekend' : 'weekday' }})</span>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 pt-3">
                        <dt class="font-semibold text-gray-900">Total</dt>
                        <dd class="text-right text-xl font-bold text-gray-900">{{ $rupiah($booking->total_price) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="bg-white rounded-lg shadow-sm p-6 space-y-4"
                     x-data="{
                        channel: @js($booking->payment?->channel?->value),
                        loading: false,
                        error: '',
                        async pay() {
                            this.error = '';
                            if (! this.channel) {
                                this.error = 'Pilih metode pembayaran terlebih dahulu.';
                                return;
                            }
                            if (typeof window.snap === 'undefined') {
                                this.error = 'Layanan pembayaran belum termuat. Periksa koneksi lalu muat ulang halaman.';
                                return;
                            }
                            this.loading = true;
                            try {
                                const res = await fetch(@js(route('payments.token', $booking)), {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    },
                                    body: JSON.stringify({ channel: this.channel }),
                                });
                                const data = await res.json();
                                if (! res.ok) {
                                    this.error = data.message || 'Gagal memulai pembayaran.';
                                    return;
                                }
                                window.snap.pay(data.token, {
                                    onSuccess: () => window.location.href = data.redirect,
                                    onPending: () => window.location.href = data.redirect,
                                    onError: () => this.error = 'Pembayaran gagal. Silakan coba lagi.',
                                    onClose: () => {},
                                });
                            } catch (e) {
                                this.error = 'Gagal menghubungi server. Silakan coba lagi.';
                            } finally {
                                this.loading = false;
                            }
                        },
                     }">
                <fieldset>
                    <legend class="text-lg font-semibold text-gray-900">Metode Pembayaran</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2" data-payment-channels>
                        @foreach (\App\Enums\PaymentChannel::cases() as $option)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition"
                                   :class="channel === @js($option->value) ? 'border-indigo-600 bg-indigo-50 ring-1 ring-indigo-600' : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" name="channel" value="{{ $option->value }}" x-model="channel"
                                       class="mt-1 border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span>
                                    <span class="block font-semibold text-gray-900">{{ $option->label() }}</span>
                                    <span class="block text-sm text-gray-600">{{ $option->description() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-gray-600">Pembayaran diproses aman oleh Midtrans (mode sandbox).</p>
                    <x-primary-button type="button" id="tombol-bayar" class="justify-center disabled:opacity-50"
                                      x-on:click="pay()" x-bind:disabled="loading || ! channel">
                        <span x-show="! loading">Bayar Sekarang</span>
                        <span x-show="loading" x-cloak>Memproses…</span>
                    </x-primary-button>
                </div>
                <p x-show="error" x-text="error" x-cloak class="text-sm text-red-600" role="alert"></p>
            </section>

            <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
        </div>
    </div>
</x-app-layout>
