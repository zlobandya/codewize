<?php
$pageTitle = 'Таблица лидеров';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/progress.php';

$leaders = $pdo->query("SELECT u.id, u.username, COUNT(*) AS solved_count, SUM(c.points) AS xp
    FROM (SELECT DISTINCT user_id, challenge_id FROM submissions WHERE status = 'correct') solved
    JOIN users u ON u.id = solved.user_id
    JOIN challenges c ON c.id = solved.challenge_id
    WHERE u.is_active = 1
    GROUP BY u.id, u.username
    ORDER BY xp DESC, solved_count DESC, u.id ASC")->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<main class="dashboard-page"><div class="container">
    <header class="center-heading">
        <h1 class="page-title">Таблица лидеров</h1>
        <p>Получайте XP за задачи и повышайте уровень каждые <?= XP_PER_LEVEL ?> XP.</p>
    </header>
    <div class="dash-card">
        <?php if (!$leaders): ?>
            <p class="lab-body">В таблице появятся участники, которые решили хотя бы одну задачу.</p>
        <?php else: ?>
            <div class="table-wrapper"><table class="table">
                <thead><tr><th>Место</th><th>Участник</th><th>Уровень</th><th>Решено</th><th>Опыт</th></tr></thead>
                <tbody>
                    <?php foreach ($leaders as $index => $leader): ?>
                        <?php $isCurrentUser = isLoggedIn() && (int)$_SESSION['user_id'] === (int)$leader['id']; ?>
                        <tr<?= $isCurrentUser ? ' class="leader-self"' : '' ?>>
                            <td><?= $index + 1 ?></td>
                            <th scope="row"><?= escape($leader['username']) ?><?= $isCurrentUser ? ' · Вы' : '' ?></th>
                            <td><?= experienceLevel((int)$leader['xp']) ?></td>
                            <td><?= (int)$leader['solved_count'] ?></td>
                            <td><strong class="challenge-points-label"><?= (int)$leader['xp'] ?> XP</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
