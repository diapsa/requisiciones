@props(['title'])

<section class="section">
    <h2>{{ $title }}</h2>
    <div {{ $attributes }}>
        {{ $slot }}
    </div>
</section>
