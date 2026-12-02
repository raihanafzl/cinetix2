<x-admin-layout title="Ubah Bioskop">
    <div class="bg-white shadow-sm rounded-lg p-6">
        <form method="POST" action="{{ route('admin.cinemas.update', $cinema) }}">
            @method('PUT')
            @include('admin.cinemas._form')
        </form>
    </div>
</x-admin-layout>
