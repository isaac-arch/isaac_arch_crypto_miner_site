<?php
// prices.php
include_once 'helpers.php';

// coins to show (coingecko ids)
$coins = ['bitcoin','ethereum','binancecoin','solana','litecoin','polygon'];

$ids = implode(',', $coins);
$api = "https://api.coingecko.com/api/v3/simple/price?ids=" . urlencode($ids) . "&vs_currencies=usd&include_24hr_change=true";

$prices = [];
$err = '';
$ctx = stream_context_create(['http'=>['timeout'=>5]]);
$json = @file_get_contents($api, false, $ctx);
if ($json === false) {
    $err = "Could not fetch prices. Check your internet connection.";
} else {
    $prices = json_decode($json, true);
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Prices - CryptoMiner</title>
<style>
body{font-family:Arial;background:#041026;color:#e8f7ff;padding:20px} .wrap{max-width:900px;margin:auto}
.card{background:#071a2a;padding:18px;border-radius:8px;border:1px solid rgba(255,255,255,0.03)}
.table{width:100%;border-collapse:collapse;margin-top:12px}
.table th{background:#00334d;color:#fff;padding:10px}
.table td{padding:10px;border-bottom:1px dashed rgba(255,255,255,0.03)}
.green{color:#3ce27a} .red{color:#ff5c7a}
a.link{color:#9fe6ff}
</style>
</head>
<body>
<div class="wrap">
    <h2>Live Prices</h2>
    <div class="card">
        <?php if($err): ?><div class="muted"><?=$err?></div><?php else: ?>
        <table class="table">
            <tr><th>Coin</th><th>Price (USD)</th><th>24h Change</th></tr>
            <?php foreach($coins as $c): 
                $p = $prices[$c]['usd'] ?? null;
                $chg = $prices[$c]['usd_24h_change'] ?? null;
            ?>
            <tr>
                <td><?=htmlspecialchars(ucfirst($c))?></td>
                <td><?php if($p!==null) echo '$'.number_format($p,2); else echo 'N/A'; ?></td>
                <td><?php 
                    if ($chg !== null) {
                        $cls = ($chg >= 0)?'green':'red';
                        echo '<span class="'.$cls.'">'.number_format($chg,2).'%</span>';
                    } else echo 'N/A';
                ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
        <div style="margin-top:12px"><a class="link" href="index.php">Back</a></div>
    </div>
</div>
</body>
</html>