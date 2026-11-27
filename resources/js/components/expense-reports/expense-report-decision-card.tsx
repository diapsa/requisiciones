import { Form } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/ExpenseReports/ExpenseReportDecisionController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import type { PendingExpenseReportApproval } from '@/types';

export function ExpenseReportDecisionCard({
    expenseReportId,
    pendingApproval,
}: {
    expenseReportId: number;
    pendingApproval: PendingExpenseReportApproval;
}) {
    return (
        <Card>
            <CardHeader>
                <h3 className="font-semibold">
                    Decisión de {pendingApproval.label}
                </h3>
            </CardHeader>
            <CardContent>
                <Form
                    {...store.form(expenseReportId)}
                    options={{ preserveScroll: true }}
                    className="grid max-w-lg gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <input
                                type="hidden"
                                name="stage"
                                value={pendingApproval.value}
                            />
                            <label className="grid gap-1 text-sm">
                                Decisión
                                <select
                                    name="decision"
                                    defaultValue=""
                                    required
                                    className="rounded-md border bg-background px-3 py-2"
                                    aria-invalid={Boolean(errors.decision)}
                                >
                                    <option value="" disabled>
                                        Elige una decisión
                                    </option>
                                    <option value="approved">Autorizar</option>
                                    <option value="rejected">Rechazar</option>
                                </select>
                            </label>
                            <InputError message={errors.decision} />
                            <InputError message={errors.stage} />
                            <label className="grid gap-1 text-sm">
                                Comentario (obligatorio al rechazar)
                                <textarea
                                    name="comments"
                                    maxLength={1000}
                                    rows={3}
                                    className="rounded-md border bg-background px-3 py-2"
                                    aria-invalid={Boolean(errors.comments)}
                                />
                            </label>
                            <InputError message={errors.comments} />
                            <Button
                                type="submit"
                                disabled={processing}
                                className="justify-self-start"
                            >
                                Guardar decisión
                            </Button>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}
