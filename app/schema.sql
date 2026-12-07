CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY,
    google_subject TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    profile_saved INTEGER NOT NULL DEFAULT 0,
    class_year TEXT NOT NULL DEFAULT '',
    bio TEXT NOT NULL DEFAULT '',
    instruments TEXT NOT NULL DEFAULT '{}' CHECK (json_type(instruments) = 'object'),
    genres TEXT NOT NULL DEFAULT '[]' CHECK (json_type(genres) = 'array')
);

CREATE TABLE IF NOT EXISTS wanted_posts (
    id INTEGER PRIMARY KEY,
    author_id INTEGER NOT NULL REFERENCES users(id),
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    instrument TEXT NOT NULL,
    min_level TEXT NOT NULL,
    genre TEXT NOT NULL,
    commitment TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
