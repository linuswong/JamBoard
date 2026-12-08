<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function startJamSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('JAMBOARD_SESSION');
    ini_set('session.use_strict_mode', '1');
    session_start([
        'use_only_cookies' => true,
        'cookie_path' => '/',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

function redirectTo(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inputText(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function validText(string $text, int $max, int $min = 0): bool
{
    // Count UTF-8 characters and reject null bytes, which PostgreSQL cannot store in text.
    return preg_match('/\A[^\x00]{' . $min . ',' . $max . '}\z/u', $text) === 1;
}

function requestId(array $input, string $key): ?int
{
    return filter_var(inputText($input, $key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
}

function requireFormPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
    requireCsrf();
}

function setNotice(string $message): void
{
    $_SESSION['notice'] = $message;
}

function csrfToken(): string
{
    startJamSession();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function requireCsrf(): void
{
    startJamSession();
    $token = $_SESSION['csrf'] ?? null;
    if (!is_string($token) || !hash_equals($token, inputText($_POST, 'csrf'))) {
        http_response_code(403);
        exit('This form has expired. Refresh the page and try again.');
    }
}

function currentUser(): ?array
{
    startJamSession();
    $id = $_SESSION['user_id'] ?? null;
    $subject = $_SESSION['google_subject'] ?? null;
    if (!is_int($id) || !is_string($subject)) {
        return null;
    }

    // Account IDs may overlap when switching databases. Check the Google identity as well.
    $statement = database()->prepare('SELECT id, name, email, profile_saved, class_year, bio, instruments, genres, profile_details, photo_type
        FROM users WHERE id = ? AND google_subject = ?');
    $statement->execute([$id, $subject]);
    return $statement->fetch() ?: null;
}

function requireUser(): array
{
    header('Cache-Control: no-store');
    $user = currentUser();
    if ($user === null) {
        redirectTo('login.php');
    }
    return $user;
}

function initials(string $name): string
{
    preg_match_all('/(?:^|\s)(\p{L})/u', $name, $matches);
    return strtoupper(implode('', array_slice($matches[1], 0, 2))) ?: 'JB';
}
