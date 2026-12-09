import { Head, Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import SeriesCard from '@/components/series-card';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';
import { dashboard } from '@/routes';
import { create, index } from '@/routes/series';
import type { SeriesCardData } from '@/types';

export default function Dashboard({
    continueWatching,
}: {
    continueWatching: SeriesCardData[];
}) {
    const { t } = useTranslation();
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
                    <section className="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed p-8 text-center">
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
                    <section
                        aria-labelledby="continue-watching"
                        className="grid gap-3"
                    >
                        <div className="flex items-baseline justify-between gap-4">
                            <h2
                                id="continue-watching"
                                className="text-xl font-bold"
                            >
                                {t('dashboard.continue_watching')}
                            </h2>
                            <Link
                                href={index()}
                                className="text-sm text-muted-foreground underline-offset-4 hover:underline"
                            >
                                {t('dashboard.see_all')}
                            </Link>
                        </div>
                        {/* Horizontal carousel: native scroll with snap, works with touch, wheel and keyboard. */}
                        <ul className="-mx-4 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 md:-mx-8 md:scroll-px-8 md:px-8">
                            {continueWatching.map((series) => (
                                <li
                                    key={series.id}
                                    className="w-36 shrink-0 snap-start md:w-44"
                                >
                                    <SeriesCard
                                        series={series}
                                        propKey="continueWatching"
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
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
