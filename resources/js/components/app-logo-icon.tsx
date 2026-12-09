import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/images/logo.webp"
            alt=""
            width={512}
            height={512}
            className={cn('rounded-lg object-cover', className)}
            {...props}
        />
    );
}
