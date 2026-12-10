import { Link, router } from '@inertiajs/react';
import {
    CheckCheck,
    Lock,
    MoreHorizontal,
    Play,
    SkipForward,
    Star,
} from 'lucide-react';
import SeriesController from '@/actions/App/Http/Controllers/SeriesController';
import { DEFAULT_COVER } from '@/components/image-input';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/lib/i18n';
import { advance, formatRating, ratingAudienceKey } from '@/lib/series';
import type { SeriesCardData } from '@/types';

/**
 * Poster card with quick actions (§10.3). Devices with hover get an overlay on
 * hover or keyboard focus; touch devices get a fixed +1 button and a ⋯ menu.
 * `propKey` is the page prop holding the card list, updated optimistically.
 * `readOnly` (friends' series) shows no actions.
 */
export default function SeriesCard({
    series,
    propKey = '',
    readOnly = false,
    caption,
}: {
    series: SeriesCardData;
    propKey?: string;
    readOnly?: boolean;
    /** Extra line under the title, e.g. "Maria · 2 h ago". */
    caption?: React.ReactNode;
}) {
    const { locale, t } = useTranslation();

    function quick(kind: 'episode' | 'season') {
        const action =
            kind === 'episode'
                ? SeriesController.nextEpisode
                : SeriesController.nextSeason;

        router.patch(
            action.url(series.id),
            {},
            {
                preserveScroll: true,
                optimistic: (props) => ({
                    [propKey]: (props[propKey] as SeriesCardData[]).map(
                        (item) =>
                            item.id === series.id ? advance(item, kind) : item,
                    ),
                }),
            },
        );
    }

    function finish() {
        router.patch(
            SeriesController.finished.url(series.id),
            { finished: true },
            { preserveScroll: true },
        );
    }

    const progress = t('series.progress', {
        season: series.season,
        episode: series.episode,
    });

    return (
        <article className="group relative flex flex-col gap-2">
            <div className="relative aspect-2/3 overflow-hidden rounded-lg bg-poster">
                <img
                    src={series.cover_url ?? DEFAULT_COVER}
                    alt=""
                    loading="lazy"
                    className="size-full object-cover"
                />
                {series.friends_rating && (
                    <span
                        className="absolute bottom-2 left-2 flex items-center gap-1 rounded-full bg-black/70 px-2 py-0.5 text-xs font-semibold text-white"
                        title={t(ratingAudienceKey(series.friends_rating), {
                            count: series.friends_rating.count,
                        })}
                    >
                        <span className="sr-only">
                            {t('series.group_average')}
                        </span>
                        <Star
                            className="size-3 fill-primary text-primary"
                            aria-hidden
                        />
                        {formatRating(locale, series.friends_rating.average)}
                    </span>
                )}
                {!series.cover_url && (
                    // The default cover leaves the top free for the name.
                    <p className="absolute inset-x-0 top-0 line-clamp-3 p-3 text-center font-display text-lg leading-tight font-extrabold text-poster-foreground">
                        {series.name}
                    </p>
                )}

                <Link
                    href={SeriesController.show.url(series.id)}
                    className="absolute inset-0 rounded-lg focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none"
                >
                    <span className="sr-only">{series.name}</span>
                </Link>

                {/* Hover devices: overlay shown on hover or when a button has keyboard focus. */}
                {!readOnly && (
                    <div className="pointer-events-none absolute inset-0 hidden flex-col justify-end gap-2 bg-black/65 p-3 opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100 [@media(hover:hover)]:flex">
                        <QuickButton
                            onClick={() => quick('episode')}
                            icon={<Play className="size-4" />}
                            label={t('series.next_episode')}
                            name={series.name}
                        />
                        <QuickButton
                            onClick={() => quick('season')}
                            icon={<SkipForward className="size-4" />}
                            label={t('series.next_season')}
                            name={series.name}
                        />
                        {!series.finished && (
                            <QuickButton
                                onClick={finish}
                                icon={<CheckCheck className="size-4" />}
                                label={t('series.finish')}
                                name={series.name}
                            />
                        )}
                    </div>
                )}

                {/* Touch devices: +1 always visible. */}
                {!readOnly && (
                    <button
                        type="button"
                        onClick={() => quick('episode')}
                        aria-label={`${t('series.next_episode')}: ${series.name}`}
                        className="absolute right-2 bottom-2 flex size-11 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-foreground shadow-md [@media(hover:hover)]:hidden"
                    >
                        +1
                    </button>
                )}
            </div>

            <div className="flex items-start gap-1">
                <div className="min-w-0 flex-1">
                    <h3 className="truncate text-sm font-semibold">
                        {series.name}
                    </h3>
                    <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                        <span>{progress}</span>
                        {series.finished && (
                            <span className="flex items-center gap-0.5">
                                <CheckCheck className="size-3" aria-hidden />
                                {t('series.finished')}
                            </span>
                        )}
                        {series.rating !== null && (
                            <span
                                className="flex items-center gap-0.5"
                                aria-label={t('rating.value', {
                                    n: series.rating,
                                })}
                            >
                                <Star
                                    className="size-3 fill-primary text-primary"
                                    aria-hidden
                                />
                                {series.rating}
                            </span>
                        )}
                        {!series.is_public && (
                            <Lock
                                className="size-3"
                                aria-label={t('series.private')}
                            />
                        )}
                    </p>
                    {series.stream && (
                        <p className="truncate text-xs text-muted-foreground">
                            {series.stream}
                        </p>
                    )}
                    {caption && (
                        <p className="truncate text-xs text-muted-foreground">
                            {caption}
                        </p>
                    )}
                </div>

                {/* Touch devices: new season lives in the ⋯ menu. */}
                {!readOnly && (
                    <DropdownMenu>
                        <DropdownMenuTrigger
                            aria-label={`${t('series.more_actions')}: ${series.name}`}
                            className="-mr-2 flex size-11 shrink-0 items-center justify-center rounded-md text-muted-foreground [@media(hover:hover)]:hidden"
                        >
                            <MoreHorizontal className="size-5" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem onSelect={() => quick('season')}>
                                <SkipForward />
                                {t('series.next_season')}
                            </DropdownMenuItem>
                            {!series.finished && (
                                <DropdownMenuItem onSelect={finish}>
                                    <CheckCheck />
                                    {t('series.finish')}
                                </DropdownMenuItem>
                            )}
                            <DropdownMenuItem asChild>
                                <Link
                                    href={SeriesController.edit.url(series.id)}
                                >
                                    {t('series.form.edit_title')}
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
        </article>
    );
}

function QuickButton({
    onClick,
    icon,
    label,
    name,
}: {
    onClick: () => void;
    icon: React.ReactNode;
    label: string;
    name: string;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-label={`${label}: ${name}`}
            className="pointer-events-auto flex items-center gap-2 rounded-md bg-white/15 px-3 py-2 text-left text-sm font-semibold text-white backdrop-blur-sm hover:bg-primary hover:text-primary-foreground focus-visible:bg-primary focus-visible:text-primary-foreground focus-visible:outline-none"
        >
            {icon}
            {label}
        </button>
    );
}
