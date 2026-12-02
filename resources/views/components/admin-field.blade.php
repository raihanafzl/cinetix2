@props(['name', 'label', 'hint' => null])

<div>
    <x-input-label :for="$name" :value="$label" />
    <div class="mt-1">
        {{ $slot }}
    </div>
    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" class="mt-2" />
</div>
