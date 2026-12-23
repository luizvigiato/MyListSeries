import { BookOpen, Home, List, NotebookPen, Plus, Users } from 'lucide-react';
import { dashboard } from '@/routes';
import { index as mangas } from '@/routes/mangas';
import { index as friends } from '@/routes/friends';
import { index as notes } from '@/routes/notes';
import { create as addSeries, index as series } from '@/routes/series';
import type { NavItem } from '@/types';

export type AppNavItem = NavItem & {
    /** Permission name required to see the item; absent = everyone. */
    can?: string;
    /** The "+ Add" action: highlighted in both menus. */
    primary?: boolean;
};

/** Single source for the sidebar and the bottom bar, in bottom-bar order. */
export const navItems: AppNavItem[] = [
    { title: 'nav.dashboard', href: dashboard(), icon: Home },
    { title: 'nav.series', href: series(), icon: List },
    { title: 'nav.mangas', href: mangas(), icon: BookOpen },
    { title: 'nav.add', href: addSeries(), icon: Plus, primary: true },
    { title: 'nav.friends', href: friends(), icon: Users },
    { title: 'nav.notes', href: notes(), icon: NotebookPen },
];

export function visibleNavItems<T extends { can?: string }>(
    items: T[],
    can: string[],
): T[] {
    return items.filter((item) => !item.can || can.includes(item.can));
}
