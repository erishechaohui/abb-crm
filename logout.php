<?php
session_start();

$token = $_POST['logout_token'] ?? '';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
    || !isset($_SESSION['logout_token'])
    || !is_string($token)
    || !hash_equals($_SESSION['logout_token'], $token)
) {
    http_response_code(403);
    exit('Invalid logout request.');
}

$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
