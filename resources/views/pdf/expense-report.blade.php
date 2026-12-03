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
    icon="receipt-text"
    :kind="'Comprobación de gastos '.$expenseReport->sequence"
    :folio="$expenseReport->requisition->number"
    :date="$expenseReport->submitted_at ? 'Enviada el '.$expenseReport->submitted_at->format('d/m/Y') : 'Sin enviar'"
    :subtitle="collect([$expenseReport->requisition->requester?->name, $expenseReport->requisition->project?->name])->filter()->implode(' · ')"
    :status="$expenseReport->status->label()"
    :tone="$tone"
>
    <div class="stats">
        <x-pdf.stat label="Esta comprobación" icon="receipt" :amount="$total" :hint="$expenseReport->expenses->count().' gastos'" />
        <x-pdf.stat label="Anticipo depositado" icon="wallet" tone="teal" :amount="$budget['deposited']" />
        <x-pdf.stat label="Comprobado en total" icon="circle-check" tone="indigo" :amount="$budget['spent']" hint="Sin comprobaciones rechazadas" />
        <x-pdf.stat
            label="Diferencia vs. anticipo"
            :icon="$overspent ? 'trending-up' : 'trending-down'"
            :tone="$isEven ? 'success' : ($overspent ? 'danger' : 'warning')"
            :amount="$balance"
            :hint="$balanceHint"
        />
    </div>

    @if ($expenseReport->notes)
        <div class="callout">
            <x-lucide-info class="icon" />
            {{ $expenseReport->notes }}
        </div>
    @endif

    <x-pdf.card title="Presupuesto por concepto" icon="chart-column" tone="teal">
        @foreach ($budget['rows'] as $row)
            @php($use = $usage[$row['expense_type_id']])
            @php($expenseType = $expenseTypes->get($row['expense_type_id']))
            <div style="display: grid; grid-template-columns: 30% 1fr 22%; gap: 14px; align-items: center; padding: 5px 0; {{ $loop->last ? '' : 'border-bottom: 1px solid #eef2f6;' }}">
                <div class="type">
                    <x-pdf.expense-type-icon :expense-type="$expenseType" />
                    <span class="strong">{{ $row['expense_type'] }}</span>
                </div>
                <div>
                    <div style="margin-bottom: 3px; text-align: center; font-variant-numeric: tabular-nums;">
                        <span class="strong"><x-pdf.money :amount="$row['spent']" /></span>
                        <span class="muted">de <x-pdf.money :amount="$row['budgeted']" /></span>
                    </div>
                    <div style="height: 7px; border-radius: 9999px; background: #e8edf2; overflow: hidden;">
                        <div style="width: {{ $use['percent'] }}%; height: 100%; border-radius: 9999px; background: {{ $use['over'] ? 'var(--danger)' : 'var(--success)' }};"></div>
                    </div>
                </div>
                <div style="text-align: right;">
                    <span class="chip" style="{{ $use['over'] ? 'background: var(--danger-soft); color: var(--danger);' : 'background: var(--success-soft); color: var(--success);' }}">
                        {{ $use['over'] ? 'Excedido' : 'Disponible' }} <x-pdf.money :amount="ltrim($row['available'], '-')" />
                    </span>
                </div>
            </div>
        @endforeach
    </x-pdf.card>

    <x-pdf.card title="Gastos comprobados" icon="list-checks">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha</th>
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
                        <td class="strong">{{ $expense->line_number }}</td>
                        <td style="white-space: nowrap;">{{ $expense->incurred_on->format('d/m/Y') }}</td>
                        <td>
                            <span class="strong">{{ $expense->vendor_name }}</span>
                            @if ($expense->issuer_rfc)
                                <div class="code">RFC {{ $expense->issuer_rfc }}</div>
                            @endif
                        </td>
                        <td>{{ $expense->expenseType?->name }}</td>
                        <td>
                            <span class="strong">{{ $expense->receipt_type->label() }}</span>
                            @if ($expense->cfdi_uuid)
                                <div class="code">{{ $expense->cfdi_uuid }}</div>
                            @endif
                            @if ($expense->justification)
                                <div class="muted" style="font-style: italic;">{{ $expense->justification }}</div>
                            @endif
                        </td>
                        <td class="num"><x-pdf.money :amount="$expense->subtotal" /></td>
                        <td class="num"><x-pdf.money :amount="$expense->tax_amount" /></td>
                        <td class="num strong"><x-pdf.money :amount="$expense->total_amount" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="total-pill">
            <span>Total de esta comprobación</span>
            <strong><x-pdf.money :amount="$total" /></strong>
        </div>
    </x-pdf.card>

    <x-pdf.card title="Firmas" icon="pen-line" tone="indigo">
        <x-pdf.signatures :signatures="$signatures" />
    </x-pdf.card>

    @if ($showHistory)
        <x-pdf.card title="Historial de revisión" icon="history">
            <x-pdf.timeline :approvals="$expenseReport->approvals" />
        </x-pdf.card>
    @endif
</x-pdf.layout>
