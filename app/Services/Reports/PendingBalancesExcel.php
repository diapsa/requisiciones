<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;

/**
 * The Excel file of the pending balances report, with each situation in its color.
 */
class PendingBalancesExcel
{
    /**
     * How each situation reads in the file, and its color.
     *
     * @var array<string, array{label: string, tone: 'warning'|'info'|'success'}>
     */
    private const array Situations = [
        'not_reported' => ['label' => 'Sin comprobar', 'tone' => 'warning'],
        'in_review' => ['label' => 'En revisión', 'tone' => 'info'],
        'ready' => ['label' => 'Lista para cerrar', 'tone' => 'success'],
    ];

    /**
     * Column of the situation, counted from 0.
     */
    private const int SituationColumn = 5;

    public function __construct(private PendingBalancesReport $report) {}

    public function build(): ReportSheet
    {
        ['requisitions' => $requisitions, 'summary' => $summary] = $this->report->handle();

        $rows = array_map(function (array $requisition): array {
            $situation = self::Situations[$requisition['situation']];

            return [
                'cells' => [
                    $requisition['number'],
                    $requisition['requester'],
                    $requisition['project'],
                    CarbonImmutable::parse($requisition['ends_on']),
                    CarbonImmutable::parse($requisition['due_on']),
                    $requisition['is_overdue'] ? 'Vencida · sin comprobar' : $situation['label'],
                    (float) $requisition['deposited'],
                    (float) $requisition['spent'],
                    (float) $requisition['pending_balance'],
                ],
                'tones' => [self::SituationColumn => $requisition['is_overdue'] ? 'danger' : $situation['tone']],
            ];
        }, $requisitions);

        $money = fn (string $heading, int $width = 17): array => ['heading' => $heading, 'type' => 'money', 'width' => $width];

        return new ReportSheet(
            tab: 'Saldos pendientes',
            heading: 'Saldos pendientes',
            subtitle: 'Requisiciones sin cerrar al '.today()->format('d/m/Y').'. Saldo positivo: el empleado regresa; negativo: DIAPSA reembolsa',
            columns: [
                ['heading' => 'Folio', 'type' => 'text', 'width' => 24],
                ['heading' => 'Solicitante', 'type' => 'text', 'width' => 26],
                ['heading' => 'Proyecto', 'type' => 'text', 'width' => 26],
                ['heading' => 'Regreso', 'type' => 'date', 'width' => 14],
                ['heading' => 'Comprobar a más tardar', 'type' => 'date', 'width' => 27],
                ['heading' => 'Situación', 'type' => 'text', 'width' => 23],
                $money('Depositado'), $money('Comprobado'), $money('Saldo pendiente', 20),
            ],
            rows: $rows,
            highlights: [
                ['label' => 'Por comprobar', 'value' => $summary['unreported'], 'type' => 'money'],
                ['label' => 'Vencidas', 'value' => $summary['overdue'], 'type' => 'count', 'isWarning' => $summary['overdue'] > 0],
                ['label' => 'Listas para cerrar', 'value' => $summary['ready'], 'type' => 'count'],
            ],
            emptyMessage: 'Nadie tiene saldos pendientes.',
        );
    }
}
