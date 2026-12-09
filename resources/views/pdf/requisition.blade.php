@php
    $pendingBalance = $settlement['pending_balance'];
    $isSettled = \Brick\Math\BigDecimal::of($pendingBalance)->isZero();
    $pendingHint = match (true) {
        $isSettled => 'Liquidado',
        str_starts_with($pendingBalance, '-') => 'A favor del solicitante',
        default => 'Por devolver a la empresa',
    };
@endphp

<x-pdf.layout
    kind="Requisición de viáticos"
    icon="briefcase"
    :folio="$requisition->number"
    :date="'Solicitada el '.$requisition->requested_on->format('d/m/Y')"
    :subtitle="$requisition->closed_at
        ? 'Cerrada el '.$requisition->closed_at->format('d/m/Y').' por '.$requisition->closedBy?->name
        : $requisition->project?->name"
    :status="$requisition->status->label()"
    :tone="$tone"
>
    <div class="stats">
        <x-pdf.stat label="Total solicitado" icon="layers" :amount="$requisition->approved_amount ?? '0.00'" :hint="$requisition->items->count().' conceptos'" />
        <x-pdf.stat label="Anticipo depositado" icon="wallet" tone="teal" :amount="$settlement['advances']" />
        <x-pdf.stat label="Comprobado autorizado" icon="file-check" tone="indigo" :amount="$settlement['approved_expenses']" />
        <x-pdf.stat label="Saldo pendiente" icon="banknote" :tone="$isSettled ? 'success' : 'warning'" :amount="$pendingBalance" :hint="$pendingHint" />
    </div>

    <x-pdf.card title="Datos de la solicitud" icon="clipboard-list">
        <div class="columns">
            <dl class="fields">
                <div><x-lucide-user class="icon" /><dt>Solicitante</dt><dd>{{ $requisition->requester?->name }}</dd></div>
                <div><x-lucide-users class="icon" /><dt>Área</dt><dd>{{ $requisition->department?->name }}</dd></div>
                <div><x-lucide-credit-card class="icon" /><dt>Cuenta de depósito</dt><dd>{{ $requisition->bankAccount?->label() }}</dd></div>
                <div><x-lucide-send class="icon" /><dt>Enviada</dt><dd>{{ $requisition->submitted_at?->format('d/m/Y H:i') ?? 'Sin enviar' }}</dd></div>
            </dl>
            <dl class="fields">
                <div><x-lucide-folder class="icon" /><dt>Proyecto</dt><dd>{{ collect([$requisition->project?->code, $requisition->project?->name])->filter()->implode(' · ') }}</dd></div>
                <div><x-lucide-building-2 class="icon" /><dt>Unidad de negocio</dt><dd>{{ collect([$requisition->businessUnit?->code, $requisition->businessUnit?->name])->filter()->implode(' · ') }}</dd></div>
                <div><x-lucide-calendar-range class="icon" /><dt>Servicio</dt><dd>{{ $requisition->starts_on->format('d/m/Y') }} al {{ $requisition->ends_on->format('d/m/Y') }}</dd></div>
                <div><x-lucide-map-pin class="icon" /><dt>Ciudad</dt><dd>{{ $requisition->service_location }}</dd></div>
            </dl>
        </div>
    </x-pdf.card>

    <div class="callout">
        <x-lucide-info class="icon" />
        {{ $requisition->service_description }}
    </div>

    <x-pdf.card title="Conceptos solicitados" icon="list-checks">
        <table>
            <thead>
                <tr>
                    <th>Concepto</th>
                    <th>Detalle</th>
                    <th class="num">Cantidad</th>
                    <th class="num">Precio unitario</th>
                    <th class="num">Importe</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($requisition->items as $item)
                    <tr>
                        <td>
                            <div class="type">
                                <x-pdf.expense-type-icon :expense-type="$item->expenseType" />
                                <span class="strong">{{ $item->expenseType?->name }}</span>
                            </div>
                        </td>
                        <td>
                            {{ $item->description }}
                            @if ($item->origin || $item->destination)
                                <div class="muted">{{ collect([collect([$item->origin, $item->destination])->filter()->implode(' → '), $item->distance_km ? $item->distance_km.' km' : null])->filter()->implode(' · ') }}</div>
                            @endif
                            @if ($item->vehicle)
                                <div class="muted">{{ collect([$item->vehicle->model, $item->vehicle->plate_number])->filter()->implode(' · ') }}</div>
                            @endif
                        </td>
                        <td class="num">{{ $item->quantity }} <span class="muted">{{ mb_strtolower($item->unit) }}</span></td>
                        <td class="num"><x-pdf.money :amount="$item->unit_price" /></td>
                        <td class="num strong"><x-pdf.money :amount="$item->amount" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="total-pill">
            <span>Total solicitado</span>
            <strong><x-pdf.money :amount="$requisition->approved_amount ?? '0.00'" /></strong>
        </div>
    </x-pdf.card>

    @if ($requisition->payments->isNotEmpty() || $expenseReports->isNotEmpty())
        <div class="columns">
            <x-pdf.card title="Movimientos" icon="arrow-left-right" tone="teal">
                @forelse ($requisition->payments as $payment)
                    <div style="display: flex; justify-content: space-between; gap: 10px; padding: 4px 0; {{ $loop->last ? '' : 'border-bottom: 1px solid #eef2f6;' }}">
                        <div>
                            <span class="strong">{{ $payment->type->label() }}</span>
                            <div class="muted">{{ $payment->paid_on->format('d/m/Y') }} · {{ $payment->payment_method->label() }}@if ($payment->reference) · Ref. {{ $payment->reference }}@endif</div>
                        </div>
                        <div class="num strong"><x-pdf.money :amount="$payment->amount" /></div>
                    </div>
                @empty
                    <p class="muted">Sin depósitos registrados.</p>
                @endforelse
            </x-pdf.card>
            <x-pdf.card title="Comprobaciones" icon="receipt-text" tone="indigo">
                @forelse ($expenseReports as $expenseReport)
                    <div style="display: flex; justify-content: space-between; gap: 10px; padding: 4px 0; {{ $loop->last ? '' : 'border-bottom: 1px solid #eef2f6;' }}">
                        <div>
                            <span class="strong">Comprobación {{ $expenseReport['sequence'] }}</span>
                            <div class="muted">{{ $expenseReport['status'] }} · {{ $expenseReport['submitted_at'] ? 'enviada el '.$expenseReport['submitted_at']->format('d/m/Y') : 'sin enviar' }}</div>
                        </div>
                        <div class="num strong"><x-pdf.money :amount="$expenseReport['total']" /></div>
                    </div>
                @empty
                    <p class="muted">Sin comprobaciones registradas.</p>
                @endforelse
            </x-pdf.card>
        </div>
    @endif

    <x-pdf.card title="Firmas" icon="pen-line" tone="indigo">
        <x-pdf.signatures :signatures="$signatures" />
    </x-pdf.card>

    @if ($showHistory)
        <x-pdf.card title="Historial de autorizaciones" icon="history">
            <x-pdf.timeline :approvals="$requisition->approvals" />
        </x-pdf.card>
    @endif

    @foreach ($vehicleInspections as $inspection)
        <x-pdf.card :title="'Revisión del vehículo · '.$inspection['vehicle']" icon="clipboard-check" :tone="$inspection['attention_count'] > 0 || $inspection['arrival_damage'] !== null ? 'warning' : 'teal'">
            @if ($inspection['inspected_at'] === null)
                <div class="callout">
                    <x-lucide-clock class="icon" />
                    @if ($inspection['inspector'])
                        Revisión pendiente: a cargo de {{ $inspection['inspector'] }}.
                    @else
                        Revisión pendiente: todavía no se asigna un responsable.
                    @endif
                </div>
            @else
                @php($km = fn (?int $value): string => $value === null ? 'Sin registrar' : number_format($value).' km')
                @php($distances = collect(['Ida' => $inspection['outbound_km'], 'En el destino' => $inspection['local_km'], 'Regreso' => $inspection['return_km']])->reject(fn (?int $value): bool => $value === null)->map(fn (int $value, string $label): string => $label.': '.number_format($value).' km')->implode(' · '))
                <div class="columns">
                    <dl class="fields">
                        <div><x-lucide-user-round-check class="icon" /><dt>Revisó</dt><dd>{{ $inspection['inspector'] }}</dd></div>
                        <div><x-lucide-calendar-check class="icon" /><dt>Fecha</dt><dd>{{ $inspection['inspected_at']->format('d/m/Y H:i') }}</dd></div>
                        <div><x-lucide-triangle-alert class="icon" /><dt>Requieren atención</dt><dd>{{ $inspection['attention_count'] === 0 ? 'Ninguno' : $inspection['attention_count'].' de '.count($inspection['points']) }}</dd></div>
                        <div><x-lucide-fuel class="icon" /><dt>Combustible al salir</dt><dd>{{ $inspection['fuel_level'] ?? '—' }}</dd></div>
                        <div><x-lucide-fuel class="icon" /><dt>Combustible al regresar</dt><dd>{{ $inspection['arrival_fuel_level'] ?? 'Sin registrar' }}</dd></div>
                    </dl>
                    <dl class="fields">
                        <div><x-lucide-gauge class="icon" /><dt>Km de salida</dt><dd>{{ $km($inspection['departure_km']) }}</dd></div>
                        <div><x-lucide-map-pin class="icon" /><dt>Km al llegar al destino</dt><dd>{{ $km($inspection['destination_arrival_km']) }}</dd></div>
                        <div><x-lucide-map-pin class="icon" /><dt>Km al salir del destino</dt><dd>{{ $km($inspection['destination_departure_km']) }}</dd></div>
                        <div><x-lucide-flag class="icon" /><dt>Km de regreso</dt><dd>{{ $km($inspection['arrival_km']) }}</dd></div>
                        <div><x-lucide-route class="icon" /><dt>Recorrido total</dt><dd>{{ $inspection['distance_km'] === null ? '—' : $km($inspection['distance_km']) }}</dd></div>
                    </dl>
                </div>
                <dl class="fields" style="margin: 4px 0 8px;">
                    @if ($distances !== '')
                        <div style="grid-template-columns: 16px 17% 1fr;"><x-lucide-route class="icon" /><dt>Por tramo</dt><dd>{{ $distances }}</dd></div>
                    @endif
                    <div style="grid-template-columns: 16px 17% 1fr;"><x-lucide-car-front class="icon" /><dt>Daños al regresar</dt><dd>{{ $inspection['arrival_damage'] ?? ($inspection['arrival_fuel_level'] === null ? 'Sin registrar' : 'Ninguno') }}</dd></div>
                </dl>
                <table class="compact">
                    <thead>
                        <tr>
                            <th style="width: 4%;">#</th>
                            <th>Punto</th>
                            <th style="width: 16%;">Resultado</th>
                            <th>Comentario</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($inspection['points'] as $point)
                            <tr>
                                <td class="muted">{{ $loop->iteration }}</td>
                                <td class="strong">{{ $point['label'] }}</td>
                                <td><span class="chip tone-{{ $point['tone'] }}">{{ $point['result'] }}</span></td>
                                <td>{{ $point['comment'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($inspection['notes'])
                    <div class="callout" style="margin-top: 8px;">
                        <x-lucide-info class="icon" />
                        {{ $inspection['notes'] }}
                    </div>
                @endif
                @php($photos = array_values(array_filter([...$inspection['points'], ['label' => 'Daño al regresar', 'photo' => $inspection['arrival_photo']]], fn (array $point): bool => $point['photo'] !== null)))
                @if ($photos !== [])
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 10px;">
                        @foreach ($photos as $point)
                            <figure style="margin: 0; page-break-inside: avoid; border: 1px solid var(--line); border-radius: 6px; overflow: hidden;">
                                <img src="{{ $point['photo'] }}" alt="{{ $point['label'] }}" style="display: block; width: 100%; height: 130px; object-fit: cover;">
                                <figcaption class="muted" style="padding: 4px 6px; font-size: 8px;">{{ $point['label'] }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            @endif
        </x-pdf.card>
    @endforeach
</x-pdf.layout>
