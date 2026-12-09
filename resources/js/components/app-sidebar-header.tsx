import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth, name } = usePage().props;
    const { t } = useTranslation();
    const getInitials = useInitials();

    return (
        <header className="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/50 px-4 pt-[env(safe-area-inset-top)] transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:pt-0">
            {/* Desktop: sidebar toggle + breadcrumbs. */}
            <div className="hidden items-center gap-2 md:flex">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            {/* Mobile: logo + avatar menu (profile, settings, log out). */}
            <Link
                href={dashboard()}
                className="flex items-center gap-2 md:hidden"
            >
                <AppLogoIcon className="size-8 rounded-md" />
                <span className="font-display text-lg font-bold tracking-tight">
                    {name}
                </span>
            </Link>
            <DropdownMenu>
                <DropdownMenuTrigger
                    className="ml-auto flex size-11 items-center justify-center rounded-full md:hidden"
                    aria-label={t('nav.account')}
                >
                    <Avatar className="size-8">
                        <AvatarImage src={auth.user.avatar} alt="" />
                        <AvatarFallback className="bg-secondary text-xs">
                            {getInitials(auth.user.name)}
                        </AvatarFallback>
                    </Avatar>
                </DropdownMenuTrigger>
                <DropdownMenuContent className="min-w-56" align="end">
                    <UserMenuContent user={auth.user} />
                </DropdownMenuContent>
            </DropdownMenu>
        </header>
    );
}
