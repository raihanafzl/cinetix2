@csrf

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin-field name="cinema_id" label="Bioskop">
        <select id="cinema_id" name="cinema_id" required class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            <option value="">— Pilih bioskop —</option>
            @foreach ($cinemas as $cinema)
                <option value="{{ $cinema->id }}" @selected((int) old('cinema_id', $studio->cinema_id) === $cinema->id)>{{ $cinema->name }} ({{ $cinema->city }})</option>
            @endforeach
        </select>
    </x-admin-field>

    <x-admin-field name="name" label="Nama Studio">
        <x-text-input id="name" name="name" class="block w-full" :value="old('name', $studio->name)" required />
    </x-admin-field>

    <x-admin-field name="type" label="Tipe">
        <select id="type" name="type" required class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected(old('type', $studio->type?->value) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
    </x-admin-field>

    <div></div>

    <x-admin-field name="rows" label="Jumlah Baris" hint="1–26 (baris A sampai Z)">
        <x-text-input id="rows" name="rows" type="number" min="1" max="26" class="block w-full" :value="old('rows', $studio->rows)" required />
    </x-admin-field>

    <x-admin-field name="seats_per_row" label="Kursi per Baris" hint="1–30">
        <x-text-input id="seats_per_row" name="seats_per_row" type="number" min="1" max="30" class="block w-full" :value="old('seats_per_row', $studio->seats_per_row)" required />
    </x-admin-field>
</div>

@if ($studio->exists)
    <p class="mt-4 text-sm text-gray-600">
        Kapasitas saat ini: {{ $studio->rows * $studio->seats_per_row }} kursi. Mengubah jumlah baris atau kursi akan membuat ulang denah kursi,
        dan hanya bisa dilakukan jika belum ada kursi yang dipesan.
    </p>
@endif

<div class="mt-6 flex items-center gap-4">
    <x-primary-button>Simpan</x-primary-button>
    <a href="{{ route('admin.studios.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
</div>
