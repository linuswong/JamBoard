<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

const INSTRUMENTS = [
    'guitar' => 'Guitar', 'bass' => 'Bass', 'drums' => 'Drums', 'vocals' => 'Vocals',
    'keys' => 'Keys', 'other' => 'Other',
];
const LEVELS = ['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'];
const GENRES = [
    'blues' => 'Blues', 'rock' => 'Rock', 'jazz' => 'Jazz', 'indie' => 'Indie',
    'funk' => 'Funk', 'hiphop' => 'Hip-hop / R&B', 'other' => 'Other',
];
const COMMITMENTS = [
    'one_time' => 'One-time jam', 'casual' => 'Casual', 'weekly' => 'Weekly practice', 'gigging' => 'Gigging band',
];

function optionList(array $options, string $selected): void
{
    foreach ($options as $value => $label) {
        $selectedAttribute = $value === $selected ? ' selected' : '';
        echo '<option value="', escape((string) $value), '"', $selectedAttribute, '>', escape($label), '</option>';
    }
}

function profilePreferences(int $userId): array
{
    $statement = database()->prepare('SELECT instruments, genres FROM users WHERE id = ?');
    $statement->execute([$userId]);
    $profile = $statement->fetch();
    $instruments = json_decode($profile['instruments'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);
    $genres = json_decode($profile['genres'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
    ksort($instruments);
    sort($genres);
    return ['instruments' => $instruments, 'genres' => $genres];
}

function saveProfile(int $userId, string $year, string $bio, array $instruments, array $genres): void
{
    $update = database()->prepare('UPDATE users
        SET class_year = ?, bio = ?, instruments = ?, genres = ?, profile_saved = 1 WHERE id = ?');
    $update->execute([
        $year,
        $bio,
        json_encode((object) $instruments, JSON_THROW_ON_ERROR),
        json_encode(array_values($genres), JSON_THROW_ON_ERROR),
        $userId,
    ]);
}

function saveWantedPost(int $authorId, array $post): int
{
    $statement = database()->prepare(
        'INSERT INTO wanted_posts (author_id, title, description, instrument, min_level, genre, commitment)
         VALUES (:author_id, :title, :description, :instrument, :min_level, :genre, :commitment)
         RETURNING id'
    );
    $statement->execute(['author_id' => $authorId] + $post);
    return (int) $statement->fetchColumn();
}

const WANTED_POST_SELECT = 'SELECT wanted_posts.*, users.name AS author
    FROM wanted_posts JOIN users ON users.id = wanted_posts.author_id';

function wantedPost(int $id): ?array
{
    $statement = database()->prepare(WANTED_POST_SELECT . ' WHERE wanted_posts.id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function wantedPosts(string $instrument, string $genre): array
{
    $filters = [];
    $parameters = [];
    if ($instrument !== '') {
        $filters[] = 'wanted_posts.instrument = :instrument';
        $parameters['instrument'] = $instrument;
    }
    if ($genre !== '') {
        $filters[] = 'wanted_posts.genre = :genre';
        $parameters['genre'] = $genre;
    }
    $sql = WANTED_POST_SELECT;
    if ($filters !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $filters);
    }
    $statement = database()->prepare($sql . ' ORDER BY wanted_posts.created_at DESC, wanted_posts.id DESC');
    $statement->execute($parameters);
    return $statement->fetchAll();
}

function wantedMatchScore(array $post, array $profile): int
{
    $level = $profile['instruments'][$post['instrument']] ?? null;
    if ($level === null) {
        return 0;
    }

    $rank = ['beginner' => 1, 'intermediate' => 2, 'advanced' => 3];
    $meetsLevel = $post['min_level'] === 'any' || $rank[$level] >= $rank[$post['min_level']];
    $matchesGenre = in_array($post['genre'], $profile['genres'], true);
    return 1 + (int) $meetsLevel + (int) $matchesGenre;
}

function postDate(string $date): string
{
    return gmdate('M j, Y', strtotime($date . ' UTC'));
}
