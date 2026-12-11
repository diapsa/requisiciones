@props(['signatures'])

<div class="signatures" style="grid-template-columns: repeat({{ count($signatures) }}, 1fr);">
    @foreach ($signatures as $signature)
        <div class="signature">
            <div class="signature-space"></div>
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
