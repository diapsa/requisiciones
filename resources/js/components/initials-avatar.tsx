import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';

/**
 * The initials of a person, to find their rows at a glance. The name always goes next to it.
 */
export function InitialsAvatar({
    name,
    className,
}: {
    name: string | null;
    className?: string;
}) {
    const getInitials = useInitials();

    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-9 shrink-0 items-center justify-center rounded-full bg-secondary text-xs font-semibold text-secondary-foreground',
                className,
            )}
        >
            {name ? getInitials(name) : '—'}
        </span>
    );
}
