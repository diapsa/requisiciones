@php
    $balance = $budget['balance'];
    $isEven = \Brick\Math\BigDecimal::of($balance)->isZero();
    $overspent = str_starts_with($balance, '-');
    $balanceHint = match (true) {
        $isEven => 'Igual al anticipo',
        $overspent => 'Gastó más que el anticipo',
        default => 'Gastó menos que el anticipo',
    };
@endphp

<x-pdf.layout
    :kind="'Comprobación de gastos '.$expenseReport->sequence.($expenseReport->requisition->is_deductible ? '' : ' · NC')"
    :folio="$expenseReport->requisition->number"
    :details="[
        'Solicitante' => $expenseReport->requisition->requester?->name,
        'Proyecto' => $expenseReport->requisition->project?->name,
        'Ciudad' => $expenseReport->requisition->service_location,
        'Fecha de envío' => $expenseReport->submitted_at?->format('d/m/Y'),
    ]"
    :status="$expenseReport->status->label()"
    :tone="$tone"
>
    <x-pdf.card title="Resumen">
        <dl class="form-grid" style="grid-template-columns: repeat(4, 1fr);">
            <x-pdf.stat label="Esta comprobación" :amount="$total" :hint="$expenseReport->expenses->count().' gastos'" />
            <x-pdf.stat label="Anticipo depositado" :amount="$budget['deposited']" />
            <x-pdf.stat label="Comprobado en total" :amount="$budget['spent']" hint="Sin comprobaciones rechazadas" />
            <x-pdf.stat
                label="Diferencia vs. anticipo"
                :tone="$isEven ? 'success' : ($overspent ? 'danger' : 'warning')"
                :amount="$balance"
                :hint="$balanceHint"
            />
        </dl>
        @if ($expenseReport->notes)
            <dl class="note">
                <dt>Observaciones</dt>
                <dd>{{ $expenseReport->notes }}</dd>
            </dl>
        @endif
    </x-pdf.card>

    <x-pdf.card title="Gastos comprobados">
        <table>
            <thead>
                <tr>
                    <th style="width: 4%;">#</th>
                    <th style="width: 10%;">Fecha</th>
                    <th>Establecimiento</th>
                    <th>Concepto</th>
                    <th>Comprobante</th>
                    <th class="num">Subtotal</th>
                    <th class="num">IVA</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($expenseReport->expenses as $expense)
                    <tr>
                        <td class="muted">{{ $expense->line_number }}</td>
                        <td style="white-space: nowrap;">{{ $expense->incurred_on->format('d/m/Y') }}</td>
                        <td>
                            {{ $expense->vendor_name }}
                            @if ($expense->issuer_rfc)
                                <div class="code">RFC {{ $expense->issuer_rfc }}</div>
                            @endif
                        </td>
                        <td>{{ $expense->expenseType?->name }}</td>
                        <td>
                            {{ $expense->receipt_type->label() }}
                            @if ($expense->cfdi_uuid)
                                <div class="code">{{ $expense->cfdi_uuid }}</div>
                            @endif
                            @if ($expense->justification)
                                <div class="muted">{{ $expense->justification }}</div>
                            @endif
                        </td>
                        <td class="num"><x-pdf.money :amount="$expense->subtotal" /></td>
                        <td class="num"><x-pdf.money :amount="$expense->tax_amount" /></td>
                        <td class="num"><x-pdf.money :amount="$expense->total_amount" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <table class="totals">
            <tr>
                <th>Total de esta comprobación</th>
                <td class="num"><x-pdf.money :amount="$total" /></td>
            </tr>
        </table>
    </x-pdf.card>

    <x-pdf.card title="Presupuesto por concepto">
        <table>
            <thead>
                <tr>
                    <th>Concepto</th>
                    <th class="num">Presupuesto</th>
                    <th class="num">Comprobado</th>
                    <th class="num">Usado</th>
                    <th class="num">Disponible</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($budget['rows'] as $row)
                    @php($use = $usage[$row['expense_type_id']])
                    <tr>
                        <td>{{ $row['expense_type'] }}</td>
                        <td class="num"><x-pdf.money :amount="$row['budgeted']" /></td>
                        <td class="num"><x-pdf.money :amount="$row['spent']" /></td>
                        <td class="num">{{ $use['percent'] }}%</td>
                        <td @class(['num', 'strong tone-danger' => $use['over']])>
                            @if ($use['over'])
                                Excedido <x-pdf.money :amount="ltrim($row['available'], '-')" />
                            @else
                                <x-pdf.money :amount="$row['available']" />
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-pdf.card>

    <x-pdf.card title="Firmas" keep-together>
        <x-pdf.signatures :signatures="$signatures" />
    </x-pdf.card>

    @if ($showHistory)
        <x-pdf.card keep-together title="Historial de revisión">
            <x-pdf.timeline :approvals="$expenseReport->approvals" />
        </x-pdf.card>
    @endif
</x-pdf.layout>
