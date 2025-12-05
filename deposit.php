<?php
// deposit.php
include_once 'helpers.php';
$token = ensure_session_token($conn);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $method = $_POST['method'] ?? 'manual';
    if ($amount <= 0) $msg = 'Enter a valid amount';
    else {
        $ins = $conn->prepare("INSERT INTO deposits (session_token, amount, method) VALUES (?, ?, ?)");
        $ins->bind_param('sds', $token, $amount, $method);
        $ins->execute();
        $ins->close();

        // increase session balance immediately
        $up = $conn->prepare("UPDATE sessions SET balance = balance + ? WHERE session_token = ?");
        $up->bind_param('ds', $amount, $token);
        $up->execute();
        $up->close();
        $msg = 'Deposit successful. Balance updated.';
    }
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Deposit - CryptoMiner</title>
<style>
body{font-family:Arial;background:#081225;color:#e8f7ff;padding:20px} .wrap{max-width:700px;margin:auto}
.card{background:#0e2130;padding:18px;border-radius:8px;border:1px solid rgba(255,255,255,0.03)}
input,select{padding:10px;border-radius:6px;border:1px solid #123;border:none;background:#071a26;color:#fff;width:100%}
button{padding:10px 12px;border-radius:6px;border:none;background:#00c2ff;color:#002;font-weight:700;cursor:pointer}
.muted{color:#9fb3c6;font-size:13px}
.notice{margin:8px 0;padding:8px;background:#072b12;border-radius:6px}
</style>
</head>
<body>
<div class="wrap">
    <h2>Deposit (Simulated)</h2>
    <div class="card">
        <?php if($msg): ?><div class="notice"><?=htmlspecialchars($msg)?></div><?php endif; ?>
        <form method="post">
            <label class="muted">Amount to deposit (COIN)</label>
            <input type="number" step="0.00000001" name="amount" required>
            <label class="muted" style="margin-top:10px">Method</label>
            <select name="method"><option value="manual">Manual (demo)</option><option value="card">Card (sim)</option></select>
            <div style="margin-top:12px"><button type="submit">Deposit</button> <a href="index.php" style="margin-left:10px;color:#bfefff">Back</a></div>
        </form>
    </div>
</div>
</body>
</html>