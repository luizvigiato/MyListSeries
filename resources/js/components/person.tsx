import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';

export type PublicProfile = { id: number; name: string; avatar: string | null };

/** Avatar + name of another user (only public data). */
export default function Person({
    user,
    className,
    children,
}: {
    user: PublicProfile;
    className?: string;
    children?: React.ReactNode;
}) {
    const getInitials = useInitials();

    return (
        <div className={cn('flex min-w-0 items-center gap-3', className)}>
            <Avatar className="size-10">
                {user.avatar && <AvatarImage src={user.avatar} alt="" />}
                <AvatarFallback className="bg-secondary text-sm">
                    {getInitials(user.name)}
                </AvatarFallback>
            </Avatar>
            <div className="min-w-0 flex-1">
                <p className="truncate font-medium">{user.name}</p>
                {children}
            </div>
        </div>
    );
}
