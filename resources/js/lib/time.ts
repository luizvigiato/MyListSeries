const UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 365 * 86400],
    ['month', 30 * 86400],
    ['week', 7 * 86400],
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
];

/** "2 hours ago" / "há 2 horas", from the browser's Intl (no strings to translate). */
export function timeAgo(locale: string, iso: string, now = new Date()): string {
    const format = new Intl.RelativeTimeFormat(locale.replace('_', '-'), {
        numeric: 'auto',
    });
    const seconds = (new Date(iso).getTime() - now.getTime()) / 1000;
    const [unit, size] = UNITS.find(
        ([, size]) => Math.abs(seconds) >= size,
    ) ?? ['second', 1];

    return unit === 'second'
        ? format.format(0, 'second')
        : format.format(Math.round(seconds / size), unit);
}
