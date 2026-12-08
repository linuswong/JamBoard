<?php
declare(strict_types=1);
require_once __DIR__ . '/app/board.php';

$instrument = inputText($_GET, 'instrument');
if (!isset(INSTRUMENTS[$instrument])) {
    http_response_code(404);
    exit('Choose a listed instrument.');
}

$callback = jamboardSetting('JAMBOARD_GOOGLE_REDIRECT_URI') ?: 'http://localhost:8000/auth-callback.php';
$base = substr($callback, 0, (int) strrpos($callback, '/') + 1);
$title = 'Jam Board – ' . INSTRUMENTS[$instrument] . ' wanted';
header('Content-Type: application/rss+xml; charset=utf-8');

function rssText(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
}

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<rss version="2.0">
	<channel>
		<title><?= rssText($title) ?></title>
		<link><?= rssText($base . 'index.php?type=wanted&instrument=' . $instrument) ?></link>
		<description>Wanted posts by instrument from Jam Board at SCU.</description>
		<?php foreach (boardPosts($instrument, '', 'wanted', limit: 25) as $post) { $url = $base . 'post.php?id=' . (int) $post['id']; ?>
			<item>
				<title><?= rssText($post['title']) ?></title>
				<link><?= rssText($url) ?></link>
				<guid><?= rssText($url) ?></guid>
				<pubDate><?= gmdate(DATE_RSS, strtotime($post['created_at'] . ' UTC')) ?></pubDate>
			</item>
		<?php } ?>
	</channel>
</rss>
