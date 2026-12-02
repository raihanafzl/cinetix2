<x-admin-layout title="Ubah Film">
    <div class="bg-white shadow-sm rounded-lg p-6">
        <form method="POST" action="{{ route('admin.films.update', $film) }}" enctype="multipart/form-data">
            @method('PUT')
            @include('admin.films._form')
        </form>
    </div>
</x-admin-layout>
