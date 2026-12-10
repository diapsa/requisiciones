import { Head, router } from '@inertiajs/react';
import { ChartColumn, ChevronRight } from 'lucide-react';
import { Fragment, useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import {
    ExcelDownloadButton,
    Money,
    ReportSummary,
    ReportTabs,
} from '@/components/reports/report-parts';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatCurrency } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import { index as reportsIndex } from '@/routes/reports';
import {
    exportMethod as exportExcel,
    index,
} from '@/routes/reports/project-spending';
import type {
    ProjectSpending,
    ProjectSpendingAmounts,
    ReportPeriod,
} from '@/types';

/**
 * What each project cost in a period, by the date the requisitions were requested.
 */
export default function ProjectSpendingReport({
    projects,
    totals,
    filters,
}: {
    projects: ProjectSpending[];
    totals: ProjectSpendingAmounts & { requisitions: number };
    filters: ReportPeriod;
}) {
    return (
        <>
            <Head title="Gasto por proyecto" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Reportes"
                    description="Cuánto ha costado atender a cada cliente y quién tiene dinero por comprobar."
                >
                    <ExcelDownloadButton
                        href={exportExcel.url({ query: filters })}
                    />
                </PageHeader>
                <ReportTabs />

                <PeriodFilter period={filters} />

                <ReportSummary
                    cards={[
                        {
                            label: 'Autorizado',
                            value: formatCurrency(totals.authorized),
                            description: `${totals.requisitions} ${totals.requisitions === 1 ? 'requisición autorizada' : 'requisiciones autorizadas'} en el periodo.`,
                        },
                        {
                            label: 'Depositado',
                            value: formatCurrency(totals.deposited),
                            description: 'Anticipos que ya se depositaron.',
                        },
                        {
                            label: 'Comprobado',
                            value: formatCurrency(totals.spent),
                            description:
                                'Gastos de comprobaciones ya aprobadas.',
                        },
                        {
                            label: 'Diferencia',
                            value: formatCurrency(totals.difference),
                            description:
                                'Autorizado menos comprobado; en rojo si se gastó de más.',
                            isWarning: Number(totals.difference) < 0,
                        },
                    ]}
                />

                {projects.length === 0 ? (
                    <EmptyState
                        icon={ChartColumn}
                        title="No hay requisiciones autorizadas en este periodo"
                        description="Cuentan las requisiciones autorizadas, con depósito o cerradas, por la fecha en que se pidieron."
                    />
                ) : (
                    <ProjectTable projects={projects} totals={totals} />
                )}
            </div>
        </>
    );
}

function ProjectTable({
    projects,
    totals,
}: {
    projects: ProjectSpending[];
    totals: ProjectSpendingAmounts & { requisitions: number };
}) {
    const [openProjectId, setOpenProjectId] = useState<number | null>(null);

    return (
        <div className="overflow-x-auto rounded-xl border bg-card">
            <table aria-label="Gasto por proyecto" className="w-full text-sm">
                <thead className="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th scope="col" className="px-4 py-3 font-medium">
                            Proyecto
                        </th>
                        <AmountHeading>Requisiciones</AmountHeading>
                        <AmountHeading>Autorizado</AmountHeading>
                        <AmountHeading>Depositado</AmountHeading>
                        <AmountHeading>Comprobado</AmountHeading>
                        <AmountHeading>Diferencia</AmountHeading>
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {projects.map((project) => {
                        const isOpen = openProjectId === project.id;

                        return (
                            <Fragment key={project.id}>
                                <tr>
                                    <td className="px-4 py-3">
                                        <button
                                            type="button"
                                            aria-expanded={isOpen}
                                            onClick={() =>
                                                setOpenProjectId(
                                                    isOpen ? null : project.id,
                                                )
                                            }
                                            className="group flex items-center gap-2 rounded-sm text-left outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                        >
                                            <ChevronRight
                                                aria-hidden="true"
                                                className={cn(
                                                    'size-4 shrink-0 text-muted-foreground transition-transform',
                                                    isOpen && 'rotate-90',
                                                )}
                                            />
                                            <span className="grid">
                                                <span className="font-medium">
                                                    {project.name}
                                                </span>
                                                <span className="font-mono text-xs text-muted-foreground">
                                                    {project.code}
                                                </span>
                                            </span>
                                        </button>
                                    </td>
                                    <AmountCell>
                                        {project.requisitions}
                                    </AmountCell>
                                    <AmountCell>
                                        <Money amount={project.authorized} />
                                    </AmountCell>
                                    <AmountCell>
                                        <Money amount={project.deposited} />
                                    </AmountCell>
                                    <AmountCell>
                                        <Money amount={project.spent} />
                                    </AmountCell>
                                    <AmountCell>
                                        <Money amount={project.difference} />
                                    </AmountCell>
                                </tr>
                                {isOpen &&
                                    project.expense_types.map((type) => (
                                        <tr
                                            key={type.name}
                                            className="bg-muted/30 text-muted-foreground"
                                        >
                                            <td className="py-2 pr-4 pl-12">
                                                {type.name}
                                            </td>
                                            <td />
                                            <AmountCell>
                                                <Money
                                                    amount={type.authorized}
                                                />
                                            </AmountCell>
                                            <td />
                                            <AmountCell>
                                                <Money amount={type.spent} />
                                            </AmountCell>
                                            <AmountCell>
                                                <Money
                                                    amount={type.difference}
                                                />
                                            </AmountCell>
                                        </tr>
                                    ))}
                            </Fragment>
                        );
                    })}
                </tbody>
                <tfoot className="border-t-2 font-semibold">
                    <tr>
                        <td className="px-4 py-3">Total</td>
                        <AmountCell>{totals.requisitions}</AmountCell>
                        <AmountCell>
                            <Money amount={totals.authorized} />
                        </AmountCell>
                        <AmountCell>
                            <Money amount={totals.deposited} />
                        </AmountCell>
                        <AmountCell>
                            <Money amount={totals.spent} />
                        </AmountCell>
                        <AmountCell>
                            <Money amount={totals.difference} />
                        </AmountCell>
                    </tr>
                </tfoot>
            </table>
        </div>
    );
}

