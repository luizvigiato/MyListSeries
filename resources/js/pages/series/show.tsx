import { Form, Head, Link, router } from '@inertiajs/react';
import {
    ListPlus,
    Lock,
    Pencil,
    CheckCheck,
    Play,
    SkipForward,
    Undo2,
    Star,
    Users,
} from 'lucide-react';
import SeriesController from '@/actions/App/Http/Controllers/SeriesController';
import { DEFAULT_COVER } from '@/components/image-input';
import InputError from '@/components/input-error';
import type { PublicProfile } from '@/components/person';
import Person from '@/components/person';
import Stars from '@/components/stars';
import RatingInput from '@/components/rating-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import { advance, formatRating, ratingAudienceKey } from '@/lib/series';
import { show as friendShow } from '@/routes/friends';
import { create, index, show } from '@/routes/series';
import type { FriendsRating, SeriesCardData } from '@/types';

type SeriesPage = SeriesCardData & {
    comment: string | null;
    /** Title synopsis, fetched in the background (may not exist yet). */
    description: string | null;
    /** Where the synopsis came from, credited under it. */
    description_source: 'tmdb' | 'anilist' | null;
};

type FriendActivity = {
    id: number;
    user: PublicProfile;
    rating: number | null;
    season: number;
    episode: number;
    comment: string | null;
};

