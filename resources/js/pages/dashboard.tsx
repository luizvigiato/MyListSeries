import { Head, Link, usePage } from '@inertiajs/react';
import { Plus, Users } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import SeriesCard from '@/components/series-card';
import SeriesCarousel, { CarouselItem } from '@/components/series-carousel';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';
import { timeAgo } from '@/lib/time';
import { dashboard } from '@/routes';
import { index as friendsIndex } from '@/routes/friends';
import { create, index } from '@/routes/series';
import type { SeriesCardData } from '@/types';

type FriendSeries = SeriesCardData & {
    owner: { id: number; name: string };
    updated_at: string;
};

export default function Dashboard({
    continueWatching,
    friendsWatching,
}: {
    continueWatching: SeriesCardData[];
    friendsWatching: FriendSeries[];
}) {
    const { locale, t } = useTranslation();
    const { auth } = usePage().props;

    return (
        <>
            <Head title={t('nav.dashboard')} />
            <div className="flex flex-1 flex-col gap-8 p-4 md:p-8">
                <h1 className="text-3xl font-bold">
                    {t('dashboard.greeting', {
                        name: auth.user.name.split(' ')[0],
                    })}
                </h1>

                {continueWatching.length === 0 ? (
                    <section className="flex flex-col items-center justify-center gap-4 rounded-xl border border-dashed p-8 text-center">
                        <AppLogoIcon className="size-24 rounded-2xl" />
                        <h2 className="text-xl font-bold">
                            {t('dashboard.empty_title')}
                        </h2>
                        <p className="max-w-sm text-muted-foreground">
                            {t('series.empty_text')}
                        </p>
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                {t('series.add_first')}
                            </Link>
                        </Button>
                    </section>
                ) : (
                    <SeriesCarousel
                        id="continue-watching"
                        title={t('dashboard.continue_watching')}
                        action={
                            <Link
                                href={index()}
                                className="text-sm text-muted-foreground underline-offset-4 hover:underline"
                            >
                                {t('dashboard.see_all')}
                            </Link>
                        }
                    >
                        {continueWatching.map((series) => (
                            <CarouselItem key={series.id}>
                                <SeriesCard
                                    series={series}
                                    propKey="continueWatching"
                                />
                            </CarouselItem>
                        ))}
                    </SeriesCarousel>
                )}

                {friendsWatching.length === 0 ? (
                    <section className="flex items-center gap-4 rounded-xl border border-dashed p-4">
                        <Users className="size-8 shrink-0 text-muted-foreground" />
                        <p className="flex-1 text-sm text-muted-foreground">
                            {t('dashboard.friends_empty')}
                        </p>
                        <Button size="sm" variant="secondary" asChild>
                            <Link href={friendsIndex()}>
                                {t('nav.friends')}
                            </Link>
                        </Button>
                    </section>
                ) : (
                    <SeriesCarousel
                        id="friends-watching"
                        title={t('dashboard.friends_watching')}
                    >
                        {friendsWatching.map((series) => (
                            <CarouselItem key={series.id}>
                                <SeriesCard
                                    series={series}
                                    readOnly
                                    caption={`${series.owner.name} · ${timeAgo(locale, series.updated_at)}`}
                                />
                            </CarouselItem>
                        ))}
                    </SeriesCarousel>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'nav.dashboard',
            href: dashboard(),
        },
    ],
};
