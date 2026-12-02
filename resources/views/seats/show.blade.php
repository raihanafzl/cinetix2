@php
    $seatCodes = $rows->flatten(1)->mapWithKeys(fn ($item) => [$item['seat']->id => $item['seat']->code]);
    $oldSelected = array_map('intval', (array) old('seats', []));
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('films.show', $showtime->film) }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke jadwal film</a>
    </x-slot>

    <div class="py-8"
         x-data="{
            selected: @js($oldSelected),
            price: {{ $price }},
            max: {{ $maxSeats }},
            codes: @js($seatCodes),
            get count() { return this.selected.length },
            get total() { return this.count * this.price },
            get labels() { return this.selected.map(id => this.codes[id]).sort((a, b) => a.localeCompare(b, 'id', { numeric: true })).join(', ') },
            rupiah(v) { return 'Rp' + v.toLocaleString('id-ID') },
         }">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash />

            {{-- Ringkasan jadwal --}}
            <section class="bg-white rounded-lg shadow-sm p-5">
                <h1 class="text-xl font-bold text-gray-900">{{ $showtime->film->title }}</h1>
                <p class="mt-1 text-sm text-gray-600">
                    {{ $showtime->studio->cinema->name }} · {{ $showtime->studio->name }} ({{ $showtime->studio->type->label() }})
                </p>
                <p class="text-sm text-gray-600">
                    {{ $showtime->startsAt()->translatedFormat('l, j F Y') }} · {{ $showtime->startsAt()->format('H:i') }}–{{ $showtime->endsAt()->format('H:i') }}
                </p>
                <p class="mt-1 text-sm font-medium text-indigo-700">
                    Rp{{ number_format($price, 0, ',', '.') }} / kursi
                    <span class="text-gray-500 font-normal">({{ $showtime->isWeekend() ? 'harga weekend' : 'harga weekday' }})</span>
                </p>
            </section>

            <form method="POST" action="{{ route('seats.store', $showtime) }}" class="space-y-6">
                @csrf

                {{-- Denah --}}
                <section class="bg-white rounded-lg shadow-sm p-5" aria-labelledby="judul-denah">
                    <h2 id="judul-denah" class="sr-only">Denah kursi</h2>

                    <div class="mx-auto mb-6 max-w-md rounded-b-xl bg-gray-300 py-1 text-center text-xs font-semibold tracking-[0.3em] text-gray-700">
                        LAYAR
                    </div>

                    <div class="overflow-x-auto">
                        <div class="mx-auto w-max space-y-2">
                            @foreach ($rows as $label => $seats)
                                <div class="flex items-center gap-2">
                                    <span class="w-6 text-right text-xs font-semibold text-gray-500">{{ $label }}</span>
                                    <div class="flex gap-1.5">
                                        @foreach ($seats as $item)
                                            @php $seat = $item['seat']; @endphp
                                            <label @class([
                                                        'relative flex h-9 w-9 items-center justify-center rounded-t-lg text-[11px] font-medium select-none',
                                                        'bg-gray-400 text-gray-100 cursor-not-allowed' => $item['occupied'],
                                                        'cursor-pointer' => ! $item['occupied'],
                                                    ])
                                                   @unless ($item['occupied'])
                                                       :class="selected.includes({{ $seat->id }}) ? 'bg-indigo-600 text-white' : 'bg-white border border-gray-300 text-gray-700 hover:border-indigo-500'"
                                                   @endunless
                                                   title="{{ $seat->code }} – {{ $item['occupied'] ? 'Terisi' : 'Tersedia' }}"
                                                   data-seat="{{ $seat->code }}"
                                                   data-status="{{ $item['occupied'] ? 'terisi' : 'tersedia' }}">
                                                <input type="checkbox" name="seats[]" value="{{ $seat->id }}"
                                                       class="sr-only peer"
                                                       aria-label="Kursi {{ $seat->code }}{{ $item['occupied'] ? ' (terisi)' : '' }}"
                                                       @disabled($item['occupied'])
                                                       @checked(! $item['occupied'] && in_array($seat->id, $oldSelected, true))
                                                       x-model.number="selected"
                                                       :disabled="{{ $item['occupied'] ? 'true' : 'false' }} || (!selected.includes({{ $seat->id }}) && count >= max)">
                                                <span>{{ $seat->number }}</span>
                                                <span class="pointer-events-none absolute inset-0 rounded-t-lg peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500"></span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <span class="w-6 text-xs font-semibold text-gray-500">{{ $label }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Legenda --}}
                    <div class="mt-6 flex flex-wrap justify-center gap-5 text-xs text-gray-600">
                        <span class="flex items-center gap-1.5"><span class="h-4 w-4 rounded-t border border-gray-300 bg-white"></span> Tersedia</span>
                        <span class="flex items-center gap-1.5"><span class="h-4 w-4 rounded-t bg-gray-400"></span> Terisi</span>
                        <span class="flex items-center gap-1.5"><span class="h-4 w-4 rounded-t bg-indigo-600"></span> Dipilih</span>
                    </div>

                    <x-input-error :messages="array_merge($errors->get('seats'), $errors->get('seats.*') ? array_merge(...array_values($errors->get('seats.*'))) : [])" class="mt-4 text-center" />
                </section>

                {{-- Ringkasan & tombol --}}
                <section class="sticky bottom-0 bg-white rounded-lg shadow-md p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="text-sm">
                        <p class="text-gray-600">
                            Kursi dipilih:
                            <span class="font-semibold text-gray-900" x-text="count ? labels : '–'">–</span>
                            <span class="text-gray-500" x-show="count >= max" x-cloak>(maksimal {{ $maxSeats }} kursi)</span>
                        </p>
                        <p class="text-gray-600">
                            Total: <span class="text-lg font-bold text-gray-900" x-text="rupiah(total)">Rp0</span>
                            <span class="text-gray-500" x-text="count ? '(' + count + ' × ' + rupiah(price) + ')' : ''"></span>
                        </p>
                    </div>
                    <x-primary-button x-bind:disabled="count === 0" class="justify-center disabled:opacity-50 disabled:cursor-not-allowed">
                        Lanjut
                    </x-primary-button>
                </section>
            </form>
        </div>
    </div>
</x-app-layout>
