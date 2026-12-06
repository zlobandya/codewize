<?php
$pageTitle = 'Админ панель';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalChallenges = $pdo->query("SELECT COUNT(*) FROM challenges")->fetchColumn();
$totalSubmissions = $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$totalCorrect = $pdo->query("SELECT COUNT(*) FROM submissions WHERE status = 'correct'")->fetchColumn();

$stmt = $pdo->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM users GROUP BY DATE(created_at) ORDER BY date DESC LIMIT 7");
$recentUsers = $stmt->fetchAll();

$stmt = $pdo->query("SELECT u.id, u.username, u.email, u.subscription_tier, u.is_active, u.last_login, u.created_at, 
    (SELECT COUNT(*) FROM submissions WHERE user_id = u.id) as submissions,
    (SELECT COUNT(*) FROM submissions WHERE user_id = u.id AND status = 'correct') as solved
    FROM users u ORDER BY u.created_at DESC LIMIT 10");
$recentUsersList = $stmt->fetchAll();
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-page">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1 class="page-title">Админ панель</h1>
                <p class="page-subtitle">Управление платформой CodeWize</p>
            </div>
            <a href="/codewize04.12/admin/users.php" class="btn btn-primary">Управление пользователями</a>
        </div>

        <div class="admin-stats">
            <div class="stat-card stat-card-admin">
                <div class="stat-icon stat-icon-users">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $totalUsers ?></span>
                    <span class="stat-label">Пользователей</span>
                </div>
            </div>
            <div class="stat-card stat-card-admin">
                <div class="stat-icon stat-icon-tasks">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $totalChallenges ?></span>
                    <span class="stat-label">Задач</span>
                </div>
            </div>
            <div class="stat-card stat-card-admin">
                <div class="stat-icon stat-icon-submissions">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $totalSubmissions ?></span>
                    <span class="stat-label">Всего попыток</span>
                </div>
            </div>
            <div class="stat-card stat-card-admin">
                <div class="stat-icon stat-icon-correct">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $totalCorrect ?></span>
                    <span class="stat-label">Успешных решений</span>
                </div>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-header">
                <h2>Последние пользователи</h2>
                <a href="/codewize04.12/admin/users.php" class="dash-card-link">Все пользователи →</a>
            </div>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Пользователь</th>
                            <th>Email</th>
                            <th>Тариф</th>
                            <th>Задачи</th>
                            <th>Решено</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentUsersList as $u): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td>
                                    <a href="/codewize04.12/admin/user_view.php?id=<?= $u['id'] ?>" class="user-link">
                                        <?= escape($u['username']) ?>
                                    </a>
                                </td>
                                <td><?= escape($u['email']) ?></td>
                                <td><span class="tier-badge tier-<?= $u['subscription_tier'] ?>"><?= getSubscriptionLabel($u['subscription_tier']) ?></span></td>
                                <td><?= $u['submissions'] ?></td>
                                <td><?= $u['solved'] ?></td>
                                <td><?= $u['is_active'] ? '<span class="status-active">Активен</span>' : '<span class="status-blocked">Заблокирован</span>' ?></td>
                                <td>
                                    <a href="/codewize04.12/admin/user_view.php?id=<?= $u['id'] ?>" class="btn btn-ghost btn-xs">Просмотр</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
