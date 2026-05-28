<?php
/**
 * feed.php
 * Public RSS feed for social content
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
    $title = $item['title'] ?? 'Real Estate Education';
    $caption = $item['caption'] ?? '';
    $imageUrl = $item['image_url'] ?? '';
    $altText = $item['alt_text'] ?? '';
    $sourceUrl = $item['source_url'] ?? $siteUrl;
    $guid = $item['guid'] ?? md5($title . $caption);
    $pubDate = $item['pubDate'] ?? date(DATE_RSS);
    $pexelsCredit = $item['pexels_credit'] ?? '';
    $pexelsPageUrl = $item['pexels_page_url'] ?? '';

    $contentHtml = '';

    if (!empty($imageUrl)) {
        $contentHtml .= '<p><img src="' . xml_escape($imageUrl) . '" alt="' . xml_escape($altText) . '" /></p>';
    }

    $contentHtml .= '<p>' . nl2br(xml_escape($caption)) . '</p>';

    if (!empty($pexelsCredit) || !empty($pexelsPageUrl)) {
        $contentHtml .= '<p>Image credit: ' . xml_escape($pexelsCredit);

        if (!empty($pexelsPageUrl)) {
            $contentHtml .= ' / <a href="' . xml_escape($pexelsPageUrl) . '">Pexels</a>';
        }

        $contentHtml .= '</p>';
    }
?>
    <item>
        <title><?= xml_escape($title) ?></title>
        <link><?= xml_escape($sourceUrl) ?></link>
        <guid isPermaLink="false"><?= xml_escape($guid) ?></guid>
        <pubDate><?= xml_escape($pubDate) ?></pubDate>

        <description><![CDATA[<?= $caption ?>]]></description>

        <content:encoded><![CDATA[<?= $contentHtml ?>]]></content:encoded>

        <?php if (!empty($imageUrl)): ?>
        <enclosure url="<?= xml_escape($imageUrl) ?>" type="image/jpeg" />
        <media:content url="<?= xml_escape($imageUrl) ?>" medium="image" type="image/jpeg">
            <media:title><?= xml_escape($title) ?></media:title>
            <media:description><?= xml_escape($altText) ?></media:description>
        </media:content>
        <?php endif; ?>
    </item>

<?php endforeach; ?>

</channel>
</rss>
