@props(['expenseType'])

@php
    $tone = match ($expenseType?->code) {
        'fuel', 'courier' => 'orange',
        'tolls', 'taxi', 'breakfast' => 'amber',
        'meals' => 'rose',
        'lodging' => 'indigo',
        'materials', 'bus_fare' => 'teal',
        'airfare', 'parking' => 'accent',
        'office_supplies' => 'violet',
        default => 'neutral',
    };
@endphp

<span class="type-icon" style="--tone: var(--{{ $tone }}); --tone-soft: var(--{{ $tone }}-soft);">
    <x-dynamic-component :component="'lucide-'.($expenseType?->icon() ?? 'receipt')" class="icon" />
</span>
