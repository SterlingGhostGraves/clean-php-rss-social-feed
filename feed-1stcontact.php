<?php
/**
 * feed-1stcontact.php
 * RSS feed tuned for 1stContact.ai
 * Avoids putting Reddit links or Pexels image URLs into social post text
 * Places caption in both title and description
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';

header('Content-Type: application/rss+xml; charset=UTF-8');

$file = __DIR__ . '/items.json';
$items = [];

if (file_exists($file)) {
    $decoded = json_decode(file_get_contents($file), true);
    if (is_array($decoded)) {
        $items = $decoded;
    }
}

function clean_caption($caption) {
    $caption = (string) ($caption ?? '');

    // Remove Google wrapped links
    $caption = preg_replace('/\s*\[https?:\/\/www\.google\.com\/url\?q=.*?\]\s*/i', '', $caption);

    // Remove Reddit links
    $caption = preg_replace('/https?:\/\/(www\.)?reddit\.com\/\S+/i', '', $caption);

    // Remove raw Pexels image links if they ever leak into caption
    $caption = preg_replace('/https?:\/\/images\.pexels\.com\/\S+/i', '', $caption);

    // Normalize whitespace
    $caption = preg_replace('/[ \t]+/', ' ', $caption);
    $caption = preg_replace('/\n{3,}/', "\n\n", $caption);

    return trim($caption);
}

function fallback_title($caption) {
    $plain = trim(strip_tags($caption));
    $plain = preg_replace('/\s+/', ' ', $plain);

    if ($plain === '') {
        return 'Real Estate Education';
    }

    return mb_substr($plain, 0, 180);
}

$siteUrl = SITE_URL;
$channelTitle = CHANNEL_TITLE;
$channelDescription = CHANNEL_DESCRIPTION;

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0"
     xmlns:media="http://search.yahoo.com/mrss/"
     xmlns:content="http://purl.org/rss/1.0/modules/content/">
<channel>
    <title><?= xml_escape($channelTitle) ?></title>
    <link><?= xml_escape($siteUrl) ?></link>
    <description><?= xml_escape($channelDescription) ?></description>
    <language>en-us</language>
    <lastBuildDate><?= date(DATE_RSS) ?></lastBuildDate>

<?php foreach ($items as $item): ?>
<?php
    $caption = clean_caption($item['caption'] ?? '');
    $imageUrl = trim((string) ($item['image_url'] ?? ''));
    $altText = trim((string) ($item['alt_text'] ?? ''));
    $guid = trim((string) ($item['guid'] ?? md5($caption . $imageUrl)));
    $pubDate = $item['pubDate'] ?? date(DATE_RSS);

    // For 1stContact:
    // Put the full caption into title because it uses title as post text
    $title = $caption !== '' ? $caption : fallback_title($caption);

    $contentHtml = '';

    if ($imageUrl !== '') {
        $contentHtml .= '<p><img src="' . xml_escape($imageUrl) . '" alt="' . xml_escape($altText) . '" /></p>';
    }

    $contentHtml .= '<p>' . nl2br(xml_escape($caption)) . '</p>';
?>
    <item>
        <title><![CDATA[<?= $title ?>]]></title>
        <guid isPermaLink="false"><?= xml_escape($guid) ?></guid>
        <pubDate><?= xml_escape($pubDate) ?></pubDate>

        <description><![CDATA[<?= $caption ?>]]></description>

        <content:encoded><![CDATA[<?= $contentHtml ?>]]></content:encoded>

        <?php if ($imageUrl !== ''): ?>
        <enclosure url="<?= xml_escape($imageUrl) ?>" type="image/jpeg" />
        <media:content url="<?= xml_escape($imageUrl) ?>" medium="image" type="image/jpeg">
            <media:title><![CDATA[<?= fallback_title($caption) ?>]]></media:title>
            <media:description><![CDATA[<?= $altText ?>]]></media:description>
        </media:content>
        <media:thumbnail url="<?= xml_escape($imageUrl) ?>" />
        <?php endif; ?>
    </item>

<?php endforeach; ?>

</channel>
</rss>
