<x-admin-layout title="Tambah Film">
    <div class="bg-white shadow-sm rounded-lg p-6">
        <form method="POST" action="{{ route('admin.films.store') }}" enctype="multipart/form-data">
            @include('admin.films._form')
        </form>
    </div>
</x-admin-layout>
