{!! $title !!}

Hola, {!! $name !!}. {!! $summary !!}

@foreach ($vehicles as $vehicle)
{!! implode(' · ', array_filter([$vehicle['model'], $vehicle['plate_number']])) !!}
@foreach ($vehicle['documents'] as $document)
- {!! $document['name'] !!}: {!! $document['due'] !!}. {!! $document['target'] !!}
@endforeach

@endforeach
{!! $action !!}: {!! $url !!}

Cuando se renueve, actualiza la fecha en el vehículo para que la cuenta vuelva a empezar.

{!! config('app.name') !!}
