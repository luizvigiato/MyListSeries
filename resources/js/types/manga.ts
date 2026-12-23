export type MangaCard = {
    id: number;
    name: string;
    /** Last chapter read. */
    chapter: number;
    /** Page where the user reads it; each manga tends to live on a different site. */
    reading_url: string | null;
    source: string | null;
    rating: number | null;
    cover_url: string | null;
    /** "Read it all". */
    finished: boolean;
};

export type MangaFormData = MangaCard & { comment: string | null };
