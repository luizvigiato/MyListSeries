import { Check, Search } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { search } from '@/routes/covers';

type Cover = { title: string; url: string };

/**
 * Looks up covers on AniList by the name typed in `nameInputId` (§11.5).
 * The chosen URL goes in the `cover_remote` field; the server downloads it.
 */
export default function CoverSearch({
    nameInputId,
    selected,
    onSelect,
    type = 'anime',
}: {
    nameInputId: string;
    /** AniList media type to search. */
    type?: 'anime' | 'manga';
    selected: string | null;
    onSelect: (url: string | null) => void;
}) {
    const { t } = useTranslation();
    const [covers, setCovers] = useState<Cover[] | null>(null);
    const [status, setStatus] = useState<'idle' | 'loading' | 'unavailable'>(
        'idle',
    );

    function find() {
        const input = document.getElementById(nameInputId);
        const q = input instanceof HTMLInputElement ? input.value.trim() : '';

        if (q.length < 2) {
            input?.focus();

            return;
        }

        setStatus('loading');
        fetch(search.url({ query: { q, type } }), {
            headers: { Accept: 'application/json' },
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                return response.json() as Promise<{
                    unavailable: boolean;
                    results: Cover[];
                }>;
            })
            .then((data) => {
                setCovers(data.results);
                setStatus(data.unavailable ? 'unavailable' : 'idle');
            })
            .catch(() => {
                setCovers([]);
                setStatus('unavailable');
            });
    }

    return (
        <div className="grid gap-2">
            <Button
                type="button"
                variant="secondary"
                size="sm"
                className="w-fit"
                onClick={find}
                disabled={status === 'loading'}
            >
                {status === 'loading' ? <Spinner /> : <Search />}
                {t('covers.search')}
            </Button>

            <div aria-live="polite" className="text-sm text-muted-foreground">
                {status === 'unavailable' && t('covers.unavailable')}
                {status === 'idle' && covers?.length === 0 && t('covers.none')}
            </div>

            {covers && covers.length > 0 && (
                <ul
                    aria-label={t('covers.results')}
                    className="grid grid-cols-4 gap-2 sm:grid-cols-6"
                >
                    {covers.map((cover) => {
                        const active = cover.url === selected;

                        return (
                            <li key={cover.url}>
                                <button
                                    type="button"
                                    aria-pressed={active}
                                    title={cover.title}
                                    onClick={() =>
                                        onSelect(active ? null : cover.url)
                                    }
                                    className={cn(
                                        'relative block w-full overflow-hidden rounded-md ring-offset-2 ring-offset-background focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none',
                                        active && 'ring-[3px] ring-primary',
                                    )}
                                >
                                    <img
                                        src={cover.url}
                                        alt={cover.title}
                                        loading="lazy"
                                        className="aspect-2/3 w-full object-cover"
                                    />
                                    {active && (
                                        <span className="absolute top-1 right-1 flex size-6 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                            <Check className="size-4" />
                                        </span>
                                    )}
                                </button>
                            </li>
                        );
                    })}
                </ul>
            )}
            <p className="text-xs text-muted-foreground">
                {t(type === 'manga' ? 'covers.hint_manga' : 'covers.hint')}
            </p>
        </div>
    );
}
