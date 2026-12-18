@php
    $pendingBalance = $settlement['pending_balance'];
    $isSettled = \Brick\Math\BigDecimal::of($pendingBalance)->isZero();
    $pendingHint = match (true) {
        $isSettled => 'Liquidado',
        str_starts_with($pendingBalance, '-') => 'A favor del solicitante',
        default => 'Por devolver a la empresa',
    };
    $details = ['Fecha de solicitud' => $requisition->requested_on->format('d/m/Y')];
    if ($requisition->closed_at) {
        $details['Cierre'] = $requisition->closed_at->format('d/m/Y').' por '.$requisition->closedBy?->name;
    }
    if ($requisition->cancelled_at) {
        $details['Cancelación'] = $requisition->cancelled_at->format('d/m/Y').' por '.$requisition->cancelledBy?->name;
    }
@endphp

<x-pdf.layout
    :kind="$requisition->is_deductible ? 'Requisición de viáticos' : 'Requisición de viáticos · NC'"
    :folio="$requisition->number"
    :details="$details"
    :status="$requisition->status->label()"
    :tone="$tone"
>
    <x-pdf.card title="Datos de la solicitud">
        <dl class="form-grid" style="grid-template-columns: repeat(4, 1fr);">
            <div><dt>Solicitante</dt><dd>{{ $requisition->requester?->name }}</dd></div>
            <div><dt>Área</dt><dd>{{ $requisition->department?->name }}</dd></div>
            <div><dt>Proyecto</dt><dd>{{ collect([$requisition->project?->code, $requisition->project?->name])->filter()->implode(' · ') }}</dd></div>
            <div><dt>Unidad de negocio</dt><dd>{{ collect([$requisition->businessUnit?->code, $requisition->businessUnit?->name])->filter()->implode(' · ') }}</dd></div>
            <div><dt>Periodo del servicio</dt><dd>{{ $requisition->starts_on->format('d/m/Y') }} al {{ $requisition->ends_on->format('d/m/Y') }}</dd></div>
            <div><dt>Ciudad</dt><dd>{{ $requisition->service_location }}</dd></div>
            <div><dt>Cuenta de depósito</dt><dd>{{ $requisition->bankAccount?->label() }}</dd></div>
            <div><dt>Enviada</dt><dd>{{ $requisition->submitted_at?->format('d/m/Y H:i') }}</dd></div>
            <div class="wide"><dt>Descripción del servicio</dt><dd style="font-weight: 400;">{{ $requisition->service_description }}</dd></div>
            @if ($requisition->cancellation_reason)
                <div class="wide"><dt>Motivo de la cancelación</dt><dd style="font-weight: 400;">{{ $requisition->cancellation_reason }}</dd></div>
            @endif
        </dl>
    </x-pdf.card>

    <x-pdf.card title="Conceptos solicitados">
        <table>
            <thead>
                <tr>
                    <th style="width: 20%;">Concepto</th>
                    <th>Detalle</th>
                    <th class="num" style="width: 12%;">Cantidad</th>
                    <th class="num" style="width: 15%;">Precio unitario</th>
                    <th class="num" style="width: 14%;">Importe</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($requisition->items as $item)
                    <tr>
                        <td class="strong">{{ $item->expenseType?->name }}</td>
                        <td>
                            {{ $item->description }}
                            @if ($item->origin || $item->destination)
                                <div class="muted">{{ collect([collect([$item->origin, $item->destination])->filter()->implode(' → '), $item->distance_km ? $item->distance_km.' km' : null])->filter()->implode(' · ') }}</div>
                            @endif
                            @if ($item->vehicle)
                                <div class="muted">{{ collect([$item->vehicle->model, $item->vehicle->plate_number])->filter()->implode(' · ') }}</div>
                            @endif
                        </td>
                        <td class="num">
                            {{ $item->quantity }} <span class="muted">{{ mb_strtolower($item->unit) }}</span>
                            @if ($item->people_count)
                                <div class="muted">× {{ $item->people_count === 1 ? '1 persona' : $item->people_count.' personas' }}</div>
                            @endif
                        </td>
                        <td class="num"><x-pdf.money :amount="$item->unit_price" /></td>
                        <td class="num"><x-pdf.money :amount="$item->amount" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <table class="totals">
            <tr>
                <th>Total solicitado</th>
                <td class="num"><x-pdf.money :amount="$requisition->approved_amount ?? '0.00'" /></td>
            </tr>
        </table>
    </x-pdf.card>

    <x-pdf.card title="Resumen del anticipo">
        <dl class="form-grid" style="grid-template-columns: repeat(4, 1fr);">
            <x-pdf.stat label="Total solicitado" :amount="$requisition->approved_amount ?? '0.00'" :hint="$requisition->items->count().' conceptos'" />
            <x-pdf.stat label="Anticipo depositado" :amount="$settlement['advances']" />
            <x-pdf.stat label="Comprobado autorizado" :amount="$settlement['approved_expenses']" />
            <x-pdf.stat label="Saldo pendiente" :tone="$isSettled ? 'success' : 'warning'" :amount="$pendingBalance" :hint="$pendingHint" />
        </dl>
    </x-pdf.card>

    @if ($requisition->payments->isNotEmpty() || $expenseReports->isNotEmpty())
        <div class="columns">
            <x-pdf.card title="Movimientos">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Movimiento</th>
                                <th class="num">Importe</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requisition->payments as $payment)
                                <tr>
                                    <td style="white-space: nowrap;">{{ $payment->paid_on->format('d/m/Y') }}</td>
                                    <td>
                                        {{ $payment->type->label() }}
                                        <div class="muted">{{ $payment->payment_method->label() }}@if ($payment->reference) · Ref. {{ $payment->reference }}@endif</div>
                                    </td>
                                    <td class="num"><x-pdf.money :amount="$payment->amount" /></td>
                                </tr>
                            @empty
                                <tr><td>&nbsp;</td><td></td><td></td></tr>
                            @endforelse
                        </tbody>
                    </table>
            </x-pdf.card>
            <x-pdf.card title="Comprobaciones">
                    <table>
                        <thead>
                            <tr>
                                <th>Comprobación</th>
                                <th>Estatus</th>
                                <th class="num">Importe</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($expenseReports as $expenseReport)
                                <tr>
                                    <td>
                                        Comprobación {{ $expenseReport['sequence'] }}
                                        @if ($expenseReport['submitted_at'])
                                            <div class="muted">Enviada el {{ $expenseReport['submitted_at']->format('d/m/Y') }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $expenseReport['status'] }}</td>
                                    <td class="num"><x-pdf.money :amount="$expenseReport['total']" /></td>
                                </tr>
                            @empty
                                <tr><td>&nbsp;</td><td></td><td></td></tr>
                            @endforelse
                        </tbody>
                    </table>
            </x-pdf.card>
        </div>
    @endif

    <x-pdf.card title="Firmas" keep-together>
        <x-pdf.signatures :signatures="$signatures" />
    </x-pdf.card>

    @if ($showHistory)
        <x-pdf.card keep-together title="Historial de autorizaciones">
            <x-pdf.timeline :approvals="$requisition->approvals" />
        </x-pdf.card>
    @endif

    @foreach ($vehicleInspections as $inspection)
        <section class="section annex">
            <h2>Revisión del vehículo · {{ $inspection['vehicle'] }}</h2>
            @if ($inspection['inspected_at'] === null)
                <p class="muted">
                    @if ($inspection['inspector'])
                        Revisión pendiente: a cargo de {{ $inspection['inspector'] }}.
                    @else
                        Revisión pendiente: todavía no se asigna un responsable.
                    @endif
                </p>
            @else
                @php($km = fn (?int $value): string => $value === null ? '' : number_format($value).' km')
                @php($distances = collect(['Ida' => $inspection['outbound_km'], 'En el destino' => $inspection['local_km'], 'Regreso' => $inspection['return_km']])->reject(fn (?int $value): bool => $value === null)->map(fn (int $value, string $label): string => $label.': '.number_format($value).' km')->implode(' · '))
                <dl class="form-grid" style="grid-template-columns: repeat(5, 1fr);">
                    <div><dt>Revisó</dt><dd>{{ $inspection['inspector'] }}</dd></div>
                    <div><dt>Fecha</dt><dd>{{ $inspection['inspected_at']->format('d/m/Y H:i') }}</dd></div>
                    <div><dt>Requieren atención</dt><dd>{{ $inspection['attention_count'] === 0 ? 'Ninguno' : $inspection['attention_count'].' de '.count($inspection['points']) }}</dd></div>
                    <div><dt>Combustible al salir</dt><dd>{{ $inspection['fuel_level'] }}</dd></div>
                    <div><dt>Combustible al regresar</dt><dd>{{ $inspection['arrival_fuel_level'] }}</dd></div>
                    <div><dt>Km de salida</dt><dd>{{ $km($inspection['departure_km']) }}</dd></div>
                    <div><dt>Km al llegar al destino</dt><dd>{{ $km($inspection['destination_arrival_km']) }}</dd></div>
                    <div><dt>Km al salir del destino</dt><dd>{{ $km($inspection['destination_departure_km']) }}</dd></div>
                    <div><dt>Km de regreso</dt><dd>{{ $km($inspection['arrival_km']) }}</dd></div>
                    <div><dt>Recorrido total</dt><dd>{{ $km($inspection['distance_km']) }}</dd></div>
                    @if ($distances !== '')
                        <div class="wide"><dt>Por tramo</dt><dd>{{ $distances }}</dd></div>
                    @endif
                    <div class="wide"><dt>Daños al regresar</dt><dd>{{ $inspection['arrival_damage'] ?? ($inspection['arrival_fuel_level'] === null ? '' : 'Ninguno') }}</dd></div>
                </dl>
                @php($options = \App\Enums\InspectionResult::cases())
                @php($number = 0)
                <table class="checklist" style="margin-top: 8px;">
                    <thead>
                        <tr>
                            <th style="width: 4%;">#</th>
                            <th>Punto revisado</th>
                            <th colspan="{{ count($options) }}" style="text-align: center;">Resultado</th>
                            <th style="width: 30%;">Comentario</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (collect($inspection['points'])->groupBy('group') as $group => $points)
                            <tr class="group">
                                <td colspan="2">{{ $group }}</td>
                                @foreach ($options as $option)
                                    <td class="check option">{{ $points->first()['is_carried'] ? $option->carriedLabel() : $option->label() }}</td>
                                @endforeach
                                <td></td>
                            </tr>
                            @foreach ($points as $point)
                                <tr>
                                    <td class="muted">{{ ++$number }}</td>
                                    <td>{{ $point['label'] }}</td>
                                    @foreach ($options as $option)
                                        <td class="check">
                                            @if ($point['result'] === $option)
                                                <span @class(['box checked', 'attention' => $option === \App\Enums\InspectionResult::NeedsAttention]) title="{{ $point['is_carried'] ? $option->carriedLabel() : $option->label() }}"><svg viewBox="0 0 12 12"><path d="M2.5 6.5l2.5 2.5 4.5-5.5" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg></span>
                                            @else
                                                <span class="box"></span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td>{{ $point['comment'] }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
                @if ($inspection['articles'] !== [])
                    <table class="checklist" style="margin-top: 8px;">
                        <thead>
                            <tr>
                                <th>Inventario del vehículo</th>
                                <th style="width: 14%;">Al salir</th>
                                <th style="width: 14%;">Al regresar</th>
                                <th style="width: 34%;">Comentario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($inspection['articles'] as $article)
                                <tr>
                                    <td>{{ $article['name'] }}</td>
                                    <td>{{ $article['departure'] }}</td>
                                    <td>{{ $article['arrival'] }}</td>
                                    <td>{{ $article['comment'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                @if ($inspection['notes'])
                    <dl class="note">
                        <dt>Observaciones</dt>
                        <dd>{{ $inspection['notes'] }}</dd>
                    </dl>
                @endif
                @if ($inspection['shots'] !== [])
                    <table class="checklist shots" style="margin-top: 8px;">
                        <thead>
                            <tr>
                                <th style="width: 16%;">Fotos del vehículo</th>
                                <th>Al salir</th>
                                <th>Al regresar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($inspection['shots'] as $shot)
                                <tr>
                                    <td>{{ $shot['label'] }}</td>
                                    <td class="shot">
                                        @if ($shot['departure'])
                                            <img src="{{ $shot['departure'] }}" alt="{{ $shot['label'] }} al salir">
                                        @endif
                                    </td>
                                    <td class="shot">
                                        @if ($shot['arrival'])
                                            <img src="{{ $shot['arrival'] }}" alt="{{ $shot['label'] }} al regresar">
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                @foreach (['Daños al salir' => $inspection['departure_damage_photos'], 'Daños al regresar' => $inspection['arrival_damage_photos']] as $title => $damagePhotos)
                    @if ($damagePhotos !== [])
                        <h4 class="photos-title">{{ $title }}</h4>
                        <div class="photos">
                            @foreach ($damagePhotos as $index => $damagePhoto)
                                <figure>
                                    <img src="{{ $damagePhoto }}" alt="{{ $title }} {{ $index + 1 }}">
                                    <figcaption>Daño {{ $index + 1 }}</figcaption>
                                </figure>
                            @endforeach
                        </div>
                    @endif
                @endforeach
                @php($photos = array_values(array_filter($inspection['points'], fn (array $point): bool => $point['photo'] !== null)))
                @if ($photos !== [])
                    <div class="photos">
                        @foreach ($photos as $point)
                            <figure>
                                <img src="{{ $point['photo'] }}" alt="{{ $point['label'] }}">
                                <figcaption>{{ $point['label'] }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            @endif
        </section>
    @endforeach

    @if ($equipment !== [])
        <section class="section annex">
            <h2>Equipo del viaje</h2>
            @foreach ($equipment as $loan)
                <div class="equipment">
                    <h3>{{ $loan['name'] }}</h3>
                    <dl class="form-grid" style="grid-template-columns: repeat(4, 1fr);">
                        <div class="wide"><dt>Descripción</dt><dd style="font-weight: 400;">{{ $loan['description'] }}</dd></div>
                        <div><dt>Número de serie</dt><dd>{{ $loan['serial_number'] }}</dd></div>
                        <div><dt>Situación</dt><dd>{{ $loan['status'] }}</dd></div>
                        <div><dt>Entregado</dt><dd>{{ $loan['handed_out'] }}</dd></div>
                        <div><dt>Estado al salir</dt><dd>{{ $loan['departure_condition'] }}</dd></div>
                        <div><dt>Confirmó lo recibido</dt><dd>{{ $loan['confirmed_at']?->format('d/m/Y H:i') ?? match (true) { $loan['handed_out'] === null => '', $loan['returned'] !== null => 'No lo confirmó', default => 'Pendiente' } }}</dd></div>
                        <div><dt>Devuelto</dt><dd>{{ $loan['returned'] }}</dd></div>
                        <div style="grid-column: span 2;"><dt>Estado al regresar</dt><dd>{{ $loan['return_condition'] }}</dd></div>
                        @if ($loan['confirmation_notes'])
                            <div class="wide"><dt>Notas al recibirlo</dt><dd style="font-weight: 400;">{{ $loan['confirmation_notes'] }}</dd></div>
                        @endif
                        @if ($loan['return_notes'])
                            <div class="wide"><dt>Notas al devolverlo</dt><dd style="font-weight: 400;">{{ $loan['return_notes'] }}</dd></div>
                        @endif
                    </dl>
                    @if ($loan['articles'] !== [])
                        <table class="checklist" style="margin-top: 8px;">
                            <thead>
                                <tr>
                                    <th>{{ $loan['handed_out'] === null ? 'Artículos que incluye' : 'Artículos que se llevó' }}</th>
                                    <th style="width: 14%;">Número de serie</th>
                                    <th style="width: 13%;">Al salir</th>
                                    <th style="width: 11%;">Lo recibió</th>
                                    <th style="width: 13%;">Al regresar</th>
                                    <th style="width: 26%;">Comentario</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($loan['articles'] as $article)
                                    <tr>
                                        <td>{{ $article['name'] }}</td>
                                        <td>{{ $article['serial_number'] }}</td>
                                        <td>{{ $article['departure'] }}</td>
                                        <td>{{ $article['received'] }}</td>
                                        <td>{{ $article['arrival'] }}</td>
                                        <td>{{ $article['comment'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endforeach
        </section>
    @endif
</x-pdf.layout>
