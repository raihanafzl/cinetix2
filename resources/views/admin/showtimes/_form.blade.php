@csrf

<div class="grid gap-4 sm:grid-cols-2">
    <x-admin-field name="film_id" label="Film">
        <select id="film_id" name="film_id" required class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            <option value="">— Pilih film —</option>
            @foreach ($films as $film)
                <option value="{{ $film->id }}" @selected((int) old('film_id', $showtime->film_id) === $film->id)>
                    {{ $film->title }} ({{ $film->duration_min }} menit, {{ $film->status->label() }})
                </option>
            @endforeach
        </select>
    </x-admin-field>

    <x-admin-field name="studio_id" label="Studio">
        <select id="studio_id" name="studio_id" required class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            <option value="">— Pilih studio —</option>
            @foreach ($studios as $studio)
                <option value="{{ $studio->id }}" @selected((int) old('studio_id', $showtime->studio_id) === $studio->id)>
                    {{ $studio->cinema->name }} · {{ $studio->name }} ({{ $studio->type->label() }})
                </option>
            @endforeach
        </select>
    </x-admin-field>

    <x-admin-field name="show_date" label="Tanggal Tayang">
        <x-text-input id="show_date" name="show_date" type="date" class="block w-full"
                      :value="old('show_date', $showtime->show_date?->toDateString())" required />
    </x-admin-field>

    <x-admin-field name="start_time" label="Jam Mulai"
                   :hint="'Jadwal di studio yang sama tidak boleh bertabrakan (durasi film + jeda '.\App\Services\ShowtimeService::CLEANING_MINUTES.' menit).'">
        <x-text-input id="start_time" name="start_time" type="time" class="block w-full"
                      :value="old('start_time', $showtime->start_time ? substr($showtime->start_time, 0, 5) : '')" required />
    </x-admin-field>

    <x-admin-field name="price_weekday" label="Harga Weekday (Rp)" hint="Senin–Jumat">
        <x-text-input id="price_weekday" name="price_weekday" type="number" min="0" step="1000" class="block w-full"
                      :value="old('price_weekday', $showtime->price_weekday)" required />
    </x-admin-field>

    <x-admin-field name="price_weekend" label="Harga Weekend (Rp)" hint="Sabtu–Minggu">
        <x-text-input id="price_weekend" name="price_weekend" type="number" min="0" step="1000" class="block w-full"
                      :value="old('price_weekend', $showtime->price_weekend)" required />
    </x-admin-field>
</div>

<div class="mt-6 flex items-center gap-4">
    <x-primary-button>Simpan</x-primary-button>
    <a href="{{ route('admin.showtimes.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
</div>
