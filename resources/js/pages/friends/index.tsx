import { Head, Link, router, usePage } from '@inertiajs/react';
import { Check, Search, UserPlus, Users, X } from 'lucide-react';
import FriendController from '@/actions/App/Http/Controllers/FriendController';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import type { PublicProfile } from '@/components/person';
import Person from '@/components/person';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/friends';

type Entry = { id: number; user: PublicProfile };
type Result = PublicProfile & {
    friendship_id: number | null;
    status: 'none' | 'friend' | 'incoming' | 'outgoing';
};

const options = { preserveScroll: true, preserveState: true };

export default function FriendsIndex({
    friends,
    incoming,
    outgoing,
    q,
    results,
}: {
    friends: Entry[];
    incoming: Entry[];
    outgoing: Entry[];
    q: string;
    results: Result[];
}) {
    const { t } = useTranslation();
    const { errors } = usePage().props;

    const ask = (user: number) =>
        router.post(FriendController.store.url(user), {}, options);
    const accept = (id: number) =>
        router.patch(FriendController.update.url(id), {}, options);
    const remove = (id: number) =>
        router.delete(FriendController.destroy.url(id), options);

    return (
        <>
            <Head title={t('nav.friends')} />
            <div className="mx-auto flex w-full max-w-2xl flex-col gap-8 p-4 md:p-8">
                <h1 className="text-3xl font-bold">{t('nav.friends')}</h1>

                <section aria-labelledby="find" className="grid gap-3">
                    <h2 id="find" className="sr-only">
                        {t('friends.find')}
                    </h2>
                    <form
                        role="search"
                        className="relative"
                        onSubmit={(event) => {
                            event.preventDefault();
                            const input =
                                event.currentTarget.elements.namedItem('q');
                            router.get(
                                index.url({
                                    query: {
                                        q:
                                            (
                                                input as HTMLInputElement
                                            ).value.trim() || undefined,
                                    },
                                }),
                                {},
                                options,
                            );
                        }}
                    >
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            name="q"
                            defaultValue={q}
                            aria-label={t('friends.find')}
                            placeholder={t('friends.find')}
                            className="pl-9"
                        />
                    </form>
                    <InputError message={errors.friend} />
                    {q.length >= 3 && results.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            {t('friends.no_results')}
                        </p>
                    )}
                    {q.length > 0 && q.length < 3 && (
                        <p className="text-sm text-muted-foreground">
                            {t('friends.min_letters')}
                        </p>
                    )}
                    {results.length > 0 && (
                        <ul className="grid gap-2">
                            {results.map((result) => (
                                <li
                                    key={result.id}
                                    className="flex items-center gap-3 rounded-xl border bg-card p-3"
                                >
                                    <Person user={result} />
                                    {result.status === 'none' && (
                                        <Button
                                            size="sm"
                                            onClick={() => ask(result.id)}
                                        >
                                            <UserPlus />
                                            {t('friends.add')}
                                        </Button>
                                    )}
                                    {result.status === 'incoming' && (
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                accept(result.friendship_id!)
                                            }
                                        >
                                            <Check />
                                            {t('friends.accept')}
                                        </Button>
                                    )}
                                    {result.status === 'outgoing' && (
                                        <span className="text-sm text-muted-foreground">
                                            {t('friends.sent')}
                                        </span>
                                    )}
                                    {result.status === 'friend' && (
                                        <span className="text-sm text-muted-foreground">
                                            {t('friends.already')}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                {incoming.length > 0 && (
                    <Section id="incoming" title={t('friends.incoming')}>
                        {incoming.map((entry) => (
                            <Row key={entry.id} user={entry.user}>
                                <Button
                                    size="sm"
                                    onClick={() => accept(entry.id)}
                                >
                                    <Check />
                                    {t('friends.accept')}
                                </Button>
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    aria-label={`${t('friends.decline')}: ${entry.user.name}`}
                                    onClick={() => remove(entry.id)}
                                >
                                    <X />
                                </Button>
                            </Row>
                        ))}
                    </Section>
                )}

                {outgoing.length > 0 && (
                    <Section id="outgoing" title={t('friends.outgoing')}>
                        {outgoing.map((entry) => (
                            <Row key={entry.id} user={entry.user}>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => remove(entry.id)}
                                >
                                    {t('friends.cancel')}
                                </Button>
                            </Row>
                        ))}
                    </Section>
                )}

                <Section id="friends-list" title={t('friends.mine')}>
                    {friends.length === 0 ? (
                        <li className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-8 text-center">
                            <Users className="size-10 text-muted-foreground" />
                            <p className="max-w-sm text-muted-foreground">
                                {t('friends.empty')}
                            </p>
                        </li>
                    ) : (
                        friends.map((entry) => (
                            <Row
                                key={entry.id}
                                user={entry.user}
                                href={FriendController.show.url(entry.user.id)}
                            >
                                <ConfirmDialog
                                    title={t('friends.remove_title', {
                                        name: entry.user.name,
                                    })}
                                    description={t(
                                        'friends.remove_description',
                                    )}
                                    confirmLabel={t('friends.remove')}
                                    onConfirm={() => remove(entry.id)}
                                    trigger={
                                        <Button size="sm" variant="ghost">
                                            {t('friends.remove')}
                                        </Button>
                                    }
                                />
                            </Row>
                        ))
                    )}
                </Section>
            </div>
        </>
    );
}

function Section({
    id,
    title,
    children,
}: {
    id: string;
    title: string;
    children: React.ReactNode;
}) {
    return (
        <section aria-labelledby={id} className="grid gap-3">
            <h2 id={id} className="text-xl font-bold">
                {title}
            </h2>
            <ul className="grid gap-2">{children}</ul>
        </section>
    );
}

function Row({
    user,
    href,
    children,
}: {
    user: PublicProfile;
    href?: string;
    children: React.ReactNode;
}) {
    return (
        <li className="flex items-center gap-2 rounded-xl border bg-card p-3">
            {href ? (
                <Link
                    href={href}
                    className="min-w-0 flex-1 rounded-md hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <Person user={user} />
                </Link>
            ) : (
                <Person user={user} className="flex-1" />
            )}
            {children}
        </li>
    );
}

FriendsIndex.layout = {
    breadcrumbs: [{ title: 'nav.friends', href: index() }],
};
