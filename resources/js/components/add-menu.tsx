import { Link } from '@inertiajs/react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/lib/i18n';
import { addOptions } from '@/navigation';

/** The "+" button asks what to add: a series or a manga. `children` is the trigger. */
export function AddMenu({
    children,
    side,
    align,
}: {
    children: React.ReactNode;
    side?: 'top' | 'right' | 'bottom' | 'left';
    align?: 'start' | 'center' | 'end';
}) {
    const { t } = useTranslation();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>{children}</DropdownMenuTrigger>
            <DropdownMenuContent side={side} align={align} className="min-w-44">
                {addOptions.map((option) => (
                    <DropdownMenuItem key={option.title} asChild>
                        <Link href={option.href}>
                            <option.icon />
                            {t(option.title)}
                        </Link>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