function AmountHeading({ children }: { children: string }) {
    return (
        <th scope="col" className="px-4 py-3 text-right font-medium">
            {children}
        </th>
    );
}

function AmountCell({ children }: { children: React.ReactNode }) {
    return (
        <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
            {children}
        </td>
    );
}

/**
 * The period by the date the requisitions were requested, with shortcuts for the usual ones.
 */
function PeriodFilter({ period }: { period: ReportPeriod }) {
    const now = new Date();
    const shortcuts = [
        {
            label: 'Este mes',
            period: monthPeriod(now.getFullYear(), now.getMonth()),
        },
        {
            label: 'Mes anterior',
            period: monthPeriod(now.getFullYear(), now.getMonth() - 1),
        },
        {
            label: 'Este año',
            period: {
                from: `${now.getFullYear()}-01-01`,
                to: `${now.getFullYear()}-12-31`,
            },
        },
    ];

    function show(nextPeriod: ReportPeriod) {
        router.get(index.url({ query: nextPeriod }), undefined, {
            preserveScroll: true,
            replace: true,
        });
    }

    return (
        <div className="flex flex-wrap items-end gap-3">
            <div className="grid gap-1.5">
                <Label htmlFor="report-from">Pedidas desde</Label>
                <Input
                    id="report-from"
                    type="date"
                    value={period.from}
                    max={period.to}
                    className="w-40 bg-card dark:bg-card"
                    onChange={(event) =>
                        event.target.value &&
                        show({ ...period, from: event.target.value })
                    }
                />
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor="report-to">Hasta</Label>
                <Input
                    id="report-to"
                    type="date"
                    value={period.to}
                    min={period.from}
                    className="w-40 bg-card dark:bg-card"
                    onChange={(event) =>
                        event.target.value &&
                        show({ ...period, to: event.target.value })
                    }
                />
            </div>
            <div className="flex flex-wrap gap-2">
                {shortcuts.map((shortcut) => {
                    const isCurrent =
                        shortcut.period.from === period.from &&
                        shortcut.period.to === period.to;

                    return (
                        <Button
                            key={shortcut.label}
                            type="button"
                            variant={isCurrent ? 'secondary' : 'ghost'}
                            aria-pressed={isCurrent}
                            onClick={() => show(shortcut.period)}
                        >
                            {shortcut.label}
                        </Button>
                    );
                })}
            </div>
        </div>
    );
}

/**
 * The first and last day of a month as "YYYY-MM-DD"; a month before January goes to the year before.
 */
function monthPeriod(year: number, month: number): ReportPeriod {
    const first = new Date(year, month, 1);
    const last = new Date(year, month + 1, 0);

    return { from: localDate(first), to: localDate(last) };
}

function localDate(date: Date): string {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

ProjectSpendingReport.layout = {
    breadcrumbs: [{ title: 'Reportes', href: reportsIndex() }],
};
