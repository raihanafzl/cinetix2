@props(['booking', 'seatCodes'])

@php
    $showtime = $booking->showtime;
    $film = $showtime->film;
@endphp

<div x-data="saveAsImage(@js('watched-'.$booking->booking_code.'.png'))" class="flex flex-col" data-watched="{{ $booking->booking_code }}">
    {{-- Area yang dirender html2canvas --}}
    <article x-ref="card" class="relative overflow-hidden rounded-xl bg-gray-900 text-white shadow-md">
        <div class="relative aspect-[2/3] w-full">
            @if ($film->poster_url)
                <img src="{{ $film->poster_url }}" alt="Poster {{ $film->title }}" crossorigin="anonymous"
                     class="absolute inset-0 h-full w-full object-cover">
            @else
                <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-indigo-700 via-purple-700 to-gray-900 p-4 text-center">
                    <span class="text-lg font-bold leading-tight">{{ $film->title }}</span>
                </div>
            @endif

            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent"></div>

            {{-- Stempel --}}
            <span class="absolute right-3 top-4 rotate-12 rounded-md border-2 border-red-500 bg-black/30 px-2 py-0.5 text-sm font-extrabold uppercase tracking-widest text-red-400">
                Watched
            </span>

            <div class="absolute inset-x-0 bottom-0 p-3">
                <h3 class="text-base font-bold leading-tight">{{ $film->title }}</h3>
                <p class="mt-1 text-xs text-gray-200">{{ $showtime->startsAt()->translatedFormat('j F Y') }} · {{ $showtime->startsAt()->format('H:i') }}</p>
                <p class="text-xs text-gray-300">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</p>
                <p class="mt-1 text-xs font-semibold">Kursi {{ $seatCodes->implode(', ') }}</p>
                <p class="mt-2 text-[10px] uppercase tracking-widest text-gray-400">CineTix · {{ $booking->booking_code }}</p>
            </div>
        </div>
    </article>

    <button type="button" @click="save" :disabled="saving" data-html2canvas-ignore
            class="mt-2 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50">
        <span x-show="!saving">Simpan sebagai gambar</span>
        <span x-show="saving" x-cloak>Menyimpan…</span>
    </button>
    <p x-show="error" x-text="error" x-cloak class="mt-1 text-xs text-red-600" role="alert"></p>
</div>
