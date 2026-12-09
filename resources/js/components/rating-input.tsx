import { Star } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * "0" button + 5 stars (§10.4). Clicking the chosen value again clears it
 * (null = not rated yet; 0 is a real rating).
 */
export default function RatingInput({
    name,
    defaultValue = null,
    labelledBy,
}: {
    name: string;
    defaultValue?: number | null;
    labelledBy: string;
}) {
    const { t } = useTranslation();
    const [value, setValue] = useState<number | null>(defaultValue);

    const toggle = (option: number) =>
        setValue((current) => (current === option ? null : option));

    return (
        <div
            role="group"
            aria-labelledby={labelledBy}
            className="flex items-center gap-1"
        >
            <input type="hidden" name={name} value={value ?? ''} />
            <button
                type="button"
                aria-pressed={value === 0}
                aria-label={t('rating.value', { n: 0 })}
                onClick={() => toggle(0)}
                className={cn(
                    'flex size-9 items-center justify-center rounded-md border text-sm font-semibold',
                    value === 0
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:bg-accent',
                )}
            >
                0
            </button>
            {[1, 2, 3, 4, 5].map((option) => (
                <button
                    key={option}
                    type="button"
                    aria-pressed={value === option}
                    aria-label={t('rating.value', { n: option })}
                    onClick={() => toggle(option)}
                    className="flex size-9 items-center justify-center rounded-md hover:bg-accent"
                >
                    <Star
                        className={cn(
                            'size-6',
                            value !== null && option <= value
                                ? 'fill-primary text-primary'
                                : 'text-muted-foreground',
                        )}
                    />
                </button>
            ))}
            <span className="ml-2 text-sm text-muted-foreground">
                {value === null ? t('rating.none') : `${value}/5`}
            </span>
        </div>
    );
}
