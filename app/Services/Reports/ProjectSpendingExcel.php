<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;

/**
 * The Excel file of the project spending report: a summary by project and the detail by expense type,
 * grouped by project so each group can be folded.
 *
 * @phpstan-import-type ReportRow from ReportSheet
 */
class ProjectSpendingExcel
{
    public function __construct(private ProjectSpendingReport $report) {}

    public function build(CarbonImmutable $from, CarbonImmutable $to): ReportWorkbook
    {
        ['projects' => $projects, 'totals' => $totals] = $this->report->handle($from, $to);
        $period = "Requisiciones pedidas del {$from->format('d/m/Y')} al {$to->format('d/m/Y')}";
        $emptyMessage = 'No hay requisiciones autorizadas en este periodo.';

        $byProject = array_map(fn (array $project): array => ['cells' => [
            $project['name'], $project['code'], $project['requisitions'],
            (float) $project['authorized'], (float) $project['deposited'], (float) $project['spent'], (float) $project['difference'],
        ]], $projects);

        if ($byProject !== []) {
            $byProject[] = ['kind' => 'total', 'cells' => [
                'Total', null, $totals['requisitions'],
                (float) $totals['authorized'], (float) $totals['deposited'], (float) $totals['spent'], (float) $totals['difference'],
            ]];
        }

        /** @var list<ReportRow> $byType */
        $byType = [];

        foreach ($projects as $project) {
            $byType[] = ['kind' => 'group', 'cells' => ["{$project['name']} · {$project['code']}"]];

            foreach ($project['expense_types'] as $type) {
                $byType[] = ['cells' => [$type['name'], (float) $type['authorized'], (float) $type['spent'], (float) $type['difference']]];
            }
        }

        $money = fn (string $heading): array => ['heading' => $heading, 'type' => 'money', 'width' => 18];

        return new ReportWorkbook('Gasto por proyecto', [
            new ReportSheet(
                tab: 'Por proyecto',
                heading: 'Gasto por proyecto',
                subtitle: $period,
                columns: [
                    ['heading' => 'Proyecto', 'type' => 'text', 'width' => 36],
                    ['heading' => 'Código', 'type' => 'text', 'width' => 14],
                    ['heading' => 'Requisiciones', 'type' => 'count', 'width' => 18],
                    $money('Autorizado'), $money('Depositado'), $money('Comprobado'), $money('Diferencia'),
                ],
                rows: $byProject,
                highlights: [
                    ['label' => 'Autorizado', 'value' => $totals['authorized'], 'type' => 'money'],
                    ['label' => 'Depositado', 'value' => $totals['deposited'], 'type' => 'money', 'span' => 2],
                    ['label' => 'Comprobado', 'value' => $totals['spent'], 'type' => 'money', 'span' => 2],
                    ['label' => 'Diferencia', 'value' => $totals['difference'], 'type' => 'money', 'span' => 2, 'isWarning' => (float) $totals['difference'] < 0],
                ],
                emptyMessage: $emptyMessage,
            ),
            new ReportSheet(
                tab: 'Por tipo de gasto',
                heading: 'Gasto por proyecto y tipo de gasto',
                subtitle: $period,
                columns: [
                    ['heading' => 'Tipo de gasto', 'type' => 'text', 'width' => 40],
                    $money('Autorizado'), $money('Comprobado'), $money('Diferencia'),
                ],
                rows: $byType,
                filterable: false,
                emptyMessage: $emptyMessage,
            ),
        ]);
    }
}
