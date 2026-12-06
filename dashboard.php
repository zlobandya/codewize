<?php
$pageTitle = 'Дашборд';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/progress.php';
requireLogin();

$userId = $_SESSION['user_id'];
$user = getUserById($pdo, $userId);
$xp = getUserExperience($pdo, $userId);
$level = experienceLevel($xp);
$levelXp = $xp % XP_PER_LEVEL;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE user_id = ?");
$stmt->execute([$userId]);
$totalSubmissions = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT challenge_id) FROM submissions WHERE user_id = ? AND status = 'correct'");
$stmt->execute([$userId]);
$solvedChallenges = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE user_id = ? AND status = 'correct'");
$stmt->execute([$userId]);
$correctSubmissions = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT s.*, c.title as challenge_title, c.difficulty, l.name as language_name, l.color as language_color
    FROM submissions s
    JOIN challenges c ON s.challenge_id = c.id
    JOIN languages l ON s.language_id = l.id
    WHERE s.user_id = ?
    ORDER BY s.created_at DESC
    LIMIT 10");
$stmt->execute([$userId]);
$recentSubmissions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT l.name, l.color, l.slug, COUNT(s.id) as count
    FROM submissions s
    JOIN languages l ON s.language_id = l.id
    WHERE s.user_id = ?
    GROUP BY s.language_id
    ORDER BY count DESC");
$stmt->execute([$userId]);
$languageStats = $stmt->fetchAll();

$recommendedWhere = '';
$recommendedParams = [$userId];
$userLanguageIds = getUserSelectedLanguageIds($pdo, $userId);
if (getUserLanguageLimit($pdo, $userId) !== PHP_INT_MAX) {
    if ($userLanguageIds) {
        $placeholders = implode(',', array_fill(0, count($userLanguageIds), '?'));
        $recommendedWhere = " AND c.language_id IN ($placeholders)";
        $recommendedParams = array_merge($recommendedParams, $userLanguageIds);
    } else {
        $recommendedWhere = ' AND 1 = 0';
    }
}

