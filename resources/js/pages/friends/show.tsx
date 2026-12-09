import { Head } from '@inertiajs/react';
import type { PublicProfile } from '@/components/person';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import SeriesCard from '@/components/series-card';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/friends';
import type { SeriesCardData } from '@/types';

export default function FriendShow({
    friend,
    series,
}: {
    friend: PublicProfile;
    series: SeriesCardData[];
}) {
    const { t } = useTranslation();
    const getInitials = useInitials();

    return (
        <>
            <Head title={friend.name} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <header className="flex items-center gap-4">
                    <Avatar className="size-16">
                        {friend.avatar && (
                            <AvatarImage src={friend.avatar} alt="" />
                        )}
                        <AvatarFallback className="bg-secondary text-lg">
                            {getInitials(friend.name)}
                        </AvatarFallback>
                    </Avatar>
                    <div>
                        <h1 className="text-3xl font-bold">{friend.name}</h1>
                        <p className="text-muted-foreground">
                            {t('friends.public_series', {
                                count: series.length,
                            })}
                        </p>
                    </div>
                </header>

                {series.length === 0 ? (
                    <p className="py-12 text-center text-muted-foreground">
                        {t('friends.no_public_series')}
                    </p>
                ) : (
                    <div className="grid grid-cols-2 gap-x-4 gap-y-6 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 2xl:grid-cols-6">
                        {series.map((item) => (
                            <SeriesCard key={item.id} series={item} readOnly />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

FriendShow.layout = {
    breadcrumbs: [{ title: 'nav.friends', href: index() }],
};
