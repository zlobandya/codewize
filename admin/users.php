<?php
$pageTitle = 'Пользователи';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
enforceCsrfToken();

$search = trim($_GET['search'] ?? '');
$tier = $_GET['tier'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}


$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u $where");
$countStmt->execute($params);
$totalUsers = $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalUsers / $perPage));
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT u.*, 
    (SELECT COUNT(*) FROM submissions WHERE user_id = u.id) as submissions,
    (SELECT COUNT(DISTINCT challenge_id) FROM submissions WHERE user_id = u.id AND status = 'correct') as solved
    FROM users u $where
    ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_active'])) {
    $userId = intval($_POST['user_id']);
    if ($userId === (int)$_SESSION['user_id']) {
        header('Location: /codewize04.12/admin/users.php?error=self_block');
        exit;
    }
    $stmt = $pdo->prepare("SELECT is_active FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if ($user) {
        $newStatus = $user['is_active'] ? 0 : 1;
        $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$newStatus, $userId]);
        logActivity($pdo, $_SESSION['user_id'], 'admin_toggle_user', "Изменение статуса пользователя #$userId на $newStatus");
        header('Location: /codewize04.12/admin/users.php');
        exit;
    }
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-page">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1 class="page-title">Управление пользователями</h1>
                <p class="page-subtitle">Всего пользователей: <?= $totalUsers ?></p>
            </div>
            <a href="/codewize04.12/admin/export.php" class="btn btn-ghost">Экспорт</a>
        </div>

        <div class="admin-filters">
            <form method="GET" class="filters-form">
                <div class="search-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" class="search-input" placeholder="Поиск пользователей..." value="<?= escape($search) ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">Фильтр</button>
            </form>
        </div>

        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пользователь</th>
                        <th>Email</th>
                        <th>Тариф</th>
                        <th>Рег.</th>
                        <th>Задач</th>
                        <th>Решено</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td>
                                <div class="user-cell">
                                    <span class="avatar-xs"><?= getInitials($u['full_name'] ?: $u['username']) ?></span>
                                    <div>
                                        <a href="/codewize04.12/admin/user_view.php?id=<?= $u['id'] ?>" class="user-link"><?= escape($u['username']) ?></a>
                                        <?php if ($u['full_name']): ?>
                                            <span class="user-fullname"><?= escape($u['full_name']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= escape($u['email']) ?></td>
                            <td><span class="tier-badge tier-<?= $u['subscription_tier'] ?>"><?= getSubscriptionLabel($u['subscription_tier']) ?></span></td>
                            <td><?= formatDate($u['created_at'], 'd.m.Y') ?></td>
                            <td><?= $u['submissions'] ?></td>
                            <td><?= $u['solved'] ?></td>
                            <td><?= $u['is_active'] ? '<span class="status-active">Активен</span>' : '<span class="status-blocked">Блок</span>' ?></td>
                            <td class="actions-cell">
                                <a href="/codewize04.12/admin/user_view.php?id=<?= $u['id'] ?>" class="btn btn-ghost btn-xs">Просмотр</a>
                                <form method="POST" style="display:inline">
                                    <?= csrfInput() ?>
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" name="toggle_active" class="btn btn-ghost btn-xs <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>"
                                        onclick="return confirm('<?= $u['is_active'] ? 'Заблокировать' : 'Разблокировать' ?> пользователя?')">
                                        <?= $u['is_active'] ? 'Заблокировать' : 'Разблокировать' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
