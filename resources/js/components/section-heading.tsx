import type { ReactNode } from 'react';

/**
 * Title of a block of a page, with how many things it has and an optional link on the right.
 */
export function SectionHeading({
    id,
    title,
    count,
    children,
}: {
    id?: string;
    title: string;
    count?: number;
    children?: ReactNode;
}) {
    return (
        <div className="flex min-h-8 items-center justify-between gap-3">
            <h2
                id={id}
                className="flex items-center gap-2 text-base font-semibold tracking-tight"
            >
                {title}
                {count !== undefined && count > 0 && (
                    <span className="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-orange px-1.5 text-xs font-semibold text-brand-navy tabular-nums">
                        {count}
                    </span>
                )}
            </h2>
            {children}
        </div>
    );
}
