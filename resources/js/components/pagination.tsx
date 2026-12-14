import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';

/**
 * Previous and next page of a list, with the rows on screen when the server counts them.
 */
export function Pagination({
    label,
    previous,
    next,
    from,
    to,
    total,
}: {
    label: string;
    previous: string | null;
    next: string | null;
    from?: number | null;
    to?: number | null;
    total?: number;
}) {
    if (!previous && !next) {
        return null;
    }

    return (
        <nav
            aria-label={label}
            className="flex flex-wrap items-center justify-between gap-3"
        >
            <p className="text-sm text-muted-foreground tabular-nums">
                {from && to && total !== undefined
                    ? `${from}–${to} de ${total}`
                    : ''}
            </p>
            <div className="flex gap-2">
                <PageButton href={previous}>
                    <ChevronLeft />
                    Anterior
                </PageButton>
                <PageButton href={next}>
                    Siguiente
                    <ChevronRight />
                </PageButton>
            </div>
        </nav>
    );
}

function PageButton({
    href,
    children,
}: {
    href: string | null;
    children: React.ReactNode;
}) {
    if (!href) {
        return (
            <Button type="button" variant="outline" disabled>
                {children}
            </Button>
        );
    }

    return (
        <Button asChild variant="outline">
            <Link href={href}>{children}</Link>
        </Button>
    );
}
