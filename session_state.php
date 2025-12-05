<?php
// session_state.php
include_once 'helpers.php';
header('Content-Type: application/json');

$token = ensure_session_token($conn);
$stmt = $conn->prepare("SELECT balance, leverage FROM sessions WHERE session_token = ?");
$stmt->bind_param('s', $token);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

// check if last action was start (simple heuristic)
$q = $conn->prepare("SELECT action FROM mining_logs WHERE session_token = ? ORDER BY id DESC LIMIT 1");
$q->bind_param('s', $token);
$q->execute();
$last = $q->get_result()->fetch_assoc();
$q->close();

$mining_active = ($last && $last['action'] === 'start');

echo json_encode(['balance'=>floatval($res['balance']), 'mining_active'=>$mining_active, 'leverage'=>intval($res['leverage'])]);