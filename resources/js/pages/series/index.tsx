import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import SeriesCard from '@/components/series-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/lib/i18n';
import { create, index } from '@/routes/series';
import type { SeriesCardData } from '@/types';

const ALL = 'all';

type Filters = { q: string; stream: string };

export default function SeriesIndex({
    series,
    filters,
    streams,
    total,
}: {
    series: SeriesCardData[];
    filters: Filters;
    streams: string[];
    total: number;
}) {
    const { t } = useTranslation();

    // Filters live in the URL, so Back keeps them.
    function apply(next: Partial<Filters>) {
        const query = { ...filters, ...next };

        router.get(
            index.url({
                query: {
                    q: query.q || undefined,
                    stream: query.stream || undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title={t('nav.series')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-3xl font-bold">{t('nav.series')}</h1>
                    <Button asChild className="hidden md:inline-flex">
                        <Link href={create()}>
                            <Plus />
                            {t('nav.add')}
                        </Link>
                    </Button>
                </div>

                {total === 0 ? (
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
                    <>
                        <form
                            role="search"
                            className="flex flex-col gap-3 sm:flex-row"
                            onSubmit={(event) => {
                                event.preventDefault();
                                const input =
                                    event.currentTarget.elements.namedItem('q');
                                apply({
                                    q: (input as HTMLInputElement).value.trim(),
                                });
                            }}
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    type="search"
                                    name="q"
                                    defaultValue={filters.q}
                                    aria-label={t('series.search')}
                                    placeholder={t('series.search')}
                                    className="pl-9"
                                />
                            </div>
                            {streams.length > 0 && (
                                <Select
                                    value={filters.stream || ALL}
                                    onValueChange={(value) =>
                                        apply({
                                            stream: value === ALL ? '' : value,
                                        })
                                    }
                                >
                                    <SelectTrigger
                                        className="sm:w-48"
                                        aria-label={t('series.field.stream')}
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>
                                            {t('series.all_streams')}
                                        </SelectItem>
                                        {streams.map((stream) => (
                                            <SelectItem
                                                key={stream}
                                                value={stream}
                                            >
                                                {stream}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            )}
                        </form>

                        {series.length === 0 ? (
                            <p className="py-12 text-center text-muted-foreground">
                                {t('series.no_match')}
                            </p>
                        ) : (
                            <div className="grid grid-cols-2 gap-x-4 gap-y-6 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 2xl:grid-cols-6">
                                {series.map((item) => (
                                    <SeriesCard
                                        key={item.id}
                                        series={item}
                                        propKey="series"
                                    />
                                ))}
                            </div>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

SeriesIndex.layout = {
    breadcrumbs: [{ title: 'nav.series', href: index() }],
};
