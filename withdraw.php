<?php
// withdraw.php
include_once 'helpers.php';
$token = ensure_session_token($conn);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    if ($amount <= 0) $msg = 'Enter a valid amount';
    else {
        // check balance
        $s = $conn->prepare("SELECT balance FROM sessions WHERE session_token = ?");
        $s->bind_param('s', $token);
        $s->execute();
        $bal = $s->get_result()->fetch_assoc()['balance'];
        $s->close();

        if ($amount > $bal) $msg = 'Insufficient balance';
        else {
            // add withdrawal request, deduct balance pending
            $ins = $conn->prepare("INSERT INTO withdrawals (session_token, amount, status) VALUES (?, ?, 'pending')");
            $ins->bind_param('sd', $token, $amount);
            $ins->execute();
            $ins->close();

            $up = $conn->prepare("UPDATE sessions SET balance = balance - ? WHERE session_token = ?");
            $up->bind_param('ds', $amount, $token);
            $up->execute();
            $up->close();

            $msg = 'Withdrawal requested. Status: pending';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Withdraw - CryptoMiner</title>
<style>
body{font-family:Arial;background:#071428;color:#e8f7ff;padding:20px} .wrap{max-width:700px;margin:auto}
.card{background:#0e2130;padding:18px;border-radius:8px;border:1px solid rgba(255,255,255,0.03)}
input{padding:10px;border-radius:6px;border:1px solid #123;background:#071a26;color:#fff;width:100%}
button{padding:10px 12px;border-radius:6px;border:none;background:#00c2ff;color:#002;font-weight:700;cursor:pointer}
.muted{color:#9fb3c6;font-size:13px}
.notice{margin:8px 0;padding:8px;background:#2b1120;border-radius:6px}
</style>
</head>
<body>
<div class="wrap">
    <h2>Withdraw (Simulated)</h2>
    <div class="card">
        <?php if($msg): ?><div class="notice"><?=htmlspecialchars($msg)?></div><?php endif; ?>
        <form method="post">
            <label class="muted">Amount to withdraw (COIN)</label>
            <input type="number" step="0.00000001" name="amount" required>
            <label class="muted" style="margin-top:10px">Destination Address (simulated)</label>
            <input type="text" name="address" placeholder="Enter wallet address">
            <div style="margin-top:12px"><button type="submit">Request Withdraw</button> <a href="index.php" style="margin-left:10px;color:#bfefff">Back</a></div>
        </form>
    </div>
</div>
</body>
</html>