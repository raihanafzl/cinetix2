@props(['film', 'href'])

<a href="{{ $href }}" class="group block bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <div class="aspect-[2/3] bg-gray-200">
        @if ($film->poster_url)
            <img src="{{ $film->poster_url }}" alt="Poster {{ $film->title }}" class="h-full w-full object-cover" loading="lazy">
        @else
            <div class="h-full w-full flex items-center justify-center p-4 text-center text-sm font-semibold text-gray-500">
                {{ $film->title }}
            </div>
        @endif
    </div>
    <div class="p-3">
        <h3 class="font-semibold text-gray-900 leading-snug group-hover:text-indigo-700">{{ $film->title }}</h3>
        <p class="mt-1 text-xs text-gray-500">
            {{ $film->genre }} · {{ $film->duration_min }} menit ·
            <span class="inline-block rounded border border-gray-300 px-1">{{ $film->rating }}</span>
        </p>
        @if ($film->status === \App\Enums\FilmStatus::Upcoming)
            <p class="mt-1 text-xs font-medium text-amber-700">Tayang {{ $film->release_date->translatedFormat('j F Y') }}</p>
        @endif
    </div>
</a>
