export type Progress = { season: number; episode: number };

/** Same rule as the server: next season starts at episode 1. */
export function advance<T extends Progress>(
    series: T,
    kind: 'episode' | 'season',
): T {
    return kind === 'episode'
        ? { ...series, episode: series.episode + 1 }
        : { ...series, season: series.season + 1, episode: 1 };
}

/** "4.2" / "4,2" depending on the app language. */
export function formatRating(locale: string, value: number): string {
    return new Intl.NumberFormat(locale.replace('_', '-'), {
        minimumFractionDigits: 1,
        maximumFractionDigits: 1,
    }).format(value);
}

/** Who the average covers: "you and 2 friends" / "1 friend". */
export function ratingAudienceKey(rating: {
    count: number;
    includes_me: boolean;
}): string {
    const plural = rating.count === 1 ? 'one' : 'other';

    return rating.includes_me
        ? `series.you_and_friends_${plural}`
        : `series.friends_${plural}`;
}
