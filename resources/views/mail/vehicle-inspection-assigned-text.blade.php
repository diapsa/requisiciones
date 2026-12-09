{!! $title !!}

Hola, {!! $name !!}. {!! $assigner !!} te dejó a cargo de revisar el vehículo de su viaje. Llena la revisión antes de salir, desde la requisición.

Vehículo: {!! $vehicle !!}
Requisición: {!! $folio !!}
@if ($service)
{!! $service !!}
@endif
Salida: {!! $startsOn !!}

Abrir la requisición: {!! $url !!}

También la ves en tu panel, entre los vehículos que tienes por revisar.

{!! config('app.name') !!}
