import { Form, Head, Link, router } from '@inertiajs/react';
import {
    BookOpen,
    Check,
    List,
    NotebookPen,
    Pencil,
    Plus,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import NoteController from '@/actions/App/Http/Controllers/NoteController';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/notes';
import { create as createManga } from '@/routes/mangas';
import { create as createSeries } from '@/routes/series';

type Note = { id: number; content: string };

export default function NotesIndex({ notes }: { notes: Note[] }) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState<number | null>(null);

    function destroy(note: Note) {
        router.delete(NoteController.destroy.url(note.id), {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title={t('nav.notes')} />
            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4 md:p-8">
                <h1 className="text-3xl font-bold">{t('nav.notes')}</h1>

                <Form
                    noValidate
                    {...NoteController.store.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="grid gap-2"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="flex gap-2">
                                <Input
                                    name="content"
                                    maxLength={500}
                                    autoComplete="off"
                                    aria-label={t('notes.placeholder')}
                                    placeholder={t('notes.placeholder')}
                                />
                                <Button type="submit" disabled={processing}>
                                    <Plus />
                                    <span className="sr-only sm:not-sr-only">
                                        {t('notes.add')}
                                    </span>
                                </Button>
                            </div>
                            <InputError message={errors.content} />
                        </>
                    )}
                </Form>

                {notes.length === 0 ? (
                    <section className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-8 text-center">
                        <NotebookPen className="size-10 text-muted-foreground" />
                        <p className="max-w-sm text-muted-foreground">
                            {t('notes.empty')}
                        </p>
                    </section>
                ) : (
                    <ul className="grid gap-2">
                        {notes.map((note) => (
                            <li
                                key={note.id}
                                className="rounded-xl border bg-card p-3"
                            >
                                {editing === note.id ? (
                                    <Form
                                        noValidate
                                        {...NoteController.update.form(note.id)}
                                        options={{ preserveScroll: true }}
                                        onSuccess={() => setEditing(null)}
                                        className="grid gap-2"
                                    >
                                        {({ processing, errors }) => (
                                            <>
                                                <div className="flex gap-2">
                                                    <Input
                                                        name="content"
                                                        defaultValue={
                                                            note.content
                                                        }
                                                        maxLength={500}
                                                        autoFocus
                                                        aria-label={t(
                                                            'notes.edit',
                                                        )}
                                                        onKeyDown={(event) =>
                                                            event.key ===
                                                                'Escape' &&
                                                            setEditing(null)
                                                        }
                                                    />
                                                    <Button
                                                        type="submit"
                                                        size="icon"
                                                        disabled={processing}
                                                        aria-label={t(
                                                            'common.save',
                                                        )}
                                                    >
                                                        <Check />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="icon"
                                                        variant="ghost"
                                                        aria-label={t(
                                                            'common.cancel',
                                                        )}
                                                        onClick={() =>
                                                            setEditing(null)
                                                        }
                                                    >
                                                        <X />
                                                    </Button>
                                                </div>
                                                <InputError
                                                    message={errors.content}
                                                />
                                            </>
                                        )}
                                    </Form>
                                ) : (
                                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                        <p className="flex-1 break-words">
                                            {note.content}
                                        </p>
                                        <div className="flex items-center gap-1">
                                            {/* Series or manga: the note becomes either. */}
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button size="sm">
                                                        {t('notes.found_it')}
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    <DropdownMenuItem asChild>
                                                        <Link
                                                            href={createSeries.url(
                                                                {
                                                                    query: {
                                                                        from_note:
                                                                            note.id,
                                                                    },
                                                                },
                                                            )}
                                                        >
                                                            <List />
                                                            {t(
                                                                'notes.add_series',
                                                            )}
                                                        </Link>
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem asChild>
                                                        <Link
                                                            href={createManga.url(
                                                                {
                                                                    query: {
                                                                        from_note:
                                                                            note.id,
                                                                    },
                                                                },
                                                            )}
                                                        >
                                                            <BookOpen />
                                                            {t(
                                                                'notes.add_manga',
                                                            )}
                                                        </Link>
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                aria-label={t('notes.edit')}
                                                onClick={() =>
                                                    setEditing(note.id)
                                                }
                                            >
                                                <Pencil />
                                            </Button>
                                            <ConfirmDialog
                                                title={t(
                                                    'notes.delete_confirm',
                                                )}
                                                description={note.content}
                                                confirmLabel={t(
                                                    'common.delete',
                                                )}
                                                onConfirm={() => destroy(note)}
                                                trigger={
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        aria-label={t(
                                                            'notes.delete',
                                                        )}
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                }
                                            />
                                        </div>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

NotesIndex.layout = {
    breadcrumbs: [{ title: 'nav.notes', href: index() }],
};
