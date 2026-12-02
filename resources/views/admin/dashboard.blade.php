<x-admin-layout title="Dashboard Admin">
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($stats as $label => $value)
            <div class="bg-white shadow-sm rounded-lg p-4">
                <div class="text-sm text-gray-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold text-gray-900">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="bg-white shadow-sm rounded-lg">
        <div class="flex items-center justify-between px-6 py-4 border-b">
            <h3 class="font-semibold text-gray-800">Jadwal Hari Ini</h3>
            <a href="{{ route('admin.showtimes.index', ['tanggal' => now()->toDateString()]) }}" class="text-sm text-indigo-600 hover:underline">Lihat semua</a>
        </div>

        @if ($todayShowtimes->isEmpty())
            <p class="px-6 py-4 text-sm text-gray-500">Belum ada jadwal untuk hari ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-2">Jam</th>
                            <th class="px-6 py-2">Film</th>
                            <th class="px-6 py-2">Studio</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($todayShowtimes as $showtime)
                            <tr>
                                <td class="px-6 py-2 whitespace-nowrap">{{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}</td>
                                <td class="px-6 py-2">{{ $showtime->film->title }}</td>
                                <td class="px-6 py-2">{{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-admin-layout>
