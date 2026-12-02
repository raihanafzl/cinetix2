<x-admin-layout title="Kelola Studio">
    <div class="flex justify-end">
        <a href="{{ route('admin.studios.create') }}"><x-primary-button type="button">Tambah Studio</x-primary-button></a>
    </div>

    <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-left text-gray-600">
                <tr>
                    <th class="px-4 py-3">Bioskop</th>
                    <th class="px-4 py-3">Studio</th>
                    <th class="px-4 py-3">Tipe</th>
                    <th class="px-4 py-3">Baris × Kursi</th>
                    <th class="px-4 py-3">Kapasitas</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($studios as $studio)
                    <tr>
                        <td class="px-4 py-2">{{ $studio->cinema->name }}</td>
                        <td class="px-4 py-2 font-medium text-gray-900">{{ $studio->name }}</td>
                        <td class="px-4 py-2">{{ $studio->type->label() }}</td>
                        <td class="px-4 py-2">{{ $studio->rows }} × {{ $studio->seats_per_row }}</td>
                        <td class="px-4 py-2">{{ $studio->seats_count }} kursi</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap space-x-3">
                            <a href="{{ route('admin.studios.edit', $studio) }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Ubah</a>
                            <x-admin-delete-button :action="route('admin.studios.destroy', $studio)" :label="'studio '.$studio->name" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada studio.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $studios->links() }}
</x-admin-layout>
