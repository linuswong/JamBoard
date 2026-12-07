ALTER TABLE users ADD COLUMN instruments TEXT NOT NULL DEFAULT '{}' CHECK (json_type(instruments) = 'object');
ALTER TABLE users ADD COLUMN genres TEXT NOT NULL DEFAULT '[]' CHECK (json_type(genres) = 'array');

UPDATE users SET
    instruments = (SELECT json_group_object(instrument, level) FROM profile_instruments WHERE user_id = users.id),
    genres = (SELECT json_group_array(genre) FROM profile_genres WHERE user_id = users.id);

DROP TABLE profile_instruments;
DROP TABLE profile_genres;
