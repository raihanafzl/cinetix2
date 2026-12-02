@csrf

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin-field name="name" label="Nama Bioskop">
        <x-text-input id="name" name="name" class="block w-full" :value="old('name', $cinema->name)" required />
    </x-admin-field>

    <x-admin-field name="city" label="Kota">
        <x-text-input id="city" name="city" class="block w-full" :value="old('city', $cinema->city)" required />
    </x-admin-field>

    <div class="sm:col-span-2">
        <x-admin-field name="address" label="Alamat">
            <x-text-input id="address" name="address" class="block w-full" :value="old('address', $cinema->address)" required />
        </x-admin-field>
    </div>
</div>

<div class="mt-6 flex items-center gap-4">
    <x-primary-button>Simpan</x-primary-button>
    <a href="{{ route('admin.cinemas.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
</div>