export default function SeriesShow({
    series,
    canEdit,
    owner,
    mine,
    friendsRating,
    friendsActivity,
}: {
    series: SeriesPage;
    canEdit: boolean;
    owner: PublicProfile;
    /** My series of the same title when this one is a friend's. */
    mine: number | null;
    friendsRating: FriendsRating | null;
    friendsActivity: FriendActivity[];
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
                    series: advance(props.series as SeriesPage, kind),
                }),
            },
        );
    }

    function setFinished(finished: boolean) {
        router.patch(
            SeriesController.finished.url(series.id),
            { finished },
            {
                preserveScroll: true,
                optimistic: (props) => ({
                    series: { ...(props.series as SeriesPage), finished },
                }),
            },
        );
    }

    return (
        <>
            <Head title={series.name} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:flex-row md:p-8">
                <div className="relative mx-auto aspect-2/3 w-48 shrink-0 self-center overflow-hidden rounded-xl bg-poster md:mx-0 md:w-64 md:self-start">
                    <img
                        src={series.cover_url ?? DEFAULT_COVER}
                        alt=""
                        className="size-full object-cover"
                    />
                    {!series.cover_url && (
                        <p className="absolute inset-x-0 top-0 line-clamp-3 p-4 text-center font-display text-xl leading-tight font-extrabold text-poster-foreground">
                            {series.name}
                        </p>
                    )}
                </div>

                <div className="flex min-w-0 flex-1 flex-col gap-8">
                    <header className="grid gap-3">
                        <div className="flex items-start justify-between gap-4">
                            <h1 className="text-3xl font-bold break-words">
                                {series.name}
                            </h1>
                            {canEdit && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link
                                        href={SeriesController.edit.url(
                                            series.id,
                                        )}
                                    >
                                        <Pencil />
                                        {t('series.edit')}
                                    </Link>
                                </Button>
                            )}
                        </div>
                        <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-muted-foreground">
                            <span className="font-display text-2xl font-bold text-foreground">
                                {t('series.progress', {
                                    season: series.season,
                                    episode: series.episode,
                                })}
                            </span>
                            {series.stream && <span>{series.stream}</span>}
                            <span className="flex items-center gap-1 text-sm">
                                {series.is_public ? (
                                    <Users className="size-4" aria-hidden />
                                ) : (
                                    <Lock className="size-4" aria-hidden />
                                )}
                                {t(
                                    series.is_public
                                        ? 'series.field.public'
                                        : 'series.private',
                                )}
                            </span>
                        </p>
                        {canEdit && (
                            <div className="flex flex-wrap gap-2">
                                <Button onClick={() => quick('episode')}>
                                    <Play />
                                    {t('series.next_episode')}
                                </Button>
                                <Button
                                    variant="secondary"
                                    onClick={() => quick('season')}
                                >
                                    <SkipForward />
                                    {t('series.next_season')}
                                </Button>
                                <Button
                                    variant="outline"
                                    aria-pressed={series.finished}
                                    onClick={() =>
                                        setFinished(!series.finished)
                                    }
                                >
                                    {series.finished ? (
                                        <Undo2 />
                                    ) : (
                                        <CheckCheck />
                                    )}
                                    {t(
                                        series.finished
                                            ? 'series.unfinish'
                                            : 'series.finish',
                                    )}
                                </Button>
                            </div>
                        )}
                        {!canEdit && (
                            <div className="flex flex-wrap items-center gap-3">
                                <Link
                                    href={friendShow.url(owner.id)}
                                    className="rounded-md hover:underline"
                                >
                                    <Person user={owner} />
                                </Link>
                                <Button asChild className="ml-auto">
                                    <Link
                                        href={
                                            mine
                                                ? show.url(mine)
                                                : create.url({
                                                      query: {
                                                          copy_from: series.id,
                                                      },
                                                  })
                                        }
                                    >
                                        <ListPlus />
                                        {t(
                                            mine
                                                ? 'series.see_mine'
                                                : 'series.add_to_my_list',
                                        )}
                                    </Link>
                                </Button>
                            </div>
                        )}
                        {!canEdit && series.comment && (
                            <blockquote className="border-l-2 border-primary pl-3 text-muted-foreground italic">
                                {series.comment}
                            </blockquote>
                        )}
                    </header>

                    {series.description && (
                        <section
                            aria-labelledby="synopsis"
                            className="grid gap-2"
                        >
                            <h2 id="synopsis" className="text-xl font-bold">
                                {t('series.synopsis')}
                            </h2>
                            <p className="whitespace-pre-line text-muted-foreground">
                                {series.description}
                            </p>
                            {series.description_source && (
                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        `series.synopsis_${series.description_source}`,
                                    )}
                                </p>
                            )}
                        </section>
                    )}

                    {canEdit && (
                        <section
                            aria-labelledby="my-review"
                            className="grid gap-4 rounded-xl border p-4"
                        >
                            <h2 id="my-review" className="text-xl font-bold">
                                {t('series.my_review')}
                            </h2>
                            <Form
                                noValidate
                                {...SeriesController.review.form(series.id)}
                                options={{ preserveScroll: true }}
                                className="grid gap-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label id="rating-label">
                                                {t('series.field.rating')}
                                            </Label>
                                            <RatingInput
                                                name="rating"
                                                labelledBy="rating-label"
                                                defaultValue={series.rating}
                                            />
                                            <InputError
                                                message={errors.rating}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="comment">
                                                {t('series.field.comment')}
                                            </Label>
                                            <textarea
                                                id="comment"
                                                name="comment"
                                                rows={4}
                                                maxLength={2000}
                                                defaultValue={
                                                    series.comment ?? ''
                                                }
                                                placeholder={t(
                                                    'series.field.comment_placeholder',
                                                )}
                                                className="rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                                            />
                                            <InputError
                                                message={errors.comment}
                                            />
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                            className="justify-self-start"
                                        >
                                            {processing && <Spinner />}
                                            {t('common.save')}
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>
                    )}

                    <section aria-labelledby="friends" className="grid gap-2">
                        <h2 id="friends" className="text-xl font-bold">
                            {t('nav.friends')}
                        </h2>
                        {friendsRating ? (
                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <Stars
                                    value={friendsRating.average}
                                    label={t('rating.average', {
                                        n: formatRating(
                                            locale,
                                            friendsRating.average,
                                        ),
                                    })}
                                />
                                <span
                                    className="font-display text-2xl font-bold"
                                    aria-hidden
                                >
                                    {formatRating(
                                        locale,
                                        friendsRating.average,
                                    )}
                                </span>
                                <span className="text-muted-foreground">
                                    {t(ratingAudienceKey(friendsRating), {
                                        count: friendsRating.count,
                                    })}
                                </span>
                            </div>
                        ) : (
                            <p className="text-muted-foreground">
                                {t('series.no_friend_ratings')}
                            </p>
                        )}
                        {friendsActivity.length > 0 && (
                            <ul className="grid gap-2">
                                {friendsActivity.map((activity) => (
                                    <li
                                        key={activity.id}
                                        className="grid gap-2 rounded-xl border bg-card p-3"
                                    >
                                        <Link
                                            href={show.url(activity.id)}
                                            className="rounded-md hover:underline"
                                        >
                                            <Person user={activity.user}>
                                                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                                    {t('series.progress', {
                                                        season: activity.season,
                                                        episode:
                                                            activity.episode,
                                                    })}
                                                    {activity.rating !==
                                                        null && (
                                                        <span className="flex items-center gap-0.5">
                                                            <Star
                                                                className="size-3 fill-primary text-primary"
                                                                aria-hidden
                                                            />
                                                            {activity.rating}
                                                        </span>
                                                    )}
                                                </p>
                                            </Person>
                                        </Link>
                                        {activity.comment && (
                                            <p className="text-sm break-words">
                                                {activity.comment}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

SeriesShow.layout = {
    breadcrumbs: [{ title: 'nav.series', href: index() }],
};
