import { Link, usePage } from '@inertiajs/react';
import { AddMenu } from '@/components/add-menu';
import { InstallHint } from '@/components/install-hint';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { navItems, visibleNavItems } from '@/navigation';

/** Mobile-only tab bar (< 768px); sits above the iPhone home indicator. */
export function BottomNav() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { t } = useTranslation();

    return (
        <div className="fixed inset-x-0 bottom-0 z-40 md:hidden">
            <InstallHint />
            <nav
                aria-label={t('nav.main')}
                className="border-t bg-sidebar/95 pb-[env(safe-area-inset-bottom)] backdrop-blur"
            >
                <ul className="flex h-16 items-center">
                    {visibleNavItems(navItems, auth.can).map((item) => {
                        const active = isCurrentOrParentUrl(item.href);
                        const Icon = item.icon!;

                        return (
                            <li
                                key={item.title}
                                className="flex flex-1 justify-center"
                            >
                                {item.primary ? (
                                    <AddMenu side="top" align="center">
                                        <button
                                            type="button"
                                            aria-label={t(item.title)}
                                            className="flex size-12 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-sm"
                                        >
                                            <Icon
                                                className="size-6"
                                                strokeWidth={2.5}
                                            />
                                        </button>
                                    </AddMenu>
                                ) : (
                                    <Link
                                        href={item.href}
                                        aria-current={
                                            active ? 'page' : undefined
                                        }
                                        className={cn(
                                            'flex min-h-11 min-w-14 flex-col items-center justify-center gap-0.5 text-center text-[0.6875rem] leading-tight',
                                            active
                                                ? 'font-semibold text-foreground'
                                                : 'text-muted-foreground',
                                        )}
                                    >
                                        <Icon
                                            className={cn(
                                                'size-5',
                                                active && 'text-primary',
                                            )}
                                        />
                                        {t(item.title)}
                                    </Link>
                                )}
                            </li>
                        );
                    })}
                </ul>
            </nav>
        </div>
    );
}
