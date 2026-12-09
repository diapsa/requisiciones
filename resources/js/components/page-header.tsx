import type { ReactNode } from 'react';

/**
 * Title of a page, with its description and its main actions on the right (below it on a phone).
 */
export function PageHeader({
    title,
    description,
    children,
}: {
    title: string;
    description?: ReactNode;
    children?: ReactNode;
}) {
    return (
        <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div className="grid min-w-0 gap-1">
                <h1 className="text-2xl font-semibold tracking-tight text-balance sm:text-[1.75rem] sm:leading-9">
                    {title}
                </h1>
                {description && (
                    <p className="max-w-3xl text-sm text-pretty text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {children && (
                <div className="flex shrink-0 flex-col gap-2 sm:flex-row sm:items-center">
                    {children}
                </div>
            )}
        </header>
    );
}
