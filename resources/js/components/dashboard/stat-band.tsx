import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import { cn } from '@/lib/utils';

export type Stat = {
    label: string;
    value: string;
    hint: string;
    href: string;
    /** There is something to do about it: the figure goes in orange. */
    isPending?: boolean;
};

/**
 * The figures of the panel on the brand color. Each one opens the list it comes from.
 */
export function StatBand({ stats }: { stats: Stat[] }) {
    return (
        <ul
            aria-label="Resumen"
            className={cn(
                'grid gap-px overflow-hidden rounded-2xl border border-brand-navy bg-white/15 shadow-sm sm:grid-cols-2 dark:border-border dark:bg-border',
                stats.length === 4 ? 'xl:grid-cols-4' : 'sm:grid-cols-3',
            )}
        >
            {stats.map((stat) => (
                <li key={stat.label} className="bg-brand-navy">
                    <Link
                        href={stat.href}
                        className="group flex h-full items-center justify-between gap-x-4 px-5 py-4 text-white transition-colors outline-none hover:bg-white/5 focus-visible:ring-2 focus-visible:ring-brand-orange focus-visible:ring-inset sm:grid sm:content-start sm:justify-stretch sm:gap-1 sm:py-5"
                    >
                        <span className="flex items-center justify-between gap-2 text-sm text-white/80">
                            {stat.label}
                            <ArrowUpRight
                                aria-hidden="true"
                                className="hidden size-4 text-white/50 transition-colors group-hover:text-brand-orange sm:block"
                            />
                        </span>
                        <span
                            className={cn(
                                'text-2xl font-semibold tracking-tight tabular-nums sm:text-3xl',
                                stat.isPending && 'text-brand-orange',
                            )}
                        >
                            {stat.value}
                        </span>
                        <span className="hidden text-xs text-white/70 sm:block">
                            {stat.hint}
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
