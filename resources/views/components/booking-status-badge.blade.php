@props(['status'])

@php
    // $status: ['label' => ..., 'tone' => success|warning|danger, 'note' => ?string]
    $classes = [
        'success' => 'bg-green-100 text-green-800',
        'warning' => 'bg-amber-100 text-amber-800',
        'danger' => 'bg-red-100 text-red-800',
    ][$status['tone']];
@endphp

<span class="inline-flex flex-col items-end">
    <span {{ $attributes->class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', $classes]) }} data-status-label>{{ $status['label'] }}</span>
    @if ($status['note'])
        <span class="mt-0.5 text-[11px] text-gray-500">{{ $status['note'] }}</span>
    @endif
</span>
