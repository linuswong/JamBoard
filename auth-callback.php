<?php
declare(strict_types=1);

require_once __DIR__ . '/app/google.php';

startJamSession();
header('Cache-Control: no-store');
$attempt = $_SESSION['google_login'] ?? null;
unset($_SESSION['google_login']);
$config = googleConfiguration();
if ($config === null) {
    redirectTo('login.php?error=setup');
}

$code = inputText($_GET, 'code');
if ($attempt === null || $attempt['expires'] < time() || $code === ''
    || !hash_equals($attempt['state'], inputText($_GET, 'state'))) {
    redirectTo('login.php?error=signin');
}

try {
    $response = fetchGoogleJson('https://oauth2.googleapis.com/token', $config + [
        'code' => $code,
        'code_verifier' => $attempt['verifier'],
        'grant_type' => 'authorization_code',
    ]);
    $keys = fetchGoogleJson('https://www.googleapis.com/oauth2/v3/certs');
    $identity = googleIdentity(inputText($response, 'id_token'), $keys, $config['client_id'], $attempt['nonce']);
    if ($identity === null) {
        redirectTo('login.php?error=scu');
    }
    $user = saveGoogleAccount($identity);
} catch (Exception $error) {
    error_log('Jam Board Google sign-in failed (' . $error::class . ').');
    redirectTo('login.php?error=signin');
}

session_regenerate_id(true);
$_SESSION = ['user_id' => (int) $user['id'], 'google_subject' => $identity['subject']];
redirectTo($user['profile_saved'] ? 'index.php' : 'edit-profile.php');
