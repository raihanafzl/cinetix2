<x-admin-layout title="Ubah Jadwal">
    <div class="bg-white shadow-sm rounded-lg p-6">
        <form method="POST" action="{{ route('admin.showtimes.update', $showtime) }}">
            @method('PUT')
            @include('admin.showtimes._form')
        </form>
    </div>
</x-admin-layout>
