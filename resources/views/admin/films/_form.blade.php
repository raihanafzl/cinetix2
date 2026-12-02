@csrf

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-admin-field name="title" label="Judul">
            <x-text-input id="title" name="title" class="block w-full" :value="old('title', $film->title)" required />
        </x-admin-field>
    </div>

    <div class="sm:col-span-2">
        <x-admin-field name="synopsis" label="Sinopsis">
            <textarea id="synopsis" name="synopsis" rows="4" required
                      class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('synopsis', $film->synopsis) }}</textarea>
        </x-admin-field>
    </div>

    <x-admin-field name="genre" label="Genre">
        <x-text-input id="genre" name="genre" class="block w-full" :value="old('genre', $film->genre)" required />
    </x-admin-field>

    <x-admin-field name="rating" label="Rating Usia" hint="Contoh: SU, 13+, 17+, 21+">
        <x-text-input id="rating" name="rating" class="block w-full" :value="old('rating', $film->rating)" required />
    </x-admin-field>

    <x-admin-field name="duration_min" label="Durasi (menit)">
        <x-text-input id="duration_min" name="duration_min" type="number" min="1" max="600" class="block w-full" :value="old('duration_min', $film->duration_min)" required />
    </x-admin-field>

    <x-admin-field name="release_date" label="Tanggal Rilis">
        <x-text-input id="release_date" name="release_date" type="date" class="block w-full" :value="old('release_date', $film->release_date?->toDateString())" required />
    </x-admin-field>

    <x-admin-field name="status" label="Status">
        <select id="status" name="status" required class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $film->status?->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </x-admin-field>

    <x-admin-field name="poster" label="Poster" :hint="$film->exists ? 'Biarkan kosong jika tidak ingin mengganti. JPG/PNG/WEBP, maks. 2 MB.' : 'JPG/PNG/WEBP, maks. 2 MB.'">
        <input id="poster" name="poster" type="file" accept="image/jpeg,image/png,image/webp" @required(! $film->exists)
               class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2">
        @if ($film->poster_url)
            <img src="{{ $film->poster_url }}" alt="Poster saat ini" class="mt-2 h-32 rounded object-cover">
        @endif
    </x-admin-field>
</div>

<div class="mt-6 flex items-center gap-4">
    <x-primary-button>Simpan</x-primary-button>
    <a href="{{ route('admin.films.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
</div>
