import { Head } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';

type Status = 403 | 404 | 500 | 503;

/** Rendered by the exception handler (bootstrap/app.php); no app layout, it may be shown to guests. */
export default function ErrorPage({ status }: { status: Status }) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t(`error.${status}.title`)} />
            <main className="flex min-h-svh flex-col items-center justify-center gap-6 p-6 text-center">
                <AppLogoIcon className="size-28 rounded-3xl" />
                <p className="font-display text-7xl font-extrabold text-primary">
                    {status}
                </p>
                <div className="grid max-w-md gap-2">
                    <h1 className="text-2xl font-bold">
                        {t(`error.${status}.title`)}
                    </h1>
                    <p className="text-muted-foreground">
                        {t(`error.${status}.text`)}
                    </p>
                </div>
                {/* A full page load: /dashboard sends guests to the login page. */}
                <Button asChild size="lg">
                    <a href="/dashboard">
                        <ArrowLeft />
                        {t('error.home')}
                    </a>
                </Button>
            </main>
        </>
    );
}
