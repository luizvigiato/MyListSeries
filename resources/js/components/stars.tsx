import { Star } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Read-only 0–5 stars, partially filled for averages (2.5 → two and a half). */
export default function Stars({
    value,
    label,
    className,
}: {
    value: number;
    label: string;
    className?: string;
}) {
    return (
        <span
            role="img"
            aria-label={label}
            className={cn('flex items-center gap-0.5', className)}
        >
            {[0, 1, 2, 3, 4].map((index) => {
                const fill = Math.min(Math.max(value - index, 0), 1);

                return (
                    <span key={index} className="relative size-5">
                        <Star className="absolute inset-0 size-5 text-muted-foreground/50" />
                        <span
                            className="absolute inset-0 overflow-hidden"
                            style={{ width: `${fill * 100}%` }}
                        >
                            <Star className="size-5 fill-primary text-primary" />
                        </span>
                    </span>
                );
            })}
        </span>
    );
}
