<?php
declare(strict_types=1);

require_once __DIR__ . '/board.php';

const WEEKDAYS = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
const DAY_PARTS = ['morning' => 'Morning', 'afternoon' => 'Afternoon', 'evening' => 'Evening'];
const LOOKING_FOR = ['join_band' => 'Join a band', 'start_band' => 'Start a band', 'jam' => 'Jam sessions', 'session' => 'Session work', 'lessons' => 'Teaching or lessons'];
const PROFILE_LINKS = ['instagram' => 'Instagram', 'spotify' => 'Spotify', 'youtube' => 'YouTube', 'soundcloud' => 'SoundCloud', 'tiktok' => 'TikTok', 'other' => 'Other link'];
const PHOTO_TYPES = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];

function profileDetails(array $user): array
{
    return json_decode($user['profile_details'] ?? '{}', true, 512, JSON_THROW_ON_ERROR)
        + ['free' => [], 'looking_for' => [], 'commitment' => '', 'links' => []];
}

function availabilityOptions(): array
{
    $options = [];
    foreach (WEEKDAYS as $day => $name) {
        foreach (DAY_PARTS as $part => $label) {
            $options[$day . '_' . $part] = $name . ' ' . strtolower($label);
        }
    }
    return $options;
}

function selectedOptions(mixed $values, array $options): array
{
    return is_array($values) ? array_keys(array_intersect_key($options, array_flip(array_filter($values, 'is_string')))) : [];
}

function musicianSummary(array $preferences): string
{
    $skills = [];
    foreach ($preferences['instruments'] as $instrument => $level) {
        $skills[] = INSTRUMENTS[$instrument] . ' (' . LEVELS[$level] . ')';
    }
    return implode(', ', $skills);
}

function musicianProfile(int $id): ?array
{
    $statement = database()->prepare('SELECT id, name, class_year, bio, instruments, genres, profile_details, photo_type FROM users WHERE id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function musicianDirectory(int $viewer, string $sort): array
{
    $order = $sort === 'name' ? 'LOWER(u.name), u.id' : 'u.id DESC';
    $statement = database()->prepare('SELECT u.id, u.name, u.bio, u.instruments, u.genres, u.profile_details,
        u.photo_type, CASE WHEN s.profile_id IS NULL THEN 0 ELSE 1 END AS saved FROM users u
        LEFT JOIN saved_profiles s ON s.profile_id = u.id AND s.user_id = ?
        WHERE u.profile_saved = 1 ORDER BY ' . $order);
    $statement->execute([$viewer]);
    return $statement->fetchAll();
}

function isSavedMusician(int $userId, int $profileId): bool
{
    $statement = database()->prepare('SELECT 1 FROM saved_profiles WHERE user_id = ? AND profile_id = ?');
    $statement->execute([$userId, $profileId]);
    return (bool) $statement->fetchColumn();
}

function musicianAvatar(array $person, string $class): void
{
    if (($person['photo_type'] ?? '') !== '') {
        echo '<img class="', escape($class), '" src="photo.php?id=', (int) $person['id'], '" alt="" loading="lazy"/>';
    } else {
        echo '<span class="imgPlaceholder ', escape($class), '" aria-hidden="true">', escape(initials($person['name'])), '</span>';
    }
}

function validProfileLink(string $provider, string $url): bool
{
    $hosts = [
        'instagram' => ['instagram.com', 'www.instagram.com'], 'spotify' => ['open.spotify.com'],
        'youtube' => ['youtube.com', 'www.youtube.com', 'youtu.be', 'm.youtube.com'],
        'soundcloud' => ['soundcloud.com', 'www.soundcloud.com'], 'tiktok' => ['tiktok.com', 'www.tiktok.com'],
    ];
    $parts = parse_url($url);
    return strlen($url) <= 1000 && filter_var($url, FILTER_VALIDATE_URL) !== false
        && ($parts['scheme'] ?? '') === 'https' && !isset($parts['user']) && !isset($parts['pass'])
        && ($provider === 'other' || in_array(strtolower($parts['host'] ?? ''), $hosts[$provider] ?? [], true));
}

function musicEmbed(string $provider, string $url): ?string
{
    if (!validProfileLink($provider, $url)) {
        return null;
    }
    $path = parse_url($url, PHP_URL_PATH) ?: '';
    if ($provider === 'spotify' && preg_match('~^/(track|album|artist|playlist)/([a-zA-Z0-9]+)/?$~D', $path, $parts)) {
        return 'https://open.spotify.com/embed/' . $parts[1] . '/' . $parts[2];
    }
    if ($provider === 'youtube') {
        parse_str(parse_url($url, PHP_URL_QUERY) ?: '', $query);
        $id = $query['v'] ?? basename($path);
        if (is_string($id) && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $id)) {
            return 'https://www.youtube-nocookie.com/embed/' . $id;
        }
    }
    if ($provider === 'soundcloud') {
        return 'https://w.soundcloud.com/player/?url=' . rawurlencode($url);
    }
    return null;
}

function profilePhoto(array $file): ?array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $path = $file['tmp_name'] ?? '';
    if ($file['error'] !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path) || $file['size'] > 524288) {
        throw new InvalidArgumentException('Upload a JPG, PNG, or WebP photo no larger than 512 KB.');
    }
    $content = file_get_contents($path);
    $image = $content === false ? false : @getimagesizefromstring($content);
    if (!$image || !isset(PHOTO_TYPES[$image[2]]) || $image[0] > 4096 || $image[1] > 4096) {
        throw new InvalidArgumentException('Choose a JPG, PNG, or WebP image up to 4096 pixels on either side.');
    }
    return ['data' => base64_encode($content), 'type' => PHOTO_TYPES[$image[2]]];
}
