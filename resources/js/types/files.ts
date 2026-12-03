export type UserFile = {
    id: number;
    name: string;
    mime_type: string | null;
    size: number;
    uploaded_at: string | null;
    active_links_count: number;
};

export type ShareLinkRow = {
    id: number;
    url: string;
    file_name: string;
    file_size: number;
    expires_at: string;
    is_expired: boolean;
    download_count: number;
    created_at: string | null;
};

export type DurationOption = {
    value: string;
    label: string;
};
