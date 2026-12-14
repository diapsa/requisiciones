import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

/**
 * Previous and next page of a list, with the rows on screen. Nothing when the list fits in one page.
 */
export function Pagination({
    label,
    page,
}: {
    label: string;
    page: Paginated<unknown>;
}) {
    if (!page.prev_page_url && !page.next_page_url) {
        return null;
    }

    return (
        <nav
            aria-label={label}
            className="flex flex-wrap items-center justify-between gap-3"
        >
            <p className="text-sm text-muted-foreground tabular-nums">
                {page.from && page.to
                    ? `${page.from}–${page.to} de ${page.total}`
                    : ''}
            </p>
            <div className="flex gap-2">
                <PageButton href={page.prev_page_url}>
                    <ChevronLeft />
                    Anterior
                </PageButton>
                <PageButton href={page.next_page_url}>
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
