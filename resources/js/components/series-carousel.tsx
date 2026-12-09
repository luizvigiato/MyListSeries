import type { ReactNode } from 'react';

/** Horizontal row of poster cards: native scroll with snap (touch, wheel, keyboard). */
export default function SeriesCarousel({
    id,
    title,
    action,
    children,
}: {
    id: string;
    title: string;
    action?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section aria-labelledby={id} className="grid gap-3">
            <div className="flex items-baseline justify-between gap-4">
                <h2 id={id} className="text-xl font-bold">
                    {title}
                </h2>
                {action}
            </div>
            <ul className="-mx-4 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 md:-mx-8 md:scroll-px-8 md:px-8">
                {children}
            </ul>
        </section>
    );
}

export function CarouselItem({ children }: { children: ReactNode }) {
    return <li className="w-36 shrink-0 snap-start md:w-44">{children}</li>;
}
