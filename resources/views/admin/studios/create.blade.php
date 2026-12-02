<x-admin-layout title="Tambah Studio">
    <div class="bg-white shadow-sm rounded-lg p-6">
        <form method="POST" action="{{ route('admin.studios.store') }}">
            @include('admin.studios._form')
        </form>
    </div>
</x-admin-layout>
