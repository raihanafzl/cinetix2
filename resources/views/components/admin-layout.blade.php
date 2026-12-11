@props(['title'])

@php
    $menu = [
        'admin.dashboard' => ['Dashboard', 'admin.dashboard'],
        'admin.films.index' => ['Film', 'admin.films.*'],
        'admin.cinemas.index' => ['Bioskop', 'admin.cinemas.*'],
        'admin.studios.index' => ['Studio', 'admin.studios.*'],
        'admin.showtimes.index' => ['Jadwal', 'admin.showtimes.*'],
        'admin.transactions.index' => ['Transaksi', 'admin.transactions.*'],
        'admin.tickets.index' => ['Validasi Tiket', 'admin.tickets.*'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $title }}</h2>

            <nav class="flex flex-wrap gap-2 text-sm" aria-label="Menu admin">
                @foreach ($menu as $route => [$label, $pattern])
                    <a href="{{ route($route) }}"
                       @class([
                           'px-3 py-1.5 rounded-md font-medium',
                           'bg-gray-800 text-white' => request()->routeIs($pattern),
                           'text-gray-600 hover:bg-gray-200' => ! request()->routeIs($pattern),
                       ])>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </div>
</x-app-layout>
