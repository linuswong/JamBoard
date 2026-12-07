<?php
declare(strict_types=1);

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;

require_once __DIR__ . '/session.php';

function googleConfiguration(): ?array
{
    $id = jamboardSetting('JAMBOARD_GOOGLE_CLIENT_ID');
    $secret = jamboardSetting('JAMBOARD_GOOGLE_CLIENT_SECRET');
    if (!$id && !$secret) {
        $dataDirectory = getenv('LOCALAPPDATA');
        $credentialFile = $dataDirectory ? $dataDirectory . '/JamBoard/google-oauth.json' : '';
        if ($credentialFile !== '' && is_readable($credentialFile)) {
            $credentials = json_decode(file_get_contents($credentialFile) ?: '', true)['web'] ?? [];
            if (is_array($credentials)) {
                $id = inputText($credentials, 'client_id');
                $secret = inputText($credentials, 'client_secret');
            }
        }
    }
    if (!$id || !$secret || !extension_loaded('openssl') || !is_file(__DIR__ . '/../vendor/autoload.php')) {
        return null;
    }
    return [
        'client_id' => $id,
        'client_secret' => $secret,
        'redirect_uri' => jamboardSetting('JAMBOARD_GOOGLE_REDIRECT_URI') ?: 'http://localhost:8000/auth-callback.php',
    ];
}

function fetchGoogleJson(string $url, array $form = []): array
{
    $options = ['method' => 'GET', 'timeout' => 10, 'follow_location' => 0];
    if ($form !== []) {
        $options['method'] = 'POST';
        $options['header'] = 'Content-Type: application/x-www-form-urlencoded';
        $options['content'] = http_build_query($form, '', '&', PHP_QUERY_RFC3986);
    }
    $response = @file_get_contents($url, false, stream_context_create(['http' => $options]));
    if ($response === false) {
        throw new RuntimeException('Google did not return an authentication response.');
    }
    return json_decode($response, true, 512, JSON_THROW_ON_ERROR);
}

function googleIdentity(string $idToken, array $keys, string $clientId, string $nonce): ?array
{
    require_once __DIR__ . '/../vendor/autoload.php';

    // Google publishes RS256 keys over HTTPS. Check the signed claims before trusting the account.
    $keys['keys'] = array_values(array_filter($keys['keys'], static fn(array $key): bool =>
        $key['kty'] === 'RSA' && ($key['alg'] ?? 'RS256') === 'RS256'));
    $claims = (array) JWT::decode($idToken, JWK::parseKeySet($keys, 'RS256'));

    if (!in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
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
