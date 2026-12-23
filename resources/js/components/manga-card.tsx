import { Link, router } from '@inertiajs/react';
import {
    BookOpen,
    CheckCheck,
    ExternalLink,
    MoreHorizontal,
    Pencil,
    Plus,
    Star,
    Undo2,
} from 'lucide-react';
import MangaController from '@/actions/App/Http/Controllers/MangaController';
import { DEFAULT_COVER } from '@/components/image-input';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/lib/i18n';
import type { MangaCard as MangaCardData } from '@/types';

/**
 * Poster card like SeriesCard: hover devices get an overlay, touch devices a
 * fixed +1 button and a ⋯ menu. The `mangas` page prop is updated optimistically.
 */
export default function MangaCard({ manga }: { manga: MangaCardData }) {
    const { t } = useTranslation();

    function nextChapter() {
        router.patch(
            MangaController.nextChapter.url(manga.id),
            {},
            {
                preserveScroll: true,
                // Same rule as the server: reading on means not finished.
                optimistic: (props) => ({
                    mangas: (props.mangas as MangaCardData[]).map((item) =>
                        item.id === manga.id
                            ? {
                                  ...item,
                                  chapter: item.chapter + 1,
                                  finished: false,
                              }
                            : item,
                    ),
                }),
            },
        );
    }

    function toggleFinished() {
        router.patch(
            MangaController.finished.url(manga.id),
            { finished: !manga.finished },
            { preserveScroll: true },
        );
    }

    const finishLabel = t(manga.finished ? 'manga.unfinish' : 'manga.finish');
    const continueLabel = `${t('manga.continue')}: ${manga.name}`;

    return (
        <article className="group relative flex flex-col gap-2">
            <div className="relative aspect-2/3 overflow-hidden rounded-lg bg-poster">
                <img
                    src={manga.cover_url ?? DEFAULT_COVER}
                    alt=""
                    loading="lazy"
                    className="size-full object-cover"
                />
                {!manga.cover_url && (
                    // The default cover leaves the top free for the name.
                    <p className="absolute inset-x-0 top-0 line-clamp-3 p-3 text-center font-display text-lg leading-tight font-extrabold text-poster-foreground">
                        {manga.name}
                    </p>
                )}

                <Link
                    href={MangaController.edit.url(manga.id)}
                    className="absolute inset-0 rounded-lg focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none"
                >
                    <span className="sr-only">
                        {t('manga.edit')}: {manga.name}
                    </span>
                </Link>

                {/* Hover devices: overlay shown on hover or when a button has keyboard focus. */}
                <div className="pointer-events-none absolute inset-0 hidden flex-col justify-end gap-2 bg-black/65 p-3 opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100 [@media(hover:hover)]:flex">
                    {manga.reading_url && (
                        <a
                            href={manga.reading_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label={continueLabel}
                            className={QUICK}
                        >
                            <BookOpen className="size-4" />
                            {t('manga.continue')}
                        </a>
                    )}
                    <button
                        type="button"
                        onClick={nextChapter}
                        aria-label={`${t('manga.next_chapter')}: ${manga.name}`}
                        className={QUICK}
                    >
                        <Plus className="size-4" />
                        {t('manga.next_chapter')}
                    </button>
                    <button
                        type="button"
                        onClick={toggleFinished}
                        aria-label={`${finishLabel}: ${manga.name}`}
                        className={QUICK}
                    >
                        {manga.finished ? (
                            <Undo2 className="size-4" />
                        ) : (
                            <CheckCheck className="size-4" />
                        )}
                        {finishLabel}
                    </button>
                </div>

                {/* Touch devices: +1 always visible. */}
                <button
                    type="button"
                    onClick={nextChapter}
                    aria-label={`${t('manga.next_chapter')}: ${manga.name}`}
                    className="absolute right-2 bottom-2 flex size-11 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-foreground shadow-md [@media(hover:hover)]:hidden"
                >
                    +1
                </button>
            </div>

            <div className="flex items-start gap-1">
                <div className="min-w-0 flex-1">
                    <h3 className="truncate text-sm font-semibold">
                        {manga.name}
                    </h3>
                    <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                        <span>{t('manga.progress', { n: manga.chapter })}</span>
                        {manga.finished && (
                            <span className="flex items-center gap-0.5">
                                <CheckCheck className="size-3" aria-hidden />
                                {t('manga.finished')}
                            </span>
                        )}
                        {manga.rating !== null && (
                            <span
                                className="flex items-center gap-0.5"
                                aria-label={t('rating.value', {
                                    n: manga.rating,
                                })}
                            >
                                <Star
                                    className="size-3 fill-primary text-primary"
                                    aria-hidden
                                />
                                {manga.rating}
                            </span>
                        )}
                    </p>
                    {manga.reading_url ? (
                        // Touch devices have no overlay: the site name is the link.
                        <a
                            href={manga.reading_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label={continueLabel}
                            className="flex max-w-full items-center gap-1 text-xs font-medium text-primary underline-offset-4 hover:underline"
                        >
                            <span className="truncate">
                                {manga.source ?? t('manga.continue')}
                            </span>
                            <ExternalLink
                                className="size-3 shrink-0"
                                aria-hidden
                            />
                        </a>
                    ) : (
                        manga.source && (
                            <p className="truncate text-xs text-muted-foreground">
                                {manga.source}
                            </p>
                        )
                    )}
                </div>

                <DropdownMenu>
                    <DropdownMenuTrigger
                        aria-label={`${t('series.more_actions')}: ${manga.name}`}
                        className="-mr-2 flex size-11 shrink-0 items-center justify-center rounded-md text-muted-foreground [@media(hover:hover)]:hidden"
                    >
                        <MoreHorizontal className="size-5" />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        {manga.reading_url && (
                            <DropdownMenuItem asChild>
                                <a
                                    href={manga.reading_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <BookOpen />
                                    {t('manga.continue')}
                                </a>
                            </DropdownMenuItem>
                        )}
                        <DropdownMenuItem onSelect={toggleFinished}>
                            {manga.finished ? <Undo2 /> : <CheckCheck />}
                            {finishLabel}
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <Link href={MangaController.edit.url(manga.id)}>
                                <Pencil />
                                {t('manga.edit')}
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </article>
    );
}

const QUICK =
    'pointer-events-auto flex items-center gap-2 rounded-md bg-white/15 px-3 py-2 text-left text-sm font-semibold text-white backdrop-blur-sm hover:bg-primary hover:text-primary-foreground focus-visible:bg-primary focus-visible:text-primary-foreground focus-visible:outline-none';
