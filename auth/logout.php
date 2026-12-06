<?php
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], 'logout', 'Выход из системы', $_SERVER['REMOTE_ADDR'] ?? null]);
}

$_SESSION = [];
session_destroy();
header('Location: /codewize04.12/index.php');
exit;
