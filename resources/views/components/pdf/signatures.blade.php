@props(['signatures'])

{{-- The signatures are electronic: each person sent or authorized in the system, and their image is printed when they uploaded one. --}}
@php($withImages = collect($signatures)->contains(fn (array $signature): bool => $signature['image'] !== null))

<div class="signatures" style="grid-template-columns: repeat({{ count($signatures) }}, 1fr);">
    @foreach ($signatures as $signature)
        <div class="signature">
            <div @class(['signature-space', 'with-image' => $withImages])>
                @if ($signature['image'])
                    <img src="{{ $signature['image'] }}" alt="Firma de {{ $signature['name'] }}">
                @endif
            </div>
            <div class="signature-name">{{ $signature['name'] }}</div>
            <div>{{ $signature['role'] }}</div>
            <div class="signature-detail">
                @if ($signature['signed_at'])
                    {{ $signature['action'] }} en el sistema el {{ $signature['signed_at']->format('d/m/Y H:i') }}
                @endif
            </div>
        </div>
    @endforeach
</div>
