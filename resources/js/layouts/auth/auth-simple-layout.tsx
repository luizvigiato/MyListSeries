import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import LocaleSwitcher from '@/components/locale-switcher';
import { useTranslation } from '@/lib/i18n';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;
    const { t } = useTranslation();

    return (
        <div className="grid min-h-svh lg:grid-cols-2">
            {/* Poster panel: the logo art on its own cream paper (desktop only). */}
            <aside className="relative hidden flex-col justify-between overflow-hidden bg-poster p-10 text-poster-foreground lg:flex">
                <span className="font-display text-xl font-bold tracking-tight">
                    {name}
                </span>
                <img
                    src="/images/logo.webp"
                    alt=""
                    width={512}
                    height={512}
                    className="mx-auto w-full max-w-md"
                />
                <div className="space-y-2">
                    <p className="font-display text-4xl leading-tight font-extrabold tracking-tight">
                        {t('auth.tagline')}
                    </p>
                    <p className="text-poster-foreground/70">
                        {t('auth.tagline_sub')}
                    </p>
                </div>
            </aside>

            <main className="flex flex-col px-6 pt-[max(1rem,env(safe-area-inset-top))] pb-[max(1.5rem,env(safe-area-inset-bottom))] md:px-10">
                <div className="flex justify-end">
                    <LocaleSwitcher />
                </div>

                <div className="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center gap-8 py-8">
                    <Link
                        href={home()}
                        className="flex items-center gap-3 self-start lg:hidden"
                    >
                        <AppLogoIcon className="size-14 rounded-2xl" />
                        <span className="font-display text-2xl font-bold tracking-tight">
                            {name}
                        </span>
                    </Link>

                    <div className="space-y-2">
                        <h1 className="text-3xl font-bold">{title}</h1>
                        <p className="text-muted-foreground">{description}</p>
                    </div>

                    {children}
                </div>
            </main>
        </div>
    );
}
