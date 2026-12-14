@props(['amount'])
{{ \Illuminate\Support\Number::currency((float) $amount, 'MXN', 'es_MX') }}
