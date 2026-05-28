<?php
/**
 * feed-clean.php
 * Clean RSS feed for 1stContact.ai
 * Removes Reddit/source links, uses image URL as item link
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

    // Remove Google wrapped links if they got injected
    $caption = preg_replace('/\s*\[https?:\/\/www\.google\.com\/url\?q=.*?\]\s*/i', '', $caption);

    // Remove raw Reddit URLs if they appear in the caption
    $caption = preg_replace('/https?:\/\/(www\.)?reddit\.com\/\S+/i', '', $caption);

    // Normalize excessive whitespace
    $caption = preg_replace('/[ \t]+/', ' ', $caption);
    $caption = preg_replace('/\n{3,}/', "\n\n", $caption);

    return trim($caption);
}

function clean_title($title) {
    $title = strip_tags((string) ($title ?? 'Real Estate Education'));
    $title = preg_replace('/\s*\[https?:\/\/www\.google\.com\/url\?q=.*?\]\s*/i', '', $title);
    $title = preg_replace('/https?:\/\/(www\.)?reddit\.com\/\S+/i', '', $title);
    $title = trim($title);

    return $title !== '' ? $title : 'Real Estate Education';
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
    $title = clean_title($item['title'] ?? 'Real Estate Education');
    $caption = clean_caption($item['caption'] ?? '');
    $imageUrl = trim((string) ($item['image_url'] ?? ''));
    $altText = trim((string) ($item['alt_text'] ?? ''));
    $guid = trim((string) ($item['guid'] ?? md5($title . $caption . $imageUrl)));
    $pubDate = $item['pubDate'] ?? date(DATE_RSS);

    // Do NOT use source_url here because it may contain Reddit
    // Use image URL as the RSS item link
    $itemLink = $imageUrl !== '' ? $imageUrl : $siteUrl;

    $contentHtml = '';

    if ($imageUrl !== '') {
        $contentHtml .= '<p><img src="' . xml_escape($imageUrl) . '" alt="' . xml_escape($altText) . '" /></p>';
    }

    $contentHtml .= '<p>' . nl2br(xml_escape($caption)) . '</p>';
?>
    <item>
        <title><?= xml_escape($title) ?></title>
        <link><?= xml_escape($itemLink) ?></link>
        <guid isPermaLink="false"><?= xml_escape($guid) ?></guid>
        <pubDate><?= xml_escape($pubDate) ?></pubDate>

        <description><![CDATA[<?= $caption ?>]]></description>

        <content:encoded><![CDATA[<?= $contentHtml ?>]]></content:encoded>

        <?php if ($imageUrl !== ''): ?>
        <enclosure url="<?= xml_escape($imageUrl) ?>" type="image/jpeg" />
        <media:content url="<?= xml_escape($imageUrl) ?>" medium="image" type="image/jpeg">
            <media:title><?= xml_escape($title) ?></media:title>
            <media:description><?= xml_escape($altText) ?></media:description>
        </media:content>
        <media:thumbnail url="<?= xml_escape($imageUrl) ?>" />
        <?php endif; ?>
    </item>

<?php endforeach; ?>

</channel>
</rss>
