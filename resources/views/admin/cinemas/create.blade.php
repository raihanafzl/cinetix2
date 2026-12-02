<x-admin-layout title="Tambah Bioskop">
    <div class="bg-white shadow-sm rounded-lg p-6">
        <form method="POST" action="{{ route('admin.cinemas.store') }}">
            @include('admin.cinemas._form')
        </form>
    </div>
</x-admin-layout>
