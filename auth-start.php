<?php
declare(strict_types=1);

require_once __DIR__ . '/app/google.php';

if (currentUser() !== null) {
    redirectTo('index.php');
}
$config = googleConfiguration();
if ($config === null) {
    redirectTo('login.php?error=setup');
}

$_SESSION['google_login'] = [
    'state' => bin2hex(random_bytes(32)),
    'nonce' => bin2hex(random_bytes(32)),
    'verifier' => bin2hex(random_bytes(32)),
    'expires' => time() + 600,
];
$attempt = $_SESSION['google_login'];
$challenge = rtrim(strtr(base64_encode(hash('sha256', $attempt['verifier'], true)), '+/', '-_'), '=');
$query = http_build_query([
    'client_id' => $config['client_id'],
    'redirect_uri' => $config['redirect_uri'],
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $attempt['state'],
    'nonce' => $attempt['nonce'],
    'code_challenge' => $challenge,
    'code_challenge_method' => 'S256',
    'hd' => 'scu.edu',
    'prompt' => 'select_account',
], '', '&', PHP_QUERY_RFC3986);
header('Cache-Control: no-store');
redirectTo('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
