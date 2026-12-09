import { Head, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { useTranslation } from '@/lib/i18n';
import { dashboard } from '@/routes';

export default function Dashboard() {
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

                {/* Empty state until series exist (phase 2). */}
                <section className="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed p-8 text-center">
                    <AppLogoIcon className="size-24 rounded-2xl" />
                    <h2 className="text-xl font-bold">
                        {t('dashboard.empty_title')}
                    </h2>
                    <p className="max-w-sm text-muted-foreground">
                        {t('dashboard.empty_text')}
                    </p>
                </section>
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
