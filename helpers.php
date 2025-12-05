<?php
// helpers.php
include_once 'config.php';
session_start();

// ensure a session_token exists in PHP session and DB
function ensure_session_token($conn) {
    if (!isset($_SESSION['session_token'])) {
        // create a token
        $token = bin2hex(random_bytes(16));
        $_SESSION['session_token'] = $token;

        // insert into DB
        $stmt = $conn->prepare("INSERT INTO sessions (session_token) VALUES (?)");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $stmt->close();
    } else {
        $token = $_SESSION['session_token'];
        // update last_seen or create if missing
        $stmt = $conn->prepare("SELECT id FROM sessions WHERE session_token = ?");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows === 0) {
            $stmt->close();
            $ins = $conn->prepare("INSERT INTO sessions (session_token) VALUES (?)");
            $ins->bind_param('s', $token);
            $ins->execute();
            $ins->close();
        } else {
            $stmt->close();
            $upd = $conn->prepare("UPDATE sessions SET last_seen = NOW() WHERE session_token = ?");
            $upd->bind_param('s', $token);
            $upd->execute();
            $upd->close();
        }
    }
    return $_SESSION['session_token'];
}