import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';

export type PageTab = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon: LucideIcon;
    /** How many things need attention there. */
    warnings?: number;
};

/**
 * Links between the pages of one section, shown as tabs; the current page is marked.
 */
export function PageTabs({ label, tabs }: { label: string; tabs: PageTab[] }) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label={label}
            className="inline-flex max-w-full [scrollbar-width:none] self-start overflow-x-auto rounded-lg border bg-muted/50 p-1"
        >
            {tabs.map(({ title, href, icon: Icon, warnings = 0 }) => {
                const isCurrent = isCurrentUrl(href);

                return (
                    <Link
                        key={title}
                        href={href}
                        prefetch
                        aria-current={isCurrent ? 'page' : undefined}
                        className={cn(
                            'inline-flex shrink-0 items-center gap-1 rounded-md px-1.5 py-1.5 text-sm font-medium text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring sm:gap-2 sm:px-3',
                            isCurrent &&
                                'bg-background text-foreground shadow-xs ring-1 ring-border dark:bg-accent',
                        )}
                    >
                        <Icon
                            aria-hidden="true"
                            className={cn(
                                'hidden size-4 sm:block',
                                isCurrent &&
                                    'text-brand-navy dark:text-brand-orange',
                            )}
                        />
                        {title}
                        {warnings > 0 && (
                            <span className="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-orange px-1.5 text-xs font-semibold text-brand-navy tabular-nums">
                                {warnings}
                                <span className="sr-only"> por atender</span>
                            </span>
                        )}
                    </Link>
                );
            })}
        </nav>
    );
}
