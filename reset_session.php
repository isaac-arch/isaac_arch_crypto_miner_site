<?php
// reset_session.php
include_once 'helpers.php';
header('Content-Type: application/json');
if (isset($_SESSION['session_token'])) {
    $token = $_SESSION['session_token'];
    // delete session row and logs & transactions
    $del = $conn->prepare("DELETE FROM sessions WHERE session_token = ?");
    $del->bind_param('s', $token);
    $del->execute();
    $del->close();

    $conn->prepare("DELETE FROM mining_logs WHERE session_token = ?")->bind_param('s',$token);
    $conn->prepare("DELETE FROM deposits WHERE session_token = ?")->bind_param('s',$token);
    $conn->prepare("DELETE FROM withdrawals WHERE session_token = ?")->bind_param('s',$token);

    $_SESSION = [];
    session_destroy();
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false,'error'=>'No session']);
}