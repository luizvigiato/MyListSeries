import { Head, Link } from '@inertiajs/react';
import { BookOpen, Plus } from 'lucide-react';
import MangaController from '@/actions/App/Http/Controllers/MangaController';
import MangaCard from '@/components/manga-card';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';
import type { MangaCard as MangaCardData } from '@/types';

export default function MangaIndex({ mangas }: { mangas: MangaCardData[] }) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('nav.mangas')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="text-3xl font-bold">{t('nav.mangas')}</h1>
                    <Button asChild>
                        <Link href={MangaController.create()}>
                            <Plus />
                            {t('manga.add')}
                        </Link>
                    </Button>
                </div>

                {mangas.length === 0 ? (
                    <section className="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed p-8 text-center">
                        <BookOpen
                            className="size-16 text-muted-foreground"
                            aria-hidden
                        />
                        <h2 className="text-xl font-bold">
                            {t('manga.empty_title')}
                        </h2>
                        <p className="max-w-sm text-muted-foreground">
                            {t('manga.empty_text')}
                        </p>
                        <Button asChild>
                            <Link href={MangaController.create()}>
                                <Plus />
                                {t('manga.add_first')}
                            </Link>
                        </Button>
                    </section>
                ) : (
                    <div className="grid grid-cols-2 gap-x-4 gap-y-6 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 2xl:grid-cols-6">
                        {mangas.map((manga) => (
                            <MangaCard key={manga.id} manga={manga} />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

MangaIndex.layout = {
    breadcrumbs: [{ title: 'nav.mangas', href: MangaController.index() }],
};
