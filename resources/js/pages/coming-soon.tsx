import { Head } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { useTranslation } from '@/lib/i18n';

export default function ComingSoon({ title }: { title: string }) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t(title)} />
            <div className="flex flex-1 flex-col gap-8 p-4 md:p-8">
                <h1 className="text-3xl font-bold">{t(title)}</h1>
                <section className="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed p-8 text-center">
                    <AppLogoIcon className="size-24 rounded-2xl" />
                    <p className="max-w-sm text-muted-foreground">
                        {t('common.coming_soon')}
                    </p>
                </section>
            </div>
        </>
    );
}
