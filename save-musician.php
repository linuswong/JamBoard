<?php
declare(strict_types=1);
require_once __DIR__ . '/app/people.php';

$user = requireUser();
requireFormPost();
$viewer = (int) $user['id'];
$profileId = requestId($_POST, 'profile_id');
$action = inputText($_POST, 'action');
if (!in_array($action, ['save', 'remove'], true)) {
    http_response_code(422);
    exit('Choose whether to save or remove this musician.');
}
if ($profileId === null || $profileId === $viewer || musicianProfile($profileId) === null) {
    http_response_code(404);
    exit('That musician could not be found.');
}
if ($action === 'save') {
    database()->prepare('INSERT INTO saved_profiles (user_id, profile_id) VALUES (?, ?) ON CONFLICT DO NOTHING')->execute([$viewer, $profileId]);
    setNotice('Musician saved.');
} else {
    database()->prepare('DELETE FROM saved_profiles WHERE user_id = ? AND profile_id = ?')->execute([$viewer, $profileId]);
    setNotice('Musician removed from your saved list.');
}
redirectTo('profile.php?id=' . $profileId);
