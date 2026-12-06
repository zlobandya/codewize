<?php
$pageTitle = 'Регистрация';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
enforceCsrfToken();

if (isLoggedIn()) {
    header('Location: /codewize04.12/dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $fullName = trim($_POST['full_name'] ?? '');

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Заполните все обязательные поля';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Неверный формат email';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } elseif ($password !== $confirmPassword) {
        $error = 'Пароли не совпадают';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = 'Имя пользователя может содержать только буквы, цифры и _';
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Имя пользователя или email уже заняты';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, subscription_tier) VALUES (?, ?, ?, ?, 'basic')");
            $stmt->execute([$username, $email, $hashedPassword, $fullName]);

            $userId = $pdo->lastInsertId();
            logActivity($pdo, $userId, 'register', 'Регистрация нового пользователя');

            $success = 'Регистрация успешна! Теперь вы можете войти.';
        }
    }
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <a href="/codewize04.12/index.php" class="auth-logo">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="16 18 22 12 16 6"></polyline>
                    <polyline points="8 6 2 12 8 18"></polyline>
                </svg>
                <span>CodeWize</span>
            </a>
            <h1>Создать аккаунт</h1>
            <p>Начните свой путь в программировании</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= escape($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= escape($success) ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <?= csrfInput() ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="username">Имя пользователя <span class="required">*</span></label>
                    <input type="text" id="username" name="username" class="form-input" placeholder="john_doe" required>
                </div>
                <div class="form-group">
                    <label for="full_name">Полное имя</label>
                    <input type="text" id="full_name" name="full_name" class="form-input" placeholder="John Doe">
                </div>
            </div>
            <div class="form-group">
                <label for="email">Email <span class="required">*</span></label>
                <input type="email" id="email" name="email" class="form-input" placeholder="john@example.com" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Пароль <span class="required">*</span></label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Минимум 6 символов" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Подтвердите пароль <span class="required">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="••••••••" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Создать аккаунт</button>
        </form>

        <div class="auth-footer">
            <p>Уже есть аккаунт? <a href="/codewize04.12/auth/login.php">Войти</a></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
