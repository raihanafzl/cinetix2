@php
    use App\Enums\FilmStatus;
    $isNowPlaying = $filters->tab === FilmStatus::NowPlaying;
    $selectClass = 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Film di CineTix</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Tab --}}
            <nav class="flex gap-2 border-b" aria-label="Kategori film">
                @foreach ([FilmStatus::NowPlaying, FilmStatus::Upcoming] as $tab)
                    <a href="{{ route('home', $tab === FilmStatus::NowPlaying ? array_filter(['q' => $filters->search]) : array_filter(['tab' => $tab->value, 'q' => $filters->search])) }}"
                       @class([
                           'px-4 py-2 -mb-px border-b-2 text-sm font-semibold',
                           'border-indigo-600 text-indigo-700' => $filters->tab === $tab,
                           'border-transparent text-gray-500 hover:text-gray-700' => $filters->tab !== $tab,
                       ])
                       @if ($filters->tab === $tab) aria-current="page" @endif>
                        {{ $tab->label() }}
                    </a>
                @endforeach
            </nav>

            {{-- Pencarian & filter --}}
            <form method="GET" action="{{ route('home') }}" class="bg-white rounded-lg shadow-sm p-4 space-y-4">
                @unless ($isNowPlaying)
                    <input type="hidden" name="tab" value="{{ $filters->tab->value }}">
                @endunless

                <div class="flex flex-col gap-3 md:flex-row md:items-end">
                    <div class="flex-1">
                        <x-input-label for="q" value="Cari judul" />
                        <x-text-input id="q" type="search" name="q" :value="$filters->search" placeholder="Contoh: Mudik" class="mt-1 block w-full" />
                    </div>

                    @if ($isNowPlaying)
                        <div>
                            <x-input-label for="cabang" value="Cabang" />
                            <select id="cabang" name="cabang" class="mt-1 block w-full {{ $selectClass }}">
                                <option value="">Semua cabang</option>
                                @foreach ($cinemas as $cinema)
                                    <option value="{{ $cinema->id }}" @selected($filters->cinemaId === $cinema->id)>{{ $cinema->city }} – {{ $cinema->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="tanggal" value="Tanggal" />
                            <select id="tanggal" name="tanggal" class="mt-1 block w-full {{ $selectClass }}">
                                <option value="">Semua tanggal</option>
                                @foreach ($dates as $date)
                                    <option value="{{ $date->toDateString() }}" @selected($filters->date?->isSameDay($date))>
                                        {{ $date->isToday() ? 'Hari ini' : $date->translatedFormat('D, j M') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="tipe" value="Tipe studio" />
                            <select id="tipe" name="tipe" class="mt-1 block w-full {{ $selectClass }}">
                                <option value="">Semua tipe</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected($filters->type === $type)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <x-primary-button>Terapkan</x-primary-button>
                        @if ($filters->search || $filters->hasScheduleFilters())
                            <a href="{{ route('home', $isNowPlaying ? [] : ['tab' => $filters->tab->value]) }}"
                               class="inline-flex items-center px-3 text-sm text-gray-600 hover:underline">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Daftar film --}}
            @if ($films->isEmpty())
                <div class="bg-white rounded-lg shadow-sm p-8 text-center text-gray-600">
                    <p class="font-semibold">Film tidak ditemukan.</p>
                    <p class="mt-1 text-sm">Coba ubah kata kunci atau filter yang dipilih.</p>
                </div>
            @else
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                    @foreach ($films as $film)
                        <x-film-card :film="$film"
                                     :href="route('films.show', array_merge(['film' => $film], $filters->query(['tab' => null, 'q' => null])))" />
                    @endforeach
                </div>

                {{ $films->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
