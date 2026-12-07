BEGIN;

SET LOCAL lock_timeout = '5s';
LOCK TABLE jamboard.users, jamboard.profile_instruments, jamboard.profile_genres IN ACCESS EXCLUSIVE MODE;

ALTER TABLE jamboard.users
    ADD COLUMN instruments JSONB NOT NULL DEFAULT '{}' CHECK (jsonb_typeof(instruments) = 'object'),
    ADD COLUMN genres JSONB NOT NULL DEFAULT '[]' CHECK (jsonb_typeof(genres) = 'array');

UPDATE jamboard.users AS u SET
    instruments = COALESCE((SELECT jsonb_object_agg(i.instrument, i.level)
        FROM jamboard.profile_instruments AS i WHERE i.user_id = u.id), '{}'::jsonb),
    genres = COALESCE((SELECT jsonb_agg(g.genre ORDER BY g.genre)
        FROM jamboard.profile_genres AS g WHERE g.user_id = u.id), '[]'::jsonb);

DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM jamboard.profile_instruments AS i
        JOIN jamboard.users AS u ON u.id = i.user_id
        WHERE u.instruments ->> i.instrument IS DISTINCT FROM i.level
    ) OR EXISTS (
        SELECT 1 FROM jamboard.profile_genres AS g
        JOIN jamboard.users AS u ON u.id = g.user_id
        WHERE NOT (u.genres ? g.genre)
    ) OR (SELECT COUNT(*) FROM jamboard.users CROSS JOIN LATERAL jsonb_each(instruments))
        <> (SELECT COUNT(*) FROM jamboard.profile_instruments)
      OR (SELECT COUNT(*) FROM jamboard.users CROSS JOIN LATERAL jsonb_array_elements(genres))
        <> (SELECT COUNT(*) FROM jamboard.profile_genres)
    THEN
        RAISE EXCEPTION 'JamBoard profile preferences did not copy exactly';
    END IF;
END;
$$;

DROP TABLE jamboard.profile_instruments, jamboard.profile_genres;

COMMIT;
