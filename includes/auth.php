<?php
require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: /codewize04.12/auth/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /codewize04.12/dashboard.php');
        exit;
    }
}

function getUserById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getLanguages($pdo) {
    $stmt = $pdo->query("SELECT * FROM languages WHERE is_active = 1 AND slug = 'python' ORDER BY name");
    return $stmt->fetchAll();
}

function getUserLanguageLimit($pdo, $userId) {
    return 1;
}

function getUserSelectedLanguages($pdo, $userId) {
    return getLanguages($pdo);
}

function getUserSelectedLanguageIds($pdo, $userId) {
    return array_column(getLanguages($pdo), 'id');
}

function getActiveSubscription($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM subscription_logs WHERE user_id = ? AND is_active = 1 AND end_date >= CURDATE() ORDER BY end_date DESC LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function canUserChangeLanguages($pdo, $userId) {
    $sub = getActiveSubscription($pdo, $userId);
    return !$sub;
}

function getLanguageLimitForTier($tier) {
    switch ($tier) {
        case 'basic': return 1;
        case 'advanced': return 3;
        case 'expert': return PHP_INT_MAX;
        default: return 1;
    }
}

function getSubscriptionPrice($tier) {
    $prices = [
        'basic' => 499,
        'advanced' => 999,
        'expert' => 1999,
    ];
    return $prices[$tier] ?? 0;
}

function getSubscriptionLabel($tier) {
    return 'CodeWize Python';
}

function getDifficultyBadge($difficulty) {
    $badges = [
        'easy' => '<span class="badge badge-easy">Easy</span>',
        'medium' => '<span class="badge badge-medium">Medium</span>',
        'hard' => '<span class="badge badge-hard">Hard</span>',
    ];
    return $badges[$difficulty] ?? $difficulty;
}

function logActivity($pdo, $userId, $action, $details = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $action, $details, $ip]);
}
