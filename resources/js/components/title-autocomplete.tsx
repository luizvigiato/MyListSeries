import { useEffect, useId, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { search } from '@/routes/titles';

export type TitleSuggestion = { id: number; name: string };

/**
 * Series name field with catalog suggestions (WAI-ARIA combobox, list
 * autocomplete). Typing something new is fine: the server creates the title.
 */
export default function TitleAutocomplete({
    id,
    name,
    defaultValue = '',
    onPick,
    ...props
}: {
    id: string;
    name: string;
    defaultValue?: string;
    onPick?: (title: TitleSuggestion | null) => void;
} & Pick<
    React.ComponentProps<'input'>,
    'autoFocus' | 'placeholder' | 'required' | 'aria-describedby'
>) {
    const { t } = useTranslation();
    const listId = useId();
    const [value, setValue] = useState(defaultValue);
    const [options, setOptions] = useState<TitleSuggestion[]>([]);
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);
    const typed = useRef(false);

    useEffect(() => {
        const query = value.trim();

        if (!typed.current || query.length < 2) {
            setOptions([]);

            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => {
            fetch(search.url({ query: { q: query } }), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then((response) => (response.ok ? response.json() : []))
                .then((titles: TitleSuggestion[]) => {
                    setOptions(titles);
                    setActive(-1);
                    setOpen(titles.length > 0);
                })
                .catch(() => {});
        }, 300);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [value]);

    function pick(title: TitleSuggestion) {
        typed.current = false;
        setValue(title.name);
        setOpen(false);
        onPick?.(title);
    }

    function onKeyDown(event: React.KeyboardEvent<HTMLInputElement>) {
        if (event.key === 'ArrowDown' && options.length) {
            event.preventDefault();
            setOpen(true);
            setActive((index) => (index + 1) % options.length);
        } else if (event.key === 'ArrowUp' && options.length) {
            event.preventDefault();
            setOpen(true);
            setActive((index) => (index <= 0 ? options.length - 1 : index - 1));
        } else if (event.key === 'Enter' && open && active >= 0) {
            event.preventDefault();
            pick(options[active]);
        } else if (event.key === 'Escape' && open) {
            event.preventDefault();
            setOpen(false);
        }
    }

    const expanded = open && options.length > 0;

    return (
        <div className="relative">
            <Input
                id={id}
                name={name}
                value={value}
                autoComplete="off"
                role="combobox"
                aria-autocomplete="list"
                aria-expanded={expanded}
                aria-controls={listId}
                aria-activedescendant={
                    expanded && active >= 0 ? `${listId}-${active}` : undefined
                }
                onChange={(event) => {
                    typed.current = true;
                    setValue(event.target.value);
                    onPick?.(null);
                }}
                onKeyDown={onKeyDown}
                onBlur={() => setOpen(false)}
                {...props}
            />
            <ul
                id={listId}
                role="listbox"
                aria-label={t('series.suggestions')}
                hidden={!expanded}
                className="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md"
            >
                {options.map((option, index) => (
                    <li
                        key={option.id}
                        id={`${listId}-${index}`}
                        role="option"
                        aria-selected={index === active}
                        // mousedown keeps focus in the input (blur would close the list first).
                        onMouseDown={(event) => {
                            event.preventDefault();
                            pick(option);
                        }}
                        onMouseEnter={() => setActive(index)}
                        className={cn(
                            'cursor-pointer rounded-sm px-2 py-1.5 text-sm',
                            index === active && 'bg-accent',
                        )}
                    >
                        {option.name}
                    </li>
                ))}
            </ul>
        </div>
    );
}
