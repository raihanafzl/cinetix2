<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Beranda') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold">Selamat datang di CineTix</h3>
                    <p class="mt-2 text-gray-600">
                        @auth
                            Halo, {{ Auth::user()->name }}! Katalog film dan jadwal tayang akan segera hadir di sini.
                        @else
                            Pesan tiket bioskop dengan mudah. Silakan masuk atau daftar untuk mulai memesan.
                        @endauth
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
