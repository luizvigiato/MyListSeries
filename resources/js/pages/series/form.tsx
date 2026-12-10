import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import SeriesController from '@/actions/App/Http/Controllers/SeriesController';
import ConfirmDialog from '@/components/confirm-dialog';
import CoverSearch from '@/components/cover-search';
import ImageInput from '@/components/image-input';
import InputError from '@/components/input-error';
import RatingInput from '@/components/rating-input';
import TitleAutocomplete from '@/components/title-autocomplete';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import { create, edit } from '@/routes/series';
import type { SeriesFormData } from '@/types';

// Free text; these only feed the browser's suggestion list.
const STREAMS = [
    'Netflix',
    'Crunchyroll',
    'Prime Video',
    'Disney+',
    'Max',
    'Globoplay',
    'Apple TV+',
];

export default function SeriesForm({
    series,
    myTitles,
    fromNote = null,
    copyFrom = null,
}: {
    series: SeriesFormData | null;
    /** Note the user is turning into a series; deleted when saved. */
    fromNote?: { id: number; content: string } | null;
    /** Friend's series being added to my list; its cover is copied on save. */
    copyFrom?: {
        id: number;
        name: string;
        stream: string | null;
        cover_url: string | null;
    } | null;
    /** title_id => series_id already in the user's list. */
    myTitles: Record<number, number>;
}) {
    const { t } = useTranslation();
    const [duplicateOf, setDuplicateOf] = useState<number | null>(null);
    /** AniList cover picked in the form; the server downloads it on save. */
    const [remoteCover, setRemoteCover] = useState<string | null>(null);
    const title = t(
        series ? 'series.form.edit_title' : 'series.form.create_title',
    );
    const action = series
        ? SeriesController.update.form(series.id)
        : SeriesController.store.form();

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
                            {copyFrom && (
                                <input
                                    type="hidden"
                                    name="copy_from"
                                    value={copyFrom.id}
                                />
                            )}
                            {fromNote && (
                                <input
                                    type="hidden"
                                    name="from_note"
                                    value={fromNote.id}
                                />
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    {t('series.field.name')}
                                </Label>
                                <TitleAutocomplete
                                    id="name"
                                    name="name"
                                    required
                                    autoFocus={!series}
                                    defaultValue={
                                        series?.name ??
                                        copyFrom?.name ??
                                        fromNote?.content
                                    }
                                    placeholder={t(
                                        'series.field.name_placeholder',
                                    )}
                                    onPick={(title) => {
                                        const existing =
                                            title && myTitles[title.id];

                                        setDuplicateOf(
                                            existing && existing !== series?.id
                                                ? existing
                                                : null,
                                        );
                                    }}
                                />
                                <InputError
                                    message={
                                        errors.name ??
                                        (duplicateOf
                                            ? t('series.already_in_list')
                                            : undefined)
                                    }
                                />
                                {(duplicateOf || errors.existing_series) && (
                                    <Link
                                        href={edit.url(
                                            duplicateOf ??
                                                Number(errors.existing_series),
                                        )}
                                        className="text-sm font-medium underline underline-offset-4"
                                    >
                                        {t('series.open_existing')}
                                    </Link>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="stream">
                                    {t('series.field.stream')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        {t('common.optional')}
                                    </span>
                                </Label>
                                <Input
                                    id="stream"
                                    name="stream"
                                    list="stream-options"
                                    maxLength={50}
                                    defaultValue={
                                        series?.stream ?? copyFrom?.stream ?? ''
                                    }
                                />
                                <datalist id="stream-options">
                                    {STREAMS.map((stream) => (
                                        <option key={stream} value={stream} />
                                    ))}
                                </datalist>
                                <InputError message={errors.stream} />
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="season">
                                        {t('series.field.season')}
                                    </Label>
                                    <Input
                                        id="season"
                                        name="season"
                                        type="number"
                                        inputMode="numeric"
                                        min={1}
                                        defaultValue={series?.season ?? 1}
                                    />
                                    <InputError message={errors.season} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="episode">
                                        {t('series.field.episode')}
                                    </Label>
                                    <Input
                                        id="episode"
                                        name="episode"
                                        type="number"
                                        inputMode="numeric"
                                        min={0}
                                        defaultValue={series?.episode ?? 0}
                                        aria-describedby="episode-hint"
                                    />
                                    <InputError message={errors.episode} />
                                </div>
                                <p
                                    id="episode-hint"
                                    className="col-span-2 -mt-2 text-xs text-muted-foreground"
                                >
                                    {t('series.field.episode_hint')}
                                </p>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="cover">
                                    {t('series.field.cover')}
                                </Label>
                                <ImageInput
                                    id="cover"
                                    name="cover"
                                    variant="poster"
                                    current={
                                        remoteCover ??
                                        series?.cover_url ??
                                        copyFrom?.cover_url
                                    }
                                    error={errors.cover}
                                />
                                <CoverSearch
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
                                {series?.cover_url && (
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
                                            {t('series.field.remove_cover')}
                                        </Label>
                                    </div>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label id="rating-label">
                                    {t('series.field.rating')}
                                </Label>
                                <RatingInput
                                    name="rating"
                                    labelledBy="rating-label"
                                    defaultValue={series?.rating}
                                />
                                <InputError message={errors.rating} />
                            </div>

                            <div className="flex items-start gap-3">
                                <Checkbox
                                    id="is_public"
                                    name="is_public"
                                    value="1"
                                    defaultChecked={series?.is_public}
                                    aria-describedby="is_public-hint"
                                    className="mt-0.5"
                                />
                                <div className="grid gap-1">
                                    <Label htmlFor="is_public">
                                        {t('series.field.public')}
                                    </Label>
                                    <p
                                        id="is_public-hint"
                                        className="text-xs text-muted-foreground"
                                    >
                                        {t('series.field.public_hint')}
                                    </p>
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="comment">
                                    {t('series.field.comment')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        {t('common.optional')}
                                    </span>
                                </Label>
                                <textarea
                                    id="comment"
                                    name="comment"
                                    rows={4}
                                    maxLength={2000}
                                    defaultValue={series?.comment ?? ''}
                                    placeholder={t(
                                        'series.field.comment_placeholder',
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
                                {series && (
                                    <ConfirmDialog
                                        title={t('series.delete_title', {
                                            name: series.name,
                                        })}
                                        description={t(
                                            'series.delete_description',
                                        )}
                                        confirmLabel={t('common.delete')}
                                        onConfirm={() =>
                                            router.delete(
                                                SeriesController.destroy.url(
                                                    series.id,
                                                ),
                                            )
                                        }
                                        trigger={
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                className="ml-auto text-destructive-foreground"
                                            >
                                                {t('series.delete')}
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

SeriesForm.layout = {
    breadcrumbs: [{ title: 'nav.add', href: create() }],
};
