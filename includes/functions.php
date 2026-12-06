<?php
function escape($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfInput() {
    return '<input type="hidden" name="csrf_token" value="' . escape(csrfToken()) . '">';
}

function isValidCsrfToken($token) {
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function enforceCsrfToken() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        exit('Сессия формы устарела. Вернитесь назад, обновите страницу и повторите действие.');
    }
}

function canUserAccessLanguage($pdo, $userId, $languageId) {
    if (getUserLanguageLimit($pdo, $userId) === PHP_INT_MAX) {
        return true;
    }

    return in_array((int)$languageId, array_map('intval', getUserSelectedLanguageIds($pdo, $userId)), true);
}

function truncate($str, $length = 100) {
    if (mb_strlen($str) > $length) {
        return mb_substr($str, 0, $length) . '...';
    }
    return $str;
}

function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) return 'только что';
    if ($diff < 3600) return floor($diff / 60) . ' мин. назад';
    if ($diff < 86400) return floor($diff / 3600) . ' ч. назад';
    if ($diff < 2592000) return floor($diff / 86400) . ' дн. назад';
    return date('d.m.Y', $timestamp);
}

function getInitials($name) {
    $parts = explode(' ', $name);
    $initials = '';
    foreach ($parts as $part) {
        if (!empty($part)) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }
    return $initials ?: '?';
}

function formatDate($date, $format = 'd.m.Y') {
    return date($format, strtotime($date));
}

function getStatusBadge($status) {
    $badges = [
        'correct' => '<span class="status status-correct"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg> Принято</span>',
        'wrong' => '<span class="status status-wrong"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg> Неверно</span>',
        'pending' => '<span class="status status-pending"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg> Ожидание</span>',
        'error' => '<span class="status status-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg> Ошибка</span>',
    ];
    return $badges[$status] ?? $status;
}

function completedIntro($pdo, $userId) {
    $query = $pdo->prepare("SELECT COUNT(DISTINCT c.slug) FROM submissions s JOIN challenges c ON c.id=s.challenge_id
        WHERE s.user_id=? AND s.status='correct' AND c.slug IN ('radio','cargo','power')");
    $query->execute([$userId]);
    return (int)$query->fetchColumn() === 3;
}
