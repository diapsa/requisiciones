@props(['title', 'icon', 'tone' => 'accent'])

<div class="card" style="--tone: var(--{{ $tone }}); --tone-soft: var(--{{ $tone }}-soft);">
    <div class="card-header">
        <span class="card-icon"><x-dynamic-component :component="'lucide-'.$icon" class="icon" /></span>
        {{ $title }}
    </div>
    <div {{ $attributes->merge(['class' => 'card-body']) }}>
        {{ $slot }}
    </div>
</div>
