<?php
$pageTitle = 'Задачи';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$selectedLang = $_GET['language'] ?? '';
$selectedDifficulty = $_GET['difficulty'] ?? '';
$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 12;

$curriculum = json_decode(file_get_contents(__DIR__ . '/includes/courses.json'), true);
$missionOrder = [];
foreach ($curriculum as $course) {
    foreach ($course['lessons'] as $lesson) {
        $missionOrder[$lesson['slug']] = $lesson['free'];
    }
}
$orderedSlugs = implode(',', array_map([$pdo, 'quote'], array_keys($missionOrder)));
$where = "WHERE l.slug = 'python' AND c.is_active = 1 AND c.slug IN ($orderedSlugs)";
$params = [];

if ($selectedLang) {
    $where .= " AND l.slug = ?";
    $params[] = $selectedLang;
}
if ($selectedDifficulty) {
    $where .= " AND c.difficulty = ?";
    $params[] = $selectedDifficulty;
}
if ($search) {
    $where .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$solvedIds = [];
$userLangIds = [];
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT challenge_id FROM submissions WHERE user_id = ? AND status = 'correct'");
    $stmt->execute([$_SESSION['user_id']]);
    $solvedIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $userLangIds = getUserSelectedLanguageIds($pdo, $_SESSION['user_id']);
    if (getUserLanguageLimit($pdo, $_SESSION['user_id']) !== PHP_INT_MAX) {
        if (!empty($userLangIds)) {
            $placeholders = implode(',', array_fill(0, count($userLangIds), '?'));
            $where .= " AND c.language_id IN ($placeholders)";
            $params = array_merge($params, $userLangIds);
        } else {
            $where .= " AND 1 = 0";
        }
    }
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM challenges c JOIN languages l ON c.language_id = l.id $where");
$countStmt->execute($params);
$totalChallenges = $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalChallenges / $perPage));
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT c.*, l.name as language_name, l.color as language_color, l.slug as language_slug
    FROM challenges c
    JOIN languages l ON c.language_id = l.id
    $where
    ORDER BY FIELD(c.slug, $orderedSlugs)
    LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$challenges = $stmt->fetchAll();

$languages = getLanguages($pdo);
$difficulties = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];

?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="challenges-page">
    <div class="container">
        <div class="challenges-header">
            <h1 class="page-title">Задачи</h1>
            <p class="page-subtitle">Выберите задачу и начните решать</p>
            <?php if (isLoggedIn() && empty($userLangIds) && getUserLanguageLimit($pdo, $_SESSION['user_id']) !== PHP_INT_MAX): ?>
                <div class="alert" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); color: var(--orange); margin-top: 12px;">
                    Выберите языки программирования в <a href="/codewize04.12/select_languages.php" style="color: var(--accent); text-decoration: underline;">настройках подписки</a>, чтобы видеть доступные задачи.
                </div>
            <?php endif; ?>
        </div>

        <div class="challenges-filters">
            <form method="GET" class="filters-form">
                <div class="search-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" class="search-input" placeholder="Поиск задач..." value="<?= escape($search) ?>">
                </div>
                <div class="filter-group">

                    <select name="difficulty" class="filter-select">
                        <option value="">Любая сложность</option>
                        <?php foreach ($difficulties as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $selectedDifficulty === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Фильтр</button>
                </div>
            </form>
        </div>

        <div class="challenges-grid">
            <?php if (empty($challenges)): ?>
                <div class="empty-state full-width">
                    <p>Задачи не найдены</p>
                </div>
            <?php else: ?>
                <?php foreach ($challenges as $ch): ?>
                    <a href="/codewize04.12/challenge.php?id=<?= $ch['id'] ?>" class="challenge-card">
                        <div class="challenge-card-header">
                            <span><?= $missionOrder[$ch['slug']] ? 'Бесплатно' : 'По подписке' ?></span>
                            <?php if (in_array($ch['id'], $solvedIds)): ?>
                                <span class="solved-badge">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    Решено
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 class="challenge-card-title"><?= escape($ch['title']) ?></h3>
                        <p class="challenge-card-desc"><?= truncate(strip_tags($ch['description']), 100) ?></p>
                        <div class="challenge-card-footer">
                            <span class="challenge-lang" style="color: <?= escape($ch['language_color']) ?>"><?= escape($ch['language_name']) ?></span>
                            <span class="challenge-solved"><?= $ch['solved_count'] ?> решений</span>
                            <span class="challenge-points">+<?= (int)$ch['points'] ?> XP</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
