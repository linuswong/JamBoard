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
const POST_TYPES = ['wanted' => 'Musicians wanted', 'available' => 'Musicians available', 'event' => 'Event'];

function optionList(array $options, string $selected): void
{
    foreach ($options as $value => $label) {
        $selectedAttribute = $value === $selected ? ' selected' : '';
        echo '<option value="', escape((string) $value), '"', $selectedAttribute, '>', escape($label), '</option>';
    }
}

function decodePreferences(array $profile): array
{
    $instruments = json_decode($profile['instruments'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);
    $genres = json_decode($profile['genres'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
    ksort($instruments);
    sort($genres);
    return ['instruments' => $instruments, 'genres' => $genres];
}

function saveProfile(int $userId, string $year, string $bio, array $instruments, array $genres, ?array $details = null, ?array $photo = null): void
{
    $update = database()->prepare('UPDATE users SET class_year = ?, bio = ?, instruments = ?, genres = ?,
        profile_details = COALESCE(?, profile_details), photo = COALESCE(?, photo),
        photo_type = COALESCE(?, photo_type), profile_saved = 1 WHERE id = ?');
    $update->execute([
        $year,
        $bio,
        json_encode((object) $instruments, JSON_THROW_ON_ERROR),
        json_encode(array_values($genres), JSON_THROW_ON_ERROR),
        $details === null ? null : json_encode((object) $details, JSON_THROW_ON_ERROR),
        $photo['data'] ?? null,
        $photo['type'] ?? null,
        $userId,
    ]);
}

function createBoardPost(int $authorId, array $post): int
{
    $statement = database()->prepare(
        'INSERT INTO wanted_posts (author_id, title, description, instrument, min_level, genre, commitment, type, event_at, event_place, event_capacity, clip)
         VALUES (:author_id, :title, :description, :instrument, :min_level, :genre, :commitment, :type, :event_at, :event_place, :event_capacity, :clip)
         RETURNING id'
    );
    $statement->execute(['author_id' => $authorId] + $post + [
        'type' => 'wanted', 'event_at' => null, 'event_place' => '', 'event_capacity' => null, 'clip' => '',
    ]);
    return (int) $statement->fetchColumn();
}

const BOARD_POST_SELECT = 'SELECT wanted_posts.*, users.name AS author
    FROM wanted_posts JOIN users ON users.id = wanted_posts.author_id';

function boardPost(int $id): ?array
{
    $statement = database()->prepare(BOARD_POST_SELECT . ' WHERE wanted_posts.id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function boardPosts(string $instrument = '', string $genre = '', string $type = '', string $level = '', ?int $authorId = null, ?int $limit = null): array
{
    $filters = [];
    $parameters = [];
    $columns = ['instrument' => $instrument, 'genre' => $genre, 'type' => $type, 'min_level' => $level, 'author_id' => $authorId];
    foreach ($columns as $column => $value) {
        if ($value !== '' && $value !== null) {
            $filters[] = "wanted_posts.{$column} = ?";
            $parameters[] = $value;
        }
    }
    $sql = BOARD_POST_SELECT;
    if ($filters !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $filters);
    }
    $sql .= ' ORDER BY wanted_posts.created_at DESC, wanted_posts.id DESC';
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit);
    }
    $statement = database()->prepare($sql);
    $statement->execute($parameters);
    return $statement->fetchAll();
}

function wantedMatchScore(array $post, array $profile): int
{
    if (($post['type'] ?? 'wanted') !== 'wanted') {
        return 0;
    }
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
