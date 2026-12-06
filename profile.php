<?php
$pageTitle = 'Профиль';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();
enforceCsrfToken();

$userId = $_SESSION['user_id'];
$user = getUserById($pdo, $userId);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $github = trim($_POST['github'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmNewPassword = $_POST['confirm_new_password'] ?? '';

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId]);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Неверный формат email';
    } elseif ($stmt->fetchColumn() > 0) {
        $error = 'Email уже используется другим пользователем';
    } else {
        if (!empty($currentPassword) && !empty($newPassword)) {
            if (!password_verify($currentPassword, $user['password'])) {
                $error = 'Текущий пароль неверен';
            } elseif ($newPassword !== $confirmNewPassword) {
                $error = 'Новые пароли не совпадают';
            } elseif (strlen($newPassword) < 6) {
                $error = 'Новый пароль должен содержать минимум 6 символов';
            } else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, bio = ?, github = ?, website = ?, email = ?, password = ? WHERE id = ?");
                $stmt->execute([$fullName, $bio, $github, $website, $email, $hashedPassword, $userId]);
                $success = 'Профиль обновлен!';
            }
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, bio = ?, github = ?, website = ?, email = ? WHERE id = ?");
            $stmt->execute([$fullName, $bio, $github, $website, $email, $userId]);
            $success = 'Профиль обновлен!';
        }
        if ($success) {
            logActivity($pdo, $userId, 'profile_update', 'Обновление профиля');
            $user = getUserById($pdo, $userId);
        }
    }
}
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="profile-page">
    <div class="container">
        <div class="profile-header-card">
            <div class="profile-avatar">
                <span class="avatar-large"><?= getInitials($user['full_name'] ?: $user['username']) ?></span>
            </div>
            <div class="profile-info">
                <h1><?= escape($user['full_name'] ?: $user['username']) ?></h1>
                <p class="profile-username">@<?= escape($user['username']) ?></p>
                <div class="profile-meta">
                    <span class="tier-badge tier-<?= $user['subscription_tier'] ?>"><?= getSubscriptionLabel($user['subscription_tier']) ?></span>
                    <span>Зарегистрирован: <?= formatDate($user['created_at']) ?></span>
                </div>
                <div class="profile-langs" style="margin-top: 8px;">
                    <?php
                    $profileLangs = getUserSelectedLanguages($pdo, $userId);
                    if (!empty($profileLangs)):
                    ?>
                        <span style="font-size: 0.85rem; color: var(--text-muted);">Языки:</span>
                        <?php foreach ($profileLangs as $pl): ?>
                            <span class="selected-lang-tag" style="color: <?= escape($pl['color']) ?>"><?= escape($pl['name']) ?></span>
                        <?php endforeach; ?>
                        <a href="/codewize04.12/courses.php" class="btn btn-ghost btn-xs" style="margin-left: 4px;">К курсам</a>
                    <?php else: ?>
                        <a href="/codewize04.12/courses.php" class="btn btn-outline btn-xs">К курсам</a>
                    <?php endif; ?>
                </div>
                <?php if ($user['bio']): ?>
                    <p class="profile-bio"><?= escape($user['bio']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= escape($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= escape($success) ?></div>
        <?php endif; ?>

        <div class="profile-form-card">
            <h2>Редактировать профиль</h2>
            <form method="POST" class="profile-form">
                <?= csrfInput() ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Полное имя</label>
                        <input type="text" id="full_name" name="full_name" class="form-input" value="<?= escape($user['full_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-input" value="<?= escape($user['email']) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="bio">О себе</label>
                    <textarea id="bio" name="bio" class="form-input form-textarea" rows="3"><?= escape($user['bio'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="github">GitHub</label>
                        <input type="text" id="github" name="github" class="form-input" value="<?= escape($user['github'] ?? '') ?>" placeholder="username">
                    </div>
                    <div class="form-group">
                        <label for="website">Веб-сайт</label>
                        <input type="text" id="website" name="website" class="form-input" value="<?= escape($user['website'] ?? '') ?>" placeholder="https://">
                    </div>
                </div>

                <h3 class="form-section-title">Смена пароля</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="current_password">Текущий пароль</label>
                        <input type="password" id="current_password" name="current_password" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="new_password">Новый пароль</label>
                        <input type="password" id="new_password" name="new_password" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="confirm_new_password">Подтвердите пароль</label>
                        <input type="password" id="confirm_new_password" name="confirm_new_password" class="form-input">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
