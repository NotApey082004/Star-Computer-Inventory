<?php
if (session_status() === PHP_SESSION_NONE) session_start();
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) return false;
    $valid = hash_equals($_SESSION['csrf_token'], $token);
    if ($valid) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $valid;
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}
?>