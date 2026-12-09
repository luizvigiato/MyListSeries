import { Form, Head, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PhoneInput from '@/components/phone-input';
import ImageInput from '@/components/image-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { locales, useTranslation } from '@/lib/i18n';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
};

export default function Profile() {
    const { auth } = usePage<PageProps>().props;
    const { locale, t } = useTranslation();

    return (
        <>
            <Head title={t('settings.profile.title')} />

            <h1 className="sr-only">{t('settings.profile.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('settings.profile.heading')}
                    description={t('settings.profile.description')}
                />

                <Form
                    noValidate
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">{t('common.name')}</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder={t('common.full_name')}
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('common.email_address')}
                                </Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder={t('common.email_address')}
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="phone">
                                    {t('common.phone')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        {t('common.optional')}
                                    </span>
                                </Label>
                                <PhoneInput
                                    id="phone"
                                    name="phone"
                                    defaultValue={auth.user.phone as string}
                                />
                                <InputError message={errors.phone} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="photo">
                                    {t('common.photo')}
                                </Label>
                                <ImageInput
                                    id="photo"
                                    name="photo"
                                    variant="avatar"
                                    current={auth.user.avatar}
                                    error={errors.photo}
                                />
                                {auth.user.avatar && (
                                    <div className="flex items-center gap-2">
                                        <Checkbox
                                            id="remove_photo"
                                            name="remove_photo"
                                            value="1"
                                        />
                                        <Label
                                            htmlFor="remove_photo"
                                            className="font-normal"
                                        >
                                            {t('photo.remove')}
                                        </Label>
                                    </div>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="locale">
                                    {t('locale.label')}
                                </Label>
                                <Select
                                    name="locale"
                                    defaultValue={
                                        (auth.user.locale as string) ?? locale
                                    }
                                >
                                    <SelectTrigger
                                        id="locale"
                                        className="w-full"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {locales.map((option) => (
                                            <SelectItem
                                                key={option}
                                                value={option}
                                                lang={option.replace('_', '-')}
                                            >
                                                {t(`locale.${option}`)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.locale} />
                            </div>

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    {t('common.save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'settings.profile.title',
            href: edit(),
        },
    ],
};
