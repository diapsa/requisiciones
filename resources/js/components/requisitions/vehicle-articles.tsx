import { Package } from 'lucide-react';
import { ConditionBadge } from '@/components/equipment/condition-badge';
import { ConditionPicker } from '@/components/equipment/condition-picker';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { VehicleInspectionArticle, VehicleItemStatus } from '@/types';

/** How each article is, by its id. */
export type ArticleAnswers = Partial<Record<number, VehicleItemStatus>>;

export const statusLabels: Record<VehicleItemStatus, string> = {
    good: 'Bueno',
    fair: 'Regular',
    poor: 'Malo',
    missing: 'Falta',
};

/** Whether it is there and how it is, in a single tap. */
const answerOptions: { value: VehicleItemStatus; label: string }[] = [
    { value: 'good', label: statusLabels.good },
    { value: 'fair', label: statusLabels.fair },
    { value: 'poor', label: statusLabels.poor },
    { value: 'missing', label: statusLabels.missing },
];

/**
 * What the vehicle carries, to say whether each thing is there and how it is. What is newly broken or missing has to
 * be explained.
 */
export function VehicleArticleChecks({
    articles,
    moment,
    answers,
    onAnswer,
    errors,
    disabled,
}: {
    articles: VehicleInspectionArticle[];
    /** Before leaving on the trip or when it comes back. */
    moment: 'departure' | 'arrival';
    answers: ArticleAnswers;
    onAnswer: (articleId: number, status: VehicleItemStatus) => void;
    errors: Record<string, string>;
    disabled: boolean;
}) {
    return (
        <ul className="divide-y rounded-2xl border bg-card">
            {articles.map((article) => {
                const answer = answers[article.id];
                const comment =
                    moment === 'departure'
                        ? article.departure_comment
                        : article.arrival_comment;

                const isNews = answer !== article.known_status;
                const needsComment =
                    (answer === 'poor' || answer === 'missing') &&
                    (isNews || comment !== null);
                const commentId = `article-comment-${article.id}`;
                const commentError = errors[`articles.${article.id}.comment`];

                return (
                    <li key={article.id} className="grid gap-3 px-4 py-3">
                        <ConditionPicker
                            name={`articles[${article.id}][status]`}
                            legend={article.name}
                            hint={
                                {
                                    good: undefined,
                                    fair: 'Último registro: regular',
                                    poor: 'Último registro: en mal estado',
                                    missing: 'Último registro: falta',
                                }[article.known_status]
                            }
                            conditions={answerOptions}
                            value={answer}
                            onChange={(status) => onAnswer(article.id, status)}
                            disabled={disabled}
                            error={errors[`articles.${article.id}.status`]}
                        />
                        {needsComment && (
                            <div className="grid gap-2">
                                <Label htmlFor={commentId} required={isNews}>
                                    ¿Qué pasó?
                                </Label>
                                <Input
                                    id={commentId}
                                    name={`articles[${article.id}][comment]`}
                                    defaultValue={comment ?? ''}
                                    maxLength={500}
                                    required={isNews}
                                    disabled={disabled}
                                    autoComplete="off"
                                    aria-invalid={Boolean(commentError)}
                                />
                                <InputError message={commentError} />
                            </div>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

/**
 * How what the vehicle carries left and came back, for whoever can only look at the inspection.
 */
export function VehicleArticlesSummary({
    articles,
}: {
    articles: VehicleInspectionArticle[];
}) {
    return (
        <section className="grid gap-2">
            <h3 className="px-1 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                Inventario del vehículo
            </h3>
            <ul className="divide-y overflow-hidden rounded-2xl border bg-card">
                {articles.map((article) => (
                    <li
                        key={article.id}
                        className={cn(
                            'grid gap-2 p-3 text-sm',
                            article.problem !== null && 'bg-amber-500/5',
                        )}
                    >
                        <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                            <Package className="size-5 shrink-0 text-muted-foreground" />
                            <span className="min-w-0 flex-1 font-medium wrap-anywhere">
                                {article.name}
                            </span>
                            <Reading
                                title="Al salir"
                                status={article.departure_status}
                            />
                            <Reading
                                title="Al regresar"
                                status={article.arrival_status}
                            />
                        </div>
                        {article.problem_comment && (
                            <p className="pl-8 whitespace-pre-line text-muted-foreground">
                                {article.problem_comment}
                            </p>
                        )}
                    </li>
                ))}
            </ul>
        </section>
    );
}

function Reading({
    title,
    status,
}: {
    title: string;
    status: VehicleItemStatus | null;
}) {
    if (status === null) {
        return null;
    }

    return (
        <span className="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
            {title}
            <ConditionBadge condition={status} label={statusLabels[status]} />
        </span>
    );
}
