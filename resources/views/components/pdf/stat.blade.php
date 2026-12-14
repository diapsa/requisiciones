@props(['label', 'amount', 'tone' => null, 'hint' => null])

<div class="amount">
    <dt>{{ $label }}</dt>
    <dd @class(["tone-{$tone}" => $tone !== null])><x-pdf.money :amount="$amount" /></dd>
    @if ($hint)
        <div class="hint">{{ $hint }}</div>
    @endif
</div>
