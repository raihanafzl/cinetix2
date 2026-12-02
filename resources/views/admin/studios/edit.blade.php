<x-admin-layout title="Ubah Studio">
    <div class="bg-white shadow-sm rounded-lg p-6">
        <form method="POST" action="{{ route('admin.studios.update', $studio) }}">
            @method('PUT')
            @include('admin.studios._form')
        </form>
    </div>
</x-admin-layout>
