@props(['signatures'])

@php($tones = ['accent', 'indigo', 'teal'])

<div style="display: grid; grid-template-columns: repeat({{ count($signatures) }}, 1fr); gap: 10px;">
    @foreach ($signatures as $signature)
        @php($tone = $tones[$loop->index % count($tones)])
        <div class="signature" style="--tone: var(--{{ $tone }}); --tone-soft: var(--{{ $tone }}-soft);">
            <div class="signature-date">
                @if ($signature['signed_at'])
                    <x-lucide-circle-check class="icon" style="width: 11px; height: 11px; color: var(--success);" />
                    {{ $signature['action'] }} el {{ $signature['signed_at']->format('d/m/Y H:i') }}
                @else
                    <x-lucide-clock class="icon" style="width: 11px; height: 11px; color: var(--warning);" />
                    Pendiente
                @endif
            </div>
            <div class="signature-name">{{ $signature['name'] }}</div>
            <span class="chip" style="background: var(--tone-soft); color: var(--tone);">{{ $signature['role'] }}</span>
        </div>
    @endforeach
</div>
