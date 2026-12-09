export type SeriesFormData = {
    id: number;
    name: string;
    stream: string | null;
    season: number;
    episode: number;
    rating: number | null;
    comment: string | null;
    is_public: boolean;
    cover_url: string | null;
};
