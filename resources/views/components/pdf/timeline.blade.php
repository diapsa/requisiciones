@props(['approvals'])

@php
    $styleByDecision = [
        'approved' => ['circle-check', 'var(--success)'],
        'confirmed' => ['circle-check', 'var(--success)'],
        'returned' => ['circle-arrow-left', 'var(--warning)'],
        'rejected' => ['circle-x', 'var(--danger)'],
        'not_received' => ['circle-x', 'var(--danger)'],
    ];
@endphp

@foreach ($approvals as $approval)
    @php([$icon, $color] = $styleByDecision[$approval->decision->value] ?? ['circle', 'var(--neutral)'])
    <div style="display: flex; align-items: center; gap: 10px; padding: 5px 0; {{ $loop->last ? '' : 'border-bottom: 1px solid #eef2f6;' }} page-break-inside: avoid;">
        <x-dynamic-component :component="'lucide-'.$icon" class="icon" style="width: 16px; height: 16px; color: {{ $color }};" />
        <div style="flex: 1;">
            <span class="strong">{{ $approval->approver?->name }}</span>
            <span class="muted">· {{ $approval->stage->label() }}</span>
            <div>{{ $approval->decision->label() }}</div>
            @if ($approval->comments)
                <div class="muted" style="font-style: italic;">“{{ $approval->comments }}”</div>
            @endif
        </div>
        <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border: 1px solid var(--line); border-radius: 6px; color: var(--muted); white-space: nowrap;">
            <x-lucide-calendar class="icon" style="width: 10px; height: 10px;" />
            {{ $approval->decided_at->format('d/m/Y H:i') }}
        </span>
    </div>
@endforeach
