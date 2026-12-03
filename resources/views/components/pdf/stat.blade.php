@props(['label', 'amount', 'icon', 'tone' => 'accent', 'hint' => null])

<div class="stat" style="--tone: var(--{{ $tone }}); --tone-soft: var(--{{ $tone }}-soft);">
    <span class="stat-icon"><x-dynamic-component :component="'lucide-'.$icon" class="icon" /></span>
    <div>
        <div class="stat-label">{{ $label }}</div>
        <div class="stat-amount" @style(['color: var(--tone)' => in_array($tone, ['success', 'danger', 'warning'], true)])>
            <x-pdf.money :amount="$amount" />
        </div>
        @if ($hint)
            <div class="stat-hint">{{ $hint }}</div>
        @endif
    </div>
</div>
