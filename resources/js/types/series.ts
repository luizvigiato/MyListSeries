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

/** Group average: my rating (if any) + friends' public ratings; `count` is friends. */
export type FriendsRating = {
    average: number;
    count: number;
    includes_me: boolean;
};

export type SeriesCardData = {
    id: number;
    friends_rating?: FriendsRating | null;
    name: string;
    stream: string | null;
    season: number;
    episode: number;
    rating: number | null;
    is_public: boolean;
    cover_url: string | null;
    /** "Watched it all": left out of "Continue watching". */
    finished: boolean;
};