$stmt = $pdo->prepare("SELECT c.*, l.name as language_name, l.color as language_color
    FROM challenges c
    JOIN languages l ON c.language_id = l.id
    WHERE c.is_active = 1 AND c.id NOT IN (
        SELECT challenge_id FROM submissions WHERE user_id = ? AND status = 'correct'
    )
    $recommendedWhere
    ORDER BY c.difficulty = 'easy' DESC, c.solved_count DESC
    LIMIT 6");
$stmt->execute($recommendedParams);
$recommendedChallenges = $stmt->fetchAll();
$stmt = $pdo->prepare("SELECT c.slug,c.title,s.code FROM submissions s JOIN challenges c ON c.id=s.challenge_id
    JOIN (SELECT challenge_id, MAX(id) AS latest FROM submissions WHERE user_id=? AND status='correct' GROUP BY challenge_id) accepted
    ON accepted.latest=s.id ORDER BY s.id DESC");
$stmt->execute([$userId]);
$mySolutions = $stmt->fetchAll();
$solvedSlugs = array_column($mySolutions, 'slug');
$resume = null;
$topics = [];
foreach (json_decode(file_get_contents(__DIR__ . '/includes/courses.json'), true) as $key => $course) {
    foreach ($course['lessons'] as $entry) {
        $topics[$entry['slug']] = $entry['topic'];
        if ($resume === null && !in_array($entry['slug'], $solvedSlugs, true)) {
            $resume = ['course' => $key, 'lesson' => $entry['slug'], 'title' => $entry['title']];
        }
    }
}
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="dashboard-page">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1 class="page-title">С возвращением, <?= escape($user['full_name'] ?: $user['username']) ?>!</h1>
                <p class="page-subtitle">Вот ваша статистика и рекомендованные задачи</p>
            </div>
            <div class="tier-badge tier-<?= $user['subscription_tier'] ?>">
                <?= getSubscriptionLabel($user['subscription_tier']) ?>
            </div>
        </div>

        <section class="dash-card lab-body xp-card" aria-labelledby="xp-title">
            <div class="xp-header">
                <h2 id="xp-title">Уровень <?= $level ?> <span>· <?= $xp ?> XP</span></h2>
                <a href="leaderboard.php">Таблица лидеров →</a>
            </div>
            <progress value="<?= $levelXp ?>" max="<?= XP_PER_LEVEL ?>" aria-label="Прогресс до следующего уровня"></progress>
            <p>До уровня <?= $level + 1 ?> осталось <?= XP_PER_LEVEL - $levelXp ?> XP.</p>
        </section>

        <section class="dash-card lab-body"><h2>Мои решения</h2>
        <?php if (!$mySolutions): ?><p>Здесь появится код после первой успешно решённой задачи.</p><?php endif; ?>
        <?php foreach ($mySolutions as $solution): ?>
        <details><summary><?= escape($solution['title']) ?> · Открыть мой код</summary>
        <p><?= escape($topics[$solution['slug']] ?? '') ?></p><pre class="lesson-example"><code><?= escape($solution['code']) ?></code></pre></details>
        <?php endforeach; ?>
        <?php if ($resume): ?><a class="btn btn-outline" href="courses.php?<?= escape(http_build_query(['course'=>$resume['course'],'lesson'=>$resume['lesson']])) ?>">Следующая тема · <?= escape($resume['title']) ?> →</a><?php endif; ?></section>
        <?php if (completedIntro($pdo,$userId)) require __DIR__ . '/includes/station_report.php'; ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-icon-solved">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $solvedChallenges ?></span>
                    <span class="stat-label">Решено задач</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon-total">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $totalSubmissions ?></span>
                    <span class="stat-label">Всего попыток</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon-rate">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10"></path><path d="M12 20V4"></path><path d="M6 20v-6"></path></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $totalSubmissions > 0 ? round($correctSubmissions / $totalSubmissions * 100) : 0 ?>%</span>
                    <span class="stat-label">Успешность</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon-tier">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= count($languageStats) ?></span>
                    <span class="stat-label">Языков изучено</span>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="dash-card dash-card-recommended">
                <div class="dash-card-header">
                    <h2>Рекомендуемые задачи</h2>
                    <a href="/codewize04.12/challenges.php" class="dash-card-link">Все задачи →</a>
                </div>
                <div class="dash-card-body">
                    <?php if (empty($recommendedChallenges)): ?>
                        <div class="empty-state">
                            <p>Вы решили все задачи! 🎉</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recommendedChallenges as $ch): ?>
                            <a href="/codewize04.12/challenge.php?id=<?= $ch['id'] ?>" class="recommended-item">
                                <span class="diff-dot diff-<?= $ch['difficulty'] ?>"></span>
                                <span class="rec-title"><?= escape($ch['title']) ?></span>
                                <span class="rec-lang" style="color: <?= escape($ch['language_color']) ?>"><?= escape($ch['language_name']) ?></span>
                                <span class="rec-points">+<?= (int)$ch['points'] ?> XP</span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dash-card dash-card-activity">
                <div class="dash-card-header">
                    <h2>Последние попытки</h2>
                    <a href="/codewize04.12/challenges.php" class="dash-card-link">Все →</a>
                </div>
                <div class="dash-card-body">
                    <?php if (empty($recentSubmissions)): ?>
                        <div class="empty-state">
                            <p>У вас пока нет попыток. <a href="/codewize04.12/challenges.php">Решите первую задачу!</a></p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentSubmissions as $sub): ?>
                            <div class="activity-item">
                                <div class="activity-info">
                                    <span class="activity-title"><?= escape($sub['challenge_title'])?></span>
                                    <span class="activity-lang" style="color: <?= escape($sub['language_color']) ?>"><?= escape($sub['language_name'])?></span>
                                </div>
                                <div class="activity-meta">
                                    <?= getStatusBadge($sub['status']) ?>
                                    <span class="activity-time"><?= timeAgo($sub['created_at'])?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <a class="btn btn-primary" href="courses.php">Перейти к курсам Python</a>
<?php if (!empty($languageStats)): ?>
        <div class="dash-card dash-card-languages">
            <div class="dash-card-header">
                <h2>Активность по языкам</h2>
            </div>
            <div class="lang-bars">
                <?php $maxCount = max(array_column($languageStats, 'count')); ?>
                <?php foreach ($languageStats as $stat): ?>
                    <div class="lang-bar-item">
                        <span class="lang-bar-name" style="color: <?= escape($stat['color']) ?>"><?= escape($stat['name'])?></span>
                        <div class="lang-bar-track">
                            <div class="lang-bar-fill" style="width: <?= round($stat['count'] / $maxCount * 100) ?>%; background: <?= escape($stat['color'])?>"></div>
                        </div>
                        <span class="lang-bar-count"><?= $stat['count']?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
