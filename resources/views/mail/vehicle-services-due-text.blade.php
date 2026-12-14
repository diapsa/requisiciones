{!! $title !!}

Hola, {!! $name !!}. {!! $summary !!}

@foreach ($vehicles as $vehicle)
{!! implode(' · ', array_filter([$vehicle['model'], $vehicle['plate_number']])) !!}
@foreach ($vehicle['services'] as $service)
- {!! $service['name'] !!}: {!! $service['due'] !!}. {!! $service['target'] !!}
@endforeach

@endforeach
{!! $action !!}: {!! $url !!}

Cuando se haga el servicio, regístralo en el sistema para que la cuenta vuelva a empezar.

{!! config('app.name') !!}
