@php
    use App\Enums\FilmStatus;
    $selectClass = 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm';
    $rupiah = fn (int $v) => 'Rp'.number_format($v, 0, ',', '.');
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('home', $film->status === FilmStatus::Upcoming ? ['tab' => 'upcoming'] : []) }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar film</a>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Info film --}}
            <section class="bg-white rounded-lg shadow-sm p-6 flex flex-col gap-6 sm:flex-row">
                <div class="w-40 shrink-0 self-center sm:self-start">
                    <div class="aspect-[2/3] bg-gray-200 rounded overflow-hidden">
                        @if ($film->poster_url)
                            <img src="{{ $film->poster_url }}" alt="Poster {{ $film->title }}" class="h-full w-full object-cover">
                        @else
                            <div class="h-full w-full flex items-center justify-center p-3 text-center text-sm font-semibold text-gray-500">{{ $film->title }}</div>
                        @endif
                    </div>
                </div>
                <div class="min-w-0">
                    <span @class([
                        'inline-block rounded-full px-2 py-0.5 text-xs font-semibold',
                        'bg-green-100 text-green-800' => $film->status === FilmStatus::NowPlaying,
                        'bg-amber-100 text-amber-800' => $film->status === FilmStatus::Upcoming,
                    ])>{{ $film->status->label() }}</span>
                    <h1 class="mt-2 text-2xl font-bold text-gray-900">{{ $film->title }}</h1>
                    <dl class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-600">
                        <div><dt class="sr-only">Genre</dt><dd>{{ $film->genre }}</dd></div>
                        <div><dt class="sr-only">Durasi</dt><dd>{{ $film->duration_min }} menit</dd></div>
                        <div><dt class="sr-only">Rating usia</dt><dd><span class="rounded border border-gray-300 px-1">{{ $film->rating }}</span></dd></div>
                        <div><dt class="inline">Rilis:</dt> <dd class="inline">{{ $film->release_date->translatedFormat('j F Y') }}</dd></div>
                    </dl>
                    <p class="mt-4 text-gray-700 leading-relaxed">{{ $film->synopsis }}</p>
                </div>
            </section>

            {{-- Jadwal --}}
            <section class="bg-white rounded-lg shadow-sm p-6 space-y-5" aria-labelledby="judul-jadwal">
                <h2 id="judul-jadwal" class="text-lg font-semibold text-gray-900">Jadwal Tayang</h2>

                @if ($film->status === FilmStatus::Upcoming)
                    <p class="text-gray-600">Segera tayang mulai {{ $film->release_date->translatedFormat('j F Y') }}. Jadwal akan diumumkan kemudian.</p>
                @else
                    <form method="GET" action="{{ route('films.show', $film) }}" class="flex flex-wrap items-end gap-3">
                        @if ($selectedDate)
                            <input type="hidden" name="tanggal" value="{{ $selectedDate->toDateString() }}">
                        @endif
                        <div>
                            <x-input-label for="cabang" value="Cabang" />
                            <select id="cabang" name="cabang" class="mt-1 {{ $selectClass }}">
                                <option value="">Semua cabang</option>
                                @foreach ($cinemas as $cinema)
                                    <option value="{{ $cinema->id }}" @selected($filters->cinemaId === $cinema->id)>{{ $cinema->city }} – {{ $cinema->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="tipe" value="Tipe studio" />
                            <select id="tipe" name="tipe" class="mt-1 {{ $selectClass }}">
                                <option value="">Semua tipe</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected($filters->type === $type)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-secondary-button type="submit">Terapkan</x-secondary-button>
                    </form>

                    @if ($dates->isEmpty())
                        <p class="text-gray-600">Tidak ada jadwal yang sesuai dalam 7 hari ke depan.</p>
                    @else
                        {{-- Pilihan tanggal --}}
                        <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Pilih tanggal">
                            @foreach ($dates as $date)
                                @php $active = $selectedDate && $date->isSameDay($selectedDate); @endphp
                                <a href="{{ route('films.show', array_merge(['film' => $film], $filters->query(['tab' => null, 'q' => null, 'tanggal' => $date->toDateString()]))) }}"
                                   @class([
                                       'shrink-0 rounded-md border px-3 py-2 text-center text-sm',
                                       'border-indigo-600 bg-indigo-600 text-white' => $active,
                                       'border-gray-300 text-gray-700 hover:border-indigo-400' => ! $active,
                                   ])
                                   @if ($active) aria-current="date" @endif>
                                    <span class="block text-xs">{{ $date->isToday() ? 'Hari ini' : $date->translatedFormat('D') }}</span>
                                    <span class="block font-semibold">{{ $date->translatedFormat('j M') }}</span>
                                </a>
                            @endforeach
                        </nav>

                        {{-- Jadwal per cabang --}}
                        <div class="space-y-4">
                            @foreach ($schedule as $group)
                                <div class="border rounded-lg p-4" data-cabang="{{ $group['cinema']->id }}">
                                    <h3 class="font-semibold text-gray-900">{{ $group['cinema']->name }}</h3>
                                    <p class="text-xs text-gray-500">{{ $group['cinema']->city }} · {{ $group['cinema']->address }}</p>

                                    <ul class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($group['showtimes'] as $showtime)
                                            <li>
                                                <a href="{{ route('seats.show', $showtime) }}"
                                                   class="block rounded-md border border-gray-300 px-3 py-2 text-sm hover:border-indigo-500 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                                   aria-label="Pilih kursi {{ $showtime->startsAt()->format('H:i') }} di {{ $showtime->studio->name }}">
                                                    <span class="block font-semibold text-gray-900">{{ $showtime->startsAt()->format('H:i') }}</span>
                                                    <span class="block text-xs text-gray-500">s.d. {{ $showtime->endsAt()->format('H:i') }}</span>
                                                    <span class="block text-xs text-gray-600">{{ $showtime->studio->name }} · {{ $showtime->studio->type->label() }}</span>
                                                    <span class="block text-xs font-medium text-indigo-700">{{ $rupiah($showtime->price()) }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
