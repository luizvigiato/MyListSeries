import { TriangleAlert } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useTranslation } from '@/lib/i18n';

/**
 * Themed replacement for window.confirm on destructive actions: centered
 * dialog over a blurred page. Focus starts on Cancel so Enter never deletes
 * by accident.
 */
export default function ConfirmDialog({
    trigger,
    title,
    description,
    confirmLabel,
    onConfirm,
}: {
    trigger: React.ReactNode;
    title: string;
    description?: string;
    confirmLabel: string;
    onConfirm: () => void;
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const cancel = useRef<HTMLButtonElement>(null);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent
                role="alertdialog"
                className="max-w-sm gap-6 text-center sm:max-w-sm"
                onOpenAutoFocus={(event) => {
                    event.preventDefault();
                    cancel.current?.focus();
                }}
            >
                <div className="mx-auto flex size-12 items-center justify-center rounded-full bg-destructive/15 text-destructive-foreground">
                    <TriangleAlert className="size-6" aria-hidden />
                </div>
                <div className="grid gap-2">
                    <DialogTitle className="font-display text-xl font-bold">
                        {title}
                    </DialogTitle>
                    {description && (
                        <DialogDescription>{description}</DialogDescription>
                    )}
                </div>
                <div className="grid grid-cols-2 gap-2">
                    <Button
                        ref={cancel}
                        variant="secondary"
                        onClick={() => setOpen(false)}
                    >
                        {t('common.cancel')}
                    </Button>
                    <Button
                        variant="destructive"
                        onClick={() => {
                            setOpen(false);
                            onConfirm();
                        }}
                    >
                        {confirmLabel}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
