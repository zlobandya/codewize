<?php
$pageTitle = 'Просмотр пользователя';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
enforceCsrfToken();

$userId = intval($_GET['id'] ?? 0);
$user = getUserById($pdo, $userId);

if (!$user) {
    header('Location: /codewize04.12/admin/users.php');
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE user_id = ?");
$stmt->execute([$userId]);
$totalSubmissions = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT challenge_id) FROM submissions WHERE user_id = ? AND status = 'correct'");
$stmt->execute([$userId]);
$solvedCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT s.*, c.title as challenge_title, c.difficulty, l.name as language_name
    FROM submissions s
    JOIN challenges c ON s.challenge_id = c.id
    JOIN languages l ON s.language_id = l.id
    WHERE s.user_id = ?
    ORDER BY s.created_at DESC LIMIT 20");
$stmt->execute([$userId]);
$submissions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM subscription_logs WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$subscriptionLogs = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$userId]);
$activityLogs = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_active'])) {
        if ($userId === (int)$_SESSION['user_id']) {
            header("Location: /codewize04.12/admin/user_view.php?id=$userId&error=self_block");
            exit;
        }
        $newStatus = $user['is_active'] ? 0 : 1;
        $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$newStatus, $userId]);
        logActivity($pdo, $_SESSION['user_id'], 'admin_toggle_user', "Изменение статуса пользователя #$userId на $newStatus");
        header("Location: /codewize04.12/admin/user_view.php?id=$userId&success=status");
        exit;
    }
}

$success = $_GET['success'] ?? '';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-page">
    <div class="container">
        <div class="admin-header">
            <div>
                <a href="/codewize04.12/admin/users.php" class="back-link">← Все пользователи</a>
                <h1 class="page-title"><?= escape($user['username']) ?></h1>
            </div>
        </div>

        <?php if ($success === 'tier'): ?>
            <div class="alert alert-success">Тариф обновлен</div>
        <?php elseif ($success === 'status'): ?>
            <div class="alert alert-success">Статус обновлен</div>
        <?php endif; ?>

        <div class="user-detail-grid">
            <div class="dash-card">
                <div class="dash-card-header"><h2>Информация</h2></div>
                <div class="user-info-list">
                    <div class="info-item"><span>ID</span><span><?= $user['id'] ?></span></div>
                    <div class="info-item"><span>Имя</span><span><?= escape($user['full_name'] ?: '—') ?></span></div>
                    <div class="info-item"><span>Email</span><span><?= escape($user['email']) ?></span></div>
                    <div class="info-item"><span>Тариф</span><span class="tier-badge tier-<?= $user['subscription_tier'] ?>"><?= getSubscriptionLabel($user['subscription_tier']) ?></span></div>
                    <div class="info-item"><span>Статус</span><span><?= $user['is_active'] ? 'Активен' : 'Заблокирован' ?></span></div>
                    <div class="info-item"><span>Админ</span><span><?= $user['is_admin'] ? 'Да' : 'Нет' ?></span></div>
                    <div class="info-item"><span>Регистрация</span><span><?= formatDate($user['created_at'], 'd.m.Y H:i') ?></span></div>
                    <div class="info-item"><span>Последний вход</span><span><?= $user['last_login'] ? formatDate($user['last_login'], 'd.m.Y H:i') : '—' ?></span></div>
                    <div class="info-item"><span>Всего попыток</span><span><?= $totalSubmissions ?></span></div>
                    <div class="info-item"><span>Решено задач</span><span><?= $solvedCount ?></span></div>
                </div>
            </div>

            <div class="dash-card">
                <div class="dash-card-header"><h2>Действия</h2></div>
                <div class="admin-actions">
                    
                    <form method="POST">
                        <?= csrfInput() ?>
                        <button type="submit" name="toggle_active" class="btn <?= $user['is_active'] ? 'btn-danger' : 'btn-success' ?>"
                            onclick="return confirm('Подтвердите действие')">
                            <?= $user['is_active'] ? 'Заблокировать пользователя' : 'Разблокировать пользователя' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-header"><h2>Попытки решений (последние 20)</h2></div>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr><th>Задача</th><th>Язык</th><th>Статус</th><th>Дата</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($submissions)): ?>
                            <tr><td colspan="4">Нет попыток</td></tr>
                        <?php else: ?>
                            <?php foreach ($submissions as $s): ?>
                                <tr>
                                    <td><?= escape($s['challenge_title']) ?></td>
                                    <td><?= escape($s['language_name']) ?></td>
                                    <td><?= getStatusBadge($s['status']) ?></td>
                                    <td><?= formatDate($s['created_at'], 'd.m.Y H:i') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (!empty($activityLogs)): ?>
        <div class="dash-card">
            <div class="dash-card-header"><h2>Активность</h2></div>
            <div class="table-wrapper">
                <table class="table">
                    <thead><tr><th>Действие</th><th>Детали</th><th>IP</th><th>Дата</th></tr></thead>
                    <tbody>
                        <?php foreach ($activityLogs as $log): ?>
                            <tr>
                                <td><?= escape($log['action']) ?></td>
                                <td><?= escape($log['details'] ?? '—') ?></td>
                                <td><?= escape($log['ip_address'] ?? '—') ?></td>
                                <td><?= formatDate($log['created_at'], 'd.m.Y H:i') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
