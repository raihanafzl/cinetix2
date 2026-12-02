<x-admin-layout title="Tambah Jadwal">
    <div class="bg-white shadow-sm rounded-lg p-6">
        <form method="POST" action="{{ route('admin.showtimes.store') }}">
            @include('admin.showtimes._form')
        </form>
    </div>
</x-admin-layout>
