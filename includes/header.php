<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? escape($pageTitle) . ' — ' : '' ?>CodeWize</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/codewize04.12/css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>
    <nav class="navbar">
        <div class="container nav-container">
            <a href="/codewize04.12/index.php" class="nav-logo">
                <svg class="logo-icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="16 18 22 12 16 6"></polyline>
                    <polyline points="8 6 2 12 8 18"></polyline>
                </svg>
                <span class="logo-text">Code<span class="logo-accent">Wize</span></span>
            </a>
            <ul class="nav-menu" id="navMenu">
                <li><a href="/codewize04.12/index.php" class="nav-link">Главная</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="/codewize04.12/dashboard.php" class="nav-link">Дашборд</a></li>
                    <li><a href="/codewize04.12/challenges.php" class="nav-link">Задачи</a></li>
                    <li><a href="/codewize04.12/courses.php" class="nav-link">Курсы</a></li>
                    <li><a href="/codewize04.12/leaderboard.php" class="nav-link">Лидеры</a></li>
                    <li><a href="/codewize04.12/subscription.php" class="nav-link">Подписка</a></li>
                    <li class="nav-mobile-only"><a href="/codewize04.12/profile.php" class="nav-link">Профиль</a></li>
                    <?php if (isAdmin()): ?>
                        <li class="nav-mobile-only"><a href="/codewize04.12/admin/index.php" class="nav-link">Админ панель</a></li>
                    <?php endif; ?>
                    <li class="nav-divider"></li>
                    <li class="nav-mobile-only"><a href="/codewize04.12/auth/logout.php" class="nav-link nav-link-danger">Выйти</a></li>
                <?php else: ?>
                    <li><a href="/codewize04.12/courses.php" class="nav-link">Курсы</a></li>
                    <li><a href="/codewize04.12/leaderboard.php" class="nav-link">Лидеры</a></li>
                    <li><a href="/codewize04.12/subscription.php" class="nav-link">Подписка</a></li>
                    <li><a href="/codewize04.12/challenges.php" class="nav-link">Задачи</a></li>
                    <li class="nav-divider"></li>
                    <li class="nav-mobile-only"><a href="/codewize04.12/auth/login.php" class="nav-link">Войти</a></li>
                    <li class="nav-mobile-only"><a href="/codewize04.12/auth/register.php" class="nav-link nav-link-register">Регистрация</a></li>
                <?php endif; ?>
            </ul>
            <div class="nav-actions">
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a href="/codewize04.12/admin/index.php" class="btn btn-ghost btn-sm nav-desktop-only">Админ</a>
                    <?php endif; ?>
                    <div class="user-dropdown nav-desktop-only">
                        <button class="btn btn-ghost btn-sm user-dropdown-btn" id="userDropdownBtn">
                            <span class="avatar-xs"><?= getInitials($_SESSION['username']) ?></span>
                            <?= escape($_SESSION['username']) ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="dropdown-menu" id="dropdownMenu">
                            <a href="/codewize04.12/profile.php" class="dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                Профиль
                            </a>
                            <a href="/codewize04.12/dashboard.php" class="dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                                Дашборд
                            </a>
                            <a href="/codewize04.12/courses.php" class="dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 8h14M5 16h14"></path><path d="M12 3v18"></path></svg>
                                Курсы
                            </a>
                            <a href="/codewize04.12/subscription.php" class="dropdown-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 18V6"></path></svg>
                                Подписка
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="/codewize04.12/auth/logout.php" class="dropdown-item dropdown-item-danger">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                Выйти
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="/codewize04.12/auth/login.php" class="btn btn-ghost btn-sm nav-desktop-only">Войти</a>
                    <a href="/codewize04.12/auth/register.php" class="btn btn-primary btn-sm nav-desktop-only">Регистрация</a>
                <?php endif; ?>
                <div class="nav-toggle-wrap">
                    <?php if (isLoggedIn()): ?>
                        <span class="avatar-xs nav-mobile-avatar"><?= getInitials($_SESSION['username']) ?></span>
                    <?php endif; ?>
                    <button type="button" class="nav-toggle" id="navToggle" aria-label="Меню" aria-controls="navMenu" aria-expanded="false">
                        <span></span><span></span><span></span>
                    </button>
                </div>
            </div>
        </div>
    </nav>
    <div class="main-content">
