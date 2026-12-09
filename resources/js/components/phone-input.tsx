import type { ComponentProps } from 'react';
import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { formatPhone } from '@/lib/phone';

/** Phone field that starts with +55 and masks Brazilian numbers while typing. */
export default function PhoneInput({
    defaultValue,
    ...props
}: Omit<ComponentProps<typeof Input>, 'value' | 'onChange' | 'type'> & {
    defaultValue?: string | null;
}) {
    const [value, setValue] = useState(formatPhone(defaultValue || '+55'));

    return (
        <Input
            type="tel"
            inputMode="tel"
            autoComplete="tel"
            value={value}
            onChange={(event) => setValue(formatPhone(event.target.value))}
            {...props}
        />
    );
}
