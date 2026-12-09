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
