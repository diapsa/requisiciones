@props(['title', 'keepTogether' => false])

<section @class(['section', 'keep-together' => $keepTogether])>
    <h2>{{ $title }}</h2>
    <div {{ $attributes }}>
        {{ $slot }}
    </div>
</section>
