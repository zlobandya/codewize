<?php
$pageTitle = 'Подписка';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/subscription_plans.php';
enforceCsrfToken();
if (isset($_GET['choose'])) {
    requireLogin();
}

$userId = $_SESSION['user_id'] ?? null;
$plans = subscriptionPlans();
$today = new DateTimeImmutable('today');
$error = '';
$activeSub = null;
$subscriptionHistory = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    $months = filter_input(INPUT_POST, 'months', FILTER_VALIDATE_INT);
    $plan = $plans[$months] ?? null;
    if (!$plan) {
        $error = 'Выберите срок подписки.';
    } else {
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $lock->execute([$userId]);
            if (getActiveSubscription($pdo, $userId)) {
                $pdo->rollBack();
                $error = 'У вас уже есть действующая подписка.';
            } else {
                $pdo->prepare("UPDATE subscription_logs SET is_active = 0 WHERE user_id = ? AND is_active = 1")->execute([$userId]);
                $pdo->prepare("UPDATE users SET subscription_tier = 'basic' WHERE id = ?")->execute([$userId]);
                $stmt = $pdo->prepare("INSERT INTO subscription_logs
                    (user_id, tier, price, duration_months, start_date, end_date) VALUES (?, 'basic', ?, ?, ?, ?)");
                $stmt->execute([$userId, $plan['price'], $months, $today->format('Y-m-d'),
                    subscriptionEndDate($today, $months)->format('Y-m-d')]);
                logActivity($pdo, $userId, 'subscription_change', "CodeWize Python · $months мес.");
                $pdo->commit();
                $_SESSION['subscription_tier'] = 'basic';
                header('Location: subscription.php', true, 303);
                exit;
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}

if ($userId !== null) {
    $stmt = $pdo->prepare("SELECT * FROM subscription_logs WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5");
    $stmt->execute([$userId]);
    $subscriptionHistory = $stmt->fetchAll();
    $activeSub = getActiveSubscription($pdo, $userId);
}
require __DIR__ . '/includes/header.php';
?>
<main class="subscription-page"><div class="container">
    <header class="subscription-hero">
        <p class="plan-kicker">CodeWize Python</p>
        <h1 class="page-title">Подписка на все миссии</h1>
        <p>Откройте проверку решений в семи дополнительных задачах. Выберите срок, который подходит вашему темпу обучения.</p>
        <?php if ($activeSub): ?>
            <p class="plan-status">Подписка действует до <?= formatDate($activeSub['end_date']) ?></p>
        <?php endif; ?>
    </header>
    <?php if ($error): ?><p role="alert" class="alert alert-error"><?= escape($error) ?></p><?php endif; ?>
    <div class="plan-grid">
        <?php foreach ($plans as $months => $plan): ?>
            <article class="plan-card<?= $months === 12 ? ' plan-best' : '' ?>">
                <h2><?= escape($plan['label']) ?></h2>
                <p class="plan-discount"><?= $plan['discount'] ? 'Скидка ' . $plan['discount'] . '%' : 'Базовая цена' ?></p>
                <p class="plan-total"><?= number_format($plan['price'], 0, ',', ' ') ?> ₽</p>
                <p class="plan-comparison">
                    <?php if ($plan['discount']): ?>
                        <del><?= number_format($plan['regular_price'], 0, ',', ' ') ?> ₽</del> за тот же срок
                    <?php else: ?>За весь срок<?php endif; ?>
                </p>
                <?php if (!$activeSub && $userId !== null): ?>
                    <form method="post">
                        <?= csrfInput() ?>
                        <button class="btn <?= $months === 12 ? 'btn-primary' : 'btn-outline' ?>" name="months" value="<?= $months ?>">
                            Оформить на <?= escape($plan['label']) ?>
                        </button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if ($userId === null): ?>
        <p class="center-heading"><a class="btn btn-primary" href="subscription.php?choose=1">Войти, чтобы оформить подписку</a></p>
    <?php endif; ?>
<?php if (!empty($subscriptionHistory)): ?>
            <div class="dash-card">
                <div class="dash-card-header">
                    <h2>История подписок</h2>
                </div>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Тариф</th>
                                <th>Срок</th>
                                <th>Цена</th>
                                <th>Начало</th>
                                <th>Окончание</th>
                                <th>Статус</th>
                                <th>Дата</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subscriptionHistory as $log): ?>
                                <tr>
                                    <td><?= getSubscriptionLabel($log['tier']) ?></td>
                                    <td><?= (int)$log['duration_months'] ?> мес.</td>
                                    <td><?= number_format($log['price'], 0, '.', ' ') ?> ₽</td>
                                    <td><?= formatDate($log['start_date']) ?></td>
                                    <td><?= formatDate($log['end_date']) ?></td>
                                    <td><?= $log['is_active'] && $log['end_date'] >= $today->format('Y-m-d') ? 'Активна' : 'Завершена' ?></td>
                                    <td><?= formatDate($log['created_at'], 'd.m.Y H:i') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
