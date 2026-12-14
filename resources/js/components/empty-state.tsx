import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * What a list shows when it has nothing: green when there is no pending work, neutral when there is no data yet.
 */
export function EmptyState({
    icon: Icon,
    title,
    description,
    tone = 'neutral',
    children,
}: {
    icon: LucideIcon;
    title: string;
    description?: string;
    tone?: 'neutral' | 'done';
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed bg-card/50 px-4 py-10 text-center">
            <span
                className={cn(
                    'flex size-11 items-center justify-center rounded-full',
                    tone === 'done'
                        ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                        : 'bg-muted text-muted-foreground',
                )}
            >
                <Icon className="size-5" aria-hidden="true" />
            </span>
            <div className="grid gap-1">
                <p className="font-medium">{title}</p>
                {description && (
                    <p className="max-w-md text-sm text-pretty text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {children}
        </div>
    );
}
