@php
    $tones = [
        'success' => 'border-green-300 bg-green-50 text-green-900',
        'warning' => 'border-amber-300 bg-amber-50 text-amber-900',
        'danger' => 'border-red-300 bg-red-50 text-red-900',
    ];
    $badges = [
        'success' => 'bg-green-600',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-red-600',
    ];
@endphp

<x-admin-layout title="Validasi Tiket">
    <form method="GET" action="{{ route('admin.tickets.index') }}" class="bg-white shadow-sm rounded-lg p-4 flex flex-col gap-3 sm:flex-row sm:items-end">
        <div class="flex-1">
            <x-input-label for="kode" value="Kode booking" />
            <x-text-input id="kode" name="kode" class="mt-1 block w-full font-mono uppercase tracking-wider"
                          :value="old('kode', $code)" placeholder="CTX-XXXXXXXX" autofocus autocomplete="off" required />
            <x-input-error :messages="$errors->get('kode')" class="mt-2" />
        </div>
        <x-primary-button class="justify-center">Periksa</x-primary-button>
    </form>

    @if ($result)
        <section class="rounded-lg border-2 p-5 {{ $tones[$result->tone()] }}" aria-live="polite" data-status="{{ $result->status }}">
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-md px-3 py-1 text-sm font-bold text-white {{ $badges[$result->tone()] }}">{{ $result->label() }}</span>
                <p class="text-sm">{{ $result->message }}</p>
            </div>

            @if ($booking = $result->booking)
                @php $showtime = $booking->showtime; @endphp
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <dt class="text-xs opacity-70">Kode</dt>
                        <dd class="font-mono font-semibold">{{ $booking->booking_code }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs opacity-70">Pemesan</dt>
                        <dd class="font-semibold">{{ $booking->user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs opacity-70">Film</dt>
                        <dd class="font-semibold">{{ $showtime->film->title }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs opacity-70">Jadwal</dt>
                        <dd class="font-semibold">{{ $showtime->startsAt()->translatedFormat('D, j M Y') }} · {{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs opacity-70">Bioskop · Studio</dt>
                        <dd class="font-semibold">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }} ({{ $showtime->studio->type->label() }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs opacity-70">Kursi</dt>
                        <dd class="font-semibold">
                            {{ $booking->bookingSeats->isEmpty() ? '–' : $booking->bookingSeats->map(fn ($bs) => $bs->seat->code)->sort(SORT_NATURAL)->implode(', ') }}
                        </dd>
                    </div>
                </dl>

                @if ($result->isValid())
                    <form method="POST" action="{{ route('admin.tickets.checkin', $booking) }}" class="mt-5"
                          onsubmit="return confirm('Tandai tiket {{ $booking->booking_code }} sudah masuk? Tiket tidak bisa dipakai lagi.')">
                        @csrf
                        <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">
                            Tandai Masuk
                        </button>
                    </form>
                @endif
            @endif
        </section>
    @endif
</x-admin-layout>
