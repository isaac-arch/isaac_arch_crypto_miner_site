<?php
// index.php
include_once 'helpers.php';
$token = ensure_session_token($conn);

// load session info
$stmt = $conn->prepare("SELECT balance, mining_rate_per_sec, leverage FROM sessions WHERE session_token = ?");
$stmt->bind_param('s', $token);
$stmt->execute();
$res = $stmt->get_result();
$session = $res->fetch_assoc();
$stmt->close();

$balance = $session['balance'] ?? 0;
$base_rate = $session['mining_rate_per_sec'] ?? 0.00005;
$current_leverage = $session['leverage'] ?? 1;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>CryptoMiner — Demo</title>
    <style>
        /* Inline CSS - dashboard */
        body { font-family: Arial, sans-serif; background: #0b1226; color: #e6eef8; margin:0; padding:20px; }
        .wrap { max-width:1000px; margin:auto; }
        .header { display:flex; justify-content:space-between; align-items:center; gap:16px; }
        .brand { font-size:24px; color:#00d1ff; font-weight:700; }
        .nav a { color:#bfefff; margin-left:12px; text-decoration:none; background:#0f1724; padding:8px 10px; border-radius:6px; border:1px solid rgba(255,255,255,0.03);}
        .card { background:#0f1724; padding:20px; border-radius:10px; margin-top:18px; border:1px solid rgba(255,255,255,0.03); }
        .flex { display:flex; gap:16px; align-items:center; }
        .large { font-size:28px; font-weight:700; color:#fff; }
        .muted { color:#9fb3c6; font-size:13px; }
        button { padding:10px 14px; background:#00d1ff; border:none; color:#002; font-weight:700; border-radius:8px; cursor:pointer; }
        input, select { padding:8px 10px; border-radius:6px; border:1px solid #26445a; background:#071026; color:#e6eef8; }
        .actions { margin-top:12px; display:flex; gap:10px; flex-wrap:wrap;}
        #history { margin-top:12px; max-height:220px; overflow:auto; padding:8px; background:#071224; border-radius:6px; border:1px solid rgba(255,255,255,0.02); }
        .history-item { padding:8px; border-bottom:1px dashed rgba(255,255,255,0.02); font-size:13px; }
        .small { font-size:13px; padding:6px 10px; border-radius:6px; background:#0b2230; border:1px solid #123647; color:#d9f7ff; cursor:pointer; }
        a.link { color:#9fe6ff; text-decoration:none; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <div class="brand">CryptoMiner Demo</div>
        <div class="nav">
            <a href="prices.php">Prices</a>
            <a href="news.php">News</a>
            <a href="deposit.php">Deposit</a>
            <a href="withdraw.php">Withdraw</a>
        </div>
    </div>

    <div class="card">
        <div class="flex" style="justify-content:space-between;">
            <div>
                <div class="muted">Session Balance (mined coins)</div>
                <div class="large" id="balance"><?= number_format((float)$balance,8,'.','') ?> COIN</div>
                <div class="muted">Base mining rate: <?= htmlspecialchars($base_rate) ?> coin/sec</div>
            </div>
            <div style="text-align:right;">
                <div class="muted">Current leverage</div>
                <div style="font-weight:700; font-size:20px;" id="currentLeverage"><?= intval($current_leverage) ?>x</div>
                <div class="muted" style="margin-top:6px;">No login required — balance stored per browser session</div>
            </div>
        </div>

        <div class="actions">
            <button id="btnMine">Start Mining</button>

            <label style="display:flex;gap:8px;align-items:center;">
                <span class="muted">Leverage</span>
                <select id="leverageSelect">
                    <option value="1">1x (safe)</option>
                    <option value="2">2x</option>
                    <option value="4">4x</option>
                    <option value="8">8x (high)</option>
                </select>
            </label>

            <button class="small" id="btnBoost">Boost (spend balance)</button>

            <button class="small" id="btnReset">Reset Session</button>
        </div>

        <div id="statusArea" style="margin-top:14px;">
            <div class="muted">Status: <span id="statusText">Idle</span></div>
        </div>

        <div id="history" aria-live="polite">
            <!-- mining history populated by JS -->
            <?php
            // load recent logs for this session
            $q = $conn->prepare("SELECT action, amount, leverage, created_at FROM mining_logs WHERE session_token=? ORDER BY id DESC LIMIT 40");
            $q->bind_param('s', $token);
            $q->execute();
            $r = $q->get_result();
            while($row = $r->fetch_assoc()){
                echo '<div class="history-item">'.htmlspecialchars($row['created_at']).' • '.htmlspecialchars($row['action']).' • '.number_format((float)$row['amount'],8,'.','').' • '.intval($row['leverage']).'x</div>';
            }
            $q->close();
            ?>
        </div>
    </div>
</div>

<script>
// Inline JS for mining behavior and AJAX calls
let mining = false;
let tickInterval = null;
const baseRate = <?= json_encode((float)$base_rate) ?>;

// utility: ajax POST JSON
async function postJSON(url, payload) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    return res.json();
}

document.getElementById('leverageSelect').value = <?= json_encode(intval($current_leverage)) ?>;

document.getElementById('btnMine').addEventListener('click', async function(){
    if (!mining) {
        // start mining on server
        const lev = parseInt(document.getElementById('leverageSelect').value);
        const r = await postJSON('mine_action.php', { action:'start', leverage: lev });
        if (r.success) {
            mining = true;
            document.getElementById('btnMine').innerText = 'Stop Mining';
            document.getElementById('statusText').innerText = 'Mining';
            startTick();
            prependHistory('start', 0, lev);
            updateBalanceDisplay(r.balance);
            document.getElementById('currentLeverage').innerText = lev + 'x';
        } else {
            alert('Could not start mining: ' + (r.error||''));
        }
    } else {
        const r = await postJSON('mine_action.php', { action:'stop' });
        mining = false;
        document.getElementById('btnMine').innerText = 'Start Mining';
        document.getElementById('statusText').innerText = 'Stopped';
        stopTick();
        prependHistory('stop', 0, 0);
        if (r && r.balance !== undefined) updateBalanceDisplay(r.balance);
    }
});

document.getElementById('leverageSelect').addEventListener('change', async function(){
    const lev = parseInt(this.value);
    const r = await postJSON('mine_action.php', { action:'set_leverage', leverage: lev });
    if (r.success) {
        document.getElementById('currentLeverage').innerText = lev + 'x';
    }
});

// boost: spend balance to increase rate for short time (simulated)
document.getElementById('btnBoost').addEventListener('click', async function(){
    const cost = prompt('Enter boost amount to spend (simulation). This will increase rate by 2x for 30 seconds.', '0.01');
    if (!cost) return;
    const amt = parseFloat(cost);
    if (isNaN(amt) || amt <= 0) { alert('Invalid amount'); return; }
    const r = await postJSON('deposit_simulate.php', { type:'boost', amount: amt });
    if (r.success) {
        alert('Boost activated for 30s. Balance updated.');
        updateBalanceDisplay(r.balance);
    } else {
        alert('Boost failed: ' + (r.error||''));
    }
});

// reset session (clear DB session)
document.getElementById('btnReset').addEventListener('click', async function(){
    if (!confirm('Reset this browser session data? This will wipe mined balance and logs.')) return;
    const r = await postJSON('reset_session.php', {});
    if (r.success) location.reload();
    else alert('Reset failed');
});

function startTick(){
    if (tickInterval) clearInterval(tickInterval);
    tickInterval = setInterval(async () => {
        // request server to add tick (one second)
        const r = await postJSON('mine_action.php', { action:'tick' });
        if (r && r.success) {
            updateBalanceDisplay(r.balance);
            prependHistory('tick', r.last_added || 0, r.leverage || 1);
        }
    }, 1000);
}

function stopTick(){
    if (tickInterval) { clearInterval(tickInterval); tickInterval = null; }
}

function updateBalanceDisplay(val){
    document.getElementById('balance').innerText = parseFloat(val).toFixed(8) + ' COIN';
}

function prependHistory(action, amount, lev){
    const el = document.getElementById('history');
    const d = new Date().toISOString().replace('T',' ').split('.')[0];
    const item = document.createElement('div');
    item.className = 'history-item';
    item.innerText = d + ' • ' + action + ' • ' + Number(amount || 0).toFixed(8) + ' • ' + (lev?lev+'x':'');
    el.prepend(item);
}

// onload: ping to update balance and state
(async function(){
    const r = await postJSON('session_state.php', {});
    if (r && r.balance !== undefined) updateBalanceDisplay(r.balance);
    if (r && r.mining_active) {
        mining = true;
        document.getElementById('btnMine').innerText = 'Stop Mining';
        document.getElementById('statusText').innerText = 'Mining';
        startTick();
    }
})();
</script>
</body>
</html>