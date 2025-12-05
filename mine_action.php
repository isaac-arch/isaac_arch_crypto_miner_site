<?php
// mine_action.php
include_once 'helpers.php';
header('Content-Type: application/json');

$token = ensure_session_token($conn);
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$action = $data['action'] ?? '';

if (!$action) { echo json_encode(['success'=>false,'error'=>'No action']); exit; }

// helper to get session row
function get_session($conn, $token){
    $s = $conn->prepare("SELECT balance, mining_rate_per_sec, leverage FROM sessions WHERE session_token = ?");
    $s->bind_param('s', $token);
    $s->execute();
    $res = $s->get_result()->fetch_assoc();
    $s->close();
    return $res;
}

if ($action === 'start') {
    $lev = intval($data['leverage'] ?? 1);
    if ($lev < 1) $lev = 1;
    // update leverage and mark mining start by inserting a log
    $stmt = $conn->prepare("UPDATE sessions SET leverage = ?, last_seen = NOW() WHERE session_token = ?");
    $stmt->bind_param('is', $lev, $token);
    $stmt->execute();
    $stmt->close();

    $ins = $conn->prepare("INSERT INTO mining_logs (session_token, action, amount, leverage) VALUES (?, 'start', 0, ?)");
    $ins->bind_param('si', $token, $lev);
    $ins->execute();
    $ins->close();

    $sess = get_session($conn, $token);
    echo json_encode(['success'=>true, 'balance'=>floatval($sess['balance'])]);
    exit;
}

if ($action === 'stop') {
    $ins = $conn->prepare("INSERT INTO mining_logs (session_token, action, amount, leverage) VALUES (?, 'stop', 0, 0)");
    $ins->bind_param('s', $token);
    $ins->execute();
    $ins->close();

    $sess = get_session($conn, $token);
    echo json_encode(['success'=>true, 'balance'=>floatval($sess['balance'])]);
    exit;
}

if ($action === 'set_leverage') {
    $lev = intval($data['leverage'] ?? 1);
    if ($lev < 1) $lev = 1;
    $stmt = $conn->prepare("UPDATE sessions SET leverage = ? WHERE session_token = ?");
    $stmt->bind_param('is', $lev, $token);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success'=>true]);
    exit;
}

if ($action === 'tick') {
    // add mining for one second: amount = base_rate * leverage
    $s = $conn->prepare("SELECT mining_rate_per_sec, leverage, balance FROM sessions WHERE session_token = ?");
    $s->bind_param('s', $token);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();
    if (!$row) { echo json_encode(['success'=>false,'error'=>'Session not found']); exit; }
    $rate = floatval($row['mining_rate_per_sec']);
    $lev = intval($row['leverage']);
    $add = $rate * max(1,$lev);

    // update balance
    $stmt = $conn->prepare("UPDATE sessions SET balance = balance + ?, last_seen = NOW() WHERE session_token = ?");
    $stmt->bind_param('ds', $add, $token);
    $stmt->execute();
    $stmt->close();

    // insert log
    $ins = $conn->prepare("INSERT INTO mining_logs (session_token, action, amount, leverage) VALUES (?, 'tick', ?, ?)");
    $ins->bind_param('sdi', $token, $add, $lev);
    $ins->execute();
    $ins->close();

    // return new balance
    $s2 = $conn->prepare("SELECT balance FROM sessions WHERE session_token = ?");
    $s2->bind_param('s', $token);
    $s2->execute();
    $newbal = $s2->get_result()->fetch_assoc()['balance'];
    $s2->close();

    echo json_encode(['success'=>true, 'balance'=>floatval($newbal), 'last_added'=>floatval($add), 'leverage'=>$lev]);
    exit;
}

echo json_encode(['success'=>false, 'error'=>'Unknown action']);