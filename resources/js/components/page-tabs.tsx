import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';

export type PageTab = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon: LucideIcon;
};

/**
 * Links between the pages of one section, shown as tabs; the current page is marked.
 */
export function PageTabs({ label, tabs }: { label: string; tabs: PageTab[] }) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label={label}
            className="inline-flex max-w-full self-start overflow-x-auto rounded-lg border bg-muted/50 p-1"
        >
            {tabs.map(({ title, href, icon: Icon }) => {
                const isCurrent = isCurrentUrl(href);

                return (
                    <Link
                        key={title}
                        href={href}
                        prefetch
                        aria-current={isCurrent ? 'page' : undefined}
                        className={cn(
                            'inline-flex shrink-0 items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
                            isCurrent &&
                                'bg-background text-foreground shadow-xs dark:bg-card',
                        )}
                    >
                        <Icon aria-hidden="true" className="size-4" />
                        {title}
                    </Link>
                );
            })}
        </nav>
    );
}
