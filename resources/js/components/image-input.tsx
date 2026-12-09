import { Camera } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useTranslation } from '@/lib/i18n';

const MAX_BYTES = 5 * 1024 * 1024;
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];
export const DEFAULT_COVER = '/images/default-cover.webp';

/**
 * Image picker with a preview: round for the profile photo, 2:3 poster for
 * covers. Checks type and size before sending only to fail fast; the backend
 * has the final word.
 */
export default function ImageInput({
    id,
    name,
    variant,
    current,
    error,
}: {
    id: string;
    name: string;
    variant: 'avatar' | 'poster';
    current?: string | null;
    error?: string;
}) {
    const { t } = useTranslation();
    const [preview, setPreview] = useState<string | null>(null);
    const [localError, setLocalError] = useState<string>();

    useEffect(
        () => () => {
            if (preview) {
                URL.revokeObjectURL(preview);
            }
        },
        [preview],
    );

    function onChange(event: React.ChangeEvent<HTMLInputElement>) {
        const file = event.target.files?.[0];
        setLocalError(undefined);
        setPreview(null);

        if (!file) {
            return;
        }

        if (!TYPES.includes(file.type) || file.size > MAX_BYTES) {
            setLocalError(t('image.invalid'));
            event.target.value = '';

            return;
        }

        setPreview(URL.createObjectURL(file));
    }

    const src = preview ?? current ?? undefined;

    return (
        <div className="grid gap-2">
            <div className="flex items-center gap-4">
                {variant === 'avatar' ? (
                    <Avatar className="size-16">
                        {src && <AvatarImage src={src} alt="" />}
                        <AvatarFallback className="bg-secondary">
                            <Camera className="size-6 text-muted-foreground" />
                        </AvatarFallback>
                    </Avatar>
                ) : (
                    <img
                        src={src ?? DEFAULT_COVER}
                        alt=""
                        className="aspect-2/3 w-20 rounded-md object-cover"
                    />
                )}
                <label
                    htmlFor={id}
                    className="cursor-pointer rounded-md border px-3 py-2 text-sm font-medium focus-within:ring-[3px] focus-within:ring-ring/50 hover:bg-accent"
                >
                    {t(src ? 'image.change' : 'image.choose')}
                    <input
                        id={id}
                        name={name}
                        type="file"
                        accept={TYPES.join(',')}
                        className="sr-only"
                        onChange={onChange}
                    />
                </label>
            </div>
            <p className="text-xs text-muted-foreground">{t('image.hint')}</p>
            <InputError message={localError ?? error} />
        </div>
    );
}
