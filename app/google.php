<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

function googleConfiguration(): ?array
{
    $id = jamboardSetting('JAMBOARD_GOOGLE_CLIENT_ID');
    $secret = jamboardSetting('JAMBOARD_GOOGLE_CLIENT_SECRET');
    if (!$id || !$secret || !extension_loaded('openssl')) {
        return null;
    }
    return [
        'client_id' => $id,
        'client_secret' => $secret,
        'redirect_uri' => jamboardSetting('JAMBOARD_GOOGLE_REDIRECT_URI') ?: 'http://localhost:8000/auth-callback.php',
    ];
}

function googleIdentity(array $config, string $code, string $verifier, string $nonce): ?array
{
    $form = $config + [
        'code' => $code,
        'code_verifier' => $verifier,
        'grant_type' => 'authorization_code',
    ];
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($form, '', '&', PHP_QUERY_RFC3986),
            'timeout' => 10,
            'follow_location' => 0,
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $response = @file_get_contents('https://oauth2.googleapis.com/token', false, $context);
    if ($response === false) {
        throw new RuntimeException('Google did not return an authentication response.');
    }
    // The ID token comes directly from Google's verified HTTPS endpoint during the code exchange.
    $tokens = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    $parts = explode('.', is_string($tokens['id_token'] ?? null) ? $tokens['id_token'] : '');
    $payload = count($parts) === 3 ? base64_decode(strtr($parts[1], '-_', '+/'), true) : false;
    $claims = $payload === false ? null : json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
    $clientId = $config['client_id'];
    if (!is_array($claims) || !in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
        || ($claims['aud'] ?? null) !== $clientId
        || ($claims['azp'] ?? $clientId) !== $clientId
        || !is_int($claims['exp'] ?? null) || $claims['exp'] <= time()
        || !is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce'])
        || !is_string($claims['sub'] ?? null) || $claims['sub'] === '') {
        throw new UnexpectedValueException('Google returned invalid sign-in claims.');
    }

    $email = inputText($claims, 'email');
    if (($claims['hd'] ?? null) !== 'scu.edu' || ($claims['email_verified'] ?? false) !== true
        || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    return [
        'subject' => $claims['sub'],
        'name' => inputText($claims, 'name') ?: explode('@', $email, 2)[0],
        'email' => $email,
    ];
}

function saveGoogleAccount(array $identity): array
{
    $statement = database()->prepare(
        'INSERT INTO users (google_subject, name, email) VALUES (:subject, :name, :email)
         ON CONFLICT (google_subject) DO UPDATE SET name = excluded.name, email = excluded.email
         RETURNING id, profile_saved'
    );
    $statement->execute($identity);
    return $statement->fetch();
}
