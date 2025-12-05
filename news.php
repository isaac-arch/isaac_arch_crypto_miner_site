<?php
// news.php
include_once 'helpers.php';
$rss_url = 'https://www.coindesk.com/arc/outboundfeeds/rss/'; // CoinDesk RSS (subject to availability)
$err = '';
$items = [];
$ctx = stream_context_create(['http'=>['timeout'=>5]]);
$xml = @file_get_contents($rss_url, false, $ctx);
if ($xml === false) { $err = 'Could not fetch news feed.'; }
else {
    libxml_use_internal_errors(true);
    $feed = simplexml_load_string($xml);
    if ($feed === false) $err = 'Invalid feed';
    else {
        foreach ($feed->channel->item as $item) {
            $items[] = ['title'=> (string)$item->title, 'link'=> (string)$item->link, 'date'=> (string)$item->pubDate];
            if (count($items) >= 15) break;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>News - CryptoMiner</title>
<style>
body{font-family:Arial;background:#081025;color:#e8f7ff;padding:20px} .wrap{max-width:900px;margin:auto}
.card{background:#0e1c2a;padding:18px;border-radius:8px;border:1px solid rgba(255,255,255,0.03)}
a.link{color:#9fe6ff;text-decoration:none}
.item{padding:10px;border-bottom:1px dashed rgba(255,255,255,0.03)}
.date{color:#9fb3c6;font-size:12px}
</style>
</head>
<body>
<div class="wrap">
    <h2>Crypto News</h2>
    <div class="card">
        <?php if($err): ?><div class="muted"><?=$err?></div><?php else: ?>
            <?php foreach($items as $it): ?>
                <div class="item">
                    <a class="link" href="<?=htmlspecialchars($it['link'])?>" target="_blank"><?=htmlspecialchars($it['title'])?></a>
                    <div class="date"><?=htmlspecialchars($it['date'])?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <div style="margin-top:12px"><a class="link" href="index.php">Back</a></div>
    </div>
</div>
</body>
</html>