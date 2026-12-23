import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import MangaController from '@/actions/App/Http/Controllers/MangaController';
import ConfirmDialog from '@/components/confirm-dialog';
import CoverSearch from '@/components/cover-search';
import ImageInput from '@/components/image-input';
import InputError from '@/components/input-error';
import RatingInput from '@/components/rating-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import type { MangaFormData } from '@/types';

export default function MangaForm({
    manga,
    fromNote = null,
}: {
    manga: MangaFormData | null;
    /** "Found it → add" from a note: prefills the name; the note is removed on save. */
    fromNote?: { id: number; content: string } | null;
}) {
    const { t } = useTranslation();
    /** AniList cover picked in the form; the server downloads it on save. */
    const [remoteCover, setRemoteCover] = useState<string | null>(null);
    const title = t(
        manga ? 'manga.form.edit_title' : 'manga.form.create_title',
    );
    const action = manga
        ? MangaController.update.form(manga.id)
        : MangaController.store.form();

    return (
        <>
            <Head title={title} />
            <div className="mx-auto w-full max-w-xl p-4 md:p-8">
                <h1 className="mb-6 text-3xl font-bold">{title}</h1>

                <Form
                    noValidate
                    {...action}
                    className="grid gap-6"
                    disableWhileProcessing
                >
                    {({ processing, errors }) => (
                        <>
                            {fromNote && (
                                <input
                                    type="hidden"
                                    name="from_note"
                                    value={fromNote.id}
                                />
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    {t('manga.field.name')}
                                </Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    maxLength={150}
                                    autoFocus={!manga}
                                    defaultValue={
                                        manga?.name ?? fromNote?.content
                                    }
                                    placeholder={t(
                                        'manga.field.name_placeholder',
                                    )}
                                    aria-invalid={!!errors.name}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="chapter">
                                    {t('manga.field.chapter')}
                                </Label>
                                <Input
                                    id="chapter"
                                    name="chapter"
                                    type="number"
                                    inputMode="numeric"
                                    min={0}
                                    defaultValue={manga?.chapter ?? 0}
                                    aria-describedby="chapter-hint"
                                    aria-invalid={!!errors.chapter}
                                />
                                <p
                                    id="chapter-hint"
                                    className="text-xs text-muted-foreground"
                                >
                                    {t('manga.field.chapter_hint')}
                                </p>
                                <InputError message={errors.chapter} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="reading_url">
                                    {t('manga.field.reading_url')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        {t('common.optional')}
                                    </span>
                                </Label>
                                <Input
                                    id="reading_url"
                                    name="reading_url"
                                    type="url"
                                    inputMode="url"
                                    maxLength={2000}
                                    placeholder="https://…"
                                    defaultValue={manga?.reading_url ?? ''}
                                    aria-invalid={!!errors.reading_url}
                                />
                                <InputError message={errors.reading_url} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="source">
                                    {t('manga.field.source')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        {t('common.optional')}
                                    </span>
                                </Label>
                                <Input
                                    id="source"
                                    name="source"
                                    maxLength={50}
                                    placeholder={t(
                                        'manga.field.source_placeholder',
                                    )}
                                    defaultValue={manga?.source ?? ''}
                                    aria-describedby="source-hint"
                                    aria-invalid={!!errors.source}
                                />
                                <p
                                    id="source-hint"
                                    className="text-xs text-muted-foreground"
                                >
                                    {t('manga.field.source_hint')}
                                </p>
                                <InputError message={errors.source} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="cover">
                                    {t('manga.field.cover')}
                                </Label>
                                <ImageInput
                                    id="cover"
                                    name="cover"
                                    variant="poster"
                                    current={remoteCover ?? manga?.cover_url}
                                    error={errors.cover}
                                />
                                <CoverSearch
                                    type="manga"
                                    nameInputId="name"
                                    selected={remoteCover}
                                    onSelect={setRemoteCover}
                                />
                                <Label
                                    htmlFor="cover_remote"
                                    className="font-normal text-muted-foreground"
                                >
                                    {t('covers.url_label')}
                                </Label>
                                <Input
                                    id="cover_remote"
                                    name="cover_remote"
                                    type="url"
                                    inputMode="url"
                                    placeholder="https://…"
                                    value={remoteCover ?? ''}
                                    onChange={(event) =>
                                        setRemoteCover(
                                            event.target.value.trim() || null,
                                        )
                                    }
                                    aria-invalid={!!errors.cover_remote}
                                />
                                <InputError message={errors.cover_remote} />
                                {manga?.cover_url && (
                                    <div className="flex items-center gap-2">
                                        <Checkbox
                                            id="remove_cover"
                                            name="remove_cover"
                                            value="1"
                                        />
                                        <Label
                                            htmlFor="remove_cover"
                                            className="font-normal"
                                        >
                                            {t('manga.field.remove_cover')}
                                        </Label>
                                    </div>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label id="rating-label">
                                    {t('manga.field.rating')}
                                </Label>
                                <RatingInput
                                    name="rating"
                                    labelledBy="rating-label"
                                    defaultValue={manga?.rating}
                                />
                                <InputError message={errors.rating} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="comment">
                                    {t('manga.field.comment')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        {t('common.optional')}
                                    </span>
                                </Label>
                                <textarea
                                    id="comment"
                                    name="comment"
                                    rows={4}
                                    maxLength={2000}
                                    defaultValue={manga?.comment ?? ''}
                                    placeholder={t(
                                        'manga.field.comment_placeholder',
                                    )}
                                    className="rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                                />
                                <InputError message={errors.comment} />
                            </div>

                            <div className="flex flex-wrap items-center gap-3">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {t('common.save')}
                                </Button>
                                {manga && (
                                    <ConfirmDialog
                                        title={t('manga.delete_title', {
                                            name: manga.name,
                                        })}
                                        description={t(
                                            'manga.delete_description',
                                        )}
                                        confirmLabel={t('common.delete')}
                                        onConfirm={() =>
                                            router.delete(
                                                MangaController.destroy.url(
                                                    manga.id,
                                                ),
                                            )
                                        }
                                        trigger={
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                className="ml-auto text-destructive-foreground"
                                            >
                                                {t('manga.delete')}
                                            </Button>
                                        }
                                    />
                                )}
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

MangaForm.layout = {
    breadcrumbs: [{ title: 'nav.mangas', href: MangaController.index() }],
};
