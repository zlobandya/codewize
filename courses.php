<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
$courses = json_decode(file_get_contents(__DIR__ . '/includes/courses.json'), true);
$key = (string)($_GET['course'] ?? '');
$course = $courses[$key] ?? null;
$pageTitle = $course['title'] ?? 'Курсы Python';
$hasSubscription = isLoggedIn() && getActiveSubscription($pdo, $_SESSION['user_id']);
enforceCsrfToken();
if ($course) {
    $lessons = array_column($course['lessons'], null, 'slug');
    $slugs = array_keys($lessons);
    $slug = $_GET['lesson'] ?? $slugs[0];
    if (!is_string($slug) || !isset($lessons[$slug])) {
        http_response_code(404);
        exit('Урок не найден.');
    }
    $lesson = $lessons[$slug];
    $number = array_search($slug, $slugs, true) + 1;
    $next = $slugs[$number] ?? null;
    $lessonUrl = '?course=' . $key . '&lesson=' . $slug;
    $progress = $_SESSION['flight_lessons'][$slug] ?? 0;
    $practice = isset($_GET['practice']) && $progress >= 1;
    $wrong = false;
    $programResult = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$practice && isset($_POST['run_example'])) {
            require_once __DIR__ . '/includes/CodeRunner.php';
            $programResult = (new CodeRunner())->runPythonProgram($lesson['example']);
        } elseif (isset($_POST['read'])) {
            $_SESSION['flight_lessons'][$slug] = max(1, $progress);
        } elseif ($practice && isset($_POST['choice'])) {
            $wrong = (string)$_POST['choice'] !== (string)$lesson['answer'];
            if (!$wrong) {
                $_SESSION['flight_lessons'][$slug] = 2;
            }
        }
        if (!$wrong && $programResult === null) {
            header('Location: ' . $lessonUrl . '&practice=1', true, 303);
            exit;
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<main class="challenges-page"><div class="container">
<?php if (!$course): ?>
<div class="catalog-heading"><h1>Курсы Python</h1><p>Начните с основ или выберите нужный урок из программы.</p></div>
<?php require __DIR__ . '/includes/course_catalog.php'; ?>
<?php else: ?>
<a href="courses.php">← Все курсы</a><h1 class="page-title"><?= escape($course['title']) ?></h1>
<details class="mobile-syllabus"><summary>Урок <?= $number ?> из <?= count($lessons) ?> · Содержание курса</summary>
<?php foreach ($lessons as $id => $entry): ?><a href="?course=<?= escape($key) ?>&amp;lesson=<?= escape($id) ?>"><?= escape($entry['title']) ?></a><?php endforeach; ?></details>
<div class="flight-layout">
<nav class="dash-card flight-map" aria-label="Маршрут курса"><h2>Маршрут</h2>
<?php foreach ($lessons as $id => $item): ?>
<a href="?course=<?= escape($key) ?>&amp;lesson=<?= escape($id) ?>" <?= $slug === $id ? 'aria-current="step"' : '' ?>>
<?= ($_SESSION['flight_lessons'][$id] ?? 0) === 2 ? '✓ ' : '' ?><?= escape($item['title']) ?></a>
<?php endforeach; ?></nav>
<article class="dash-card flight-lesson"><span class="challenge-lang">Урок <?= $number ?> из <?= count($lessons) ?> · <?= $practice ? 'Практика' : 'Теория' ?></span>
<h2><?= escape($lesson['title']) ?></h2>
<?php if (!$practice): ?>
<p><?= escape($lesson['text']) ?></p>
<pre class="lesson-example"><code><?= escape($lesson['example']) ?></code></pre>
<form method="post" class="lesson-run"><?= csrfInput() ?><button class="btn btn-outline" name="run_example">Запустить пример</button></form>
<?php if ($programResult) require __DIR__ . '/includes/program_output.php'; ?>
<form method="post"><?= csrfInput() ?><button class="btn btn-primary" name="read">Перейти к практике →</button></form>
<?php else: ?>
<a href="<?= escape($lessonUrl) ?>">← Перечитать теорию</a>
<?php if ($slug === 'tracks'): ?>
<div class="rover-game">
<p>Доведите ровер до маяка в клетке 4. Попробуйте также шаг за границу поля.</p>
<div class="rover-track" aria-hidden="true"><span>🚙</span><span></span><span></span><span></span><span>⚑</span></div>
<button type="button" class="btn btn-outline" data-move="L">← Влево</button>
<button type="button" class="btn btn-outline" data-move="R">Вправо →</button>
<button type="button" class="btn btn-ghost" data-move="">Сброс</button>
<p aria-live="polite" id="rover-log">Клетка 0</p></div>
<script>
{
    const cells = document.querySelectorAll('.rover-track span');
    let position = 0;
    let commands = '';
    for (const button of document.querySelectorAll('[data-move]')) {
        button.onclick = () => {
            const move = button.dataset.move;
            commands = move ? commands + move : '';
            position = move ? Math.max(0, Math.min(4, position + (move === 'R' ? 1 : -1))) : 0;
            cells.forEach((cell, i) => { cell.textContent = i === position ? '🚙' : i === 4 ? '⚑' : ''; });
            document.getElementById('rover-log').textContent = 'Клетка ' + position
                + (position === 4 ? ' · Маяк достигнут!' : '') + (commands ? ' · ' + commands : '');
        };
    }
}
</script>
<?php endif; ?>
<?php if ($progress < 2): ?>
<form method="post"><?= csrfInput() ?><fieldset><legend><?= escape($lesson['question']) ?></legend>
<?php foreach ($lesson['choices'] as $i => $choice): ?>
<button class="btn btn-outline flight-answer" type="submit" name="choice" value="<?= $i ?>"><?= escape($choice) ?></button>
<?php endforeach; ?></fieldset></form>
<?php if ($wrong): ?><p role="status"><?= escape($lesson['feedback']) ?> Попробуйте ещё раз.</p><?php endif; ?>
<?php else: ?>
<p class="challenge-lang">✓ Задание выполнено</p><p><?= escape($lesson['question']) ?> <strong><?= escape($lesson['choices'][$lesson['answer']]) ?></strong></p>
<?php if (!empty($lesson['mission'])):
$stmt = $pdo->prepare('SELECT id FROM challenges WHERE slug = ? AND is_active = 1');
$stmt->execute([$slug]);
if ($missionId = $stmt->fetchColumn()): ?>
<a class="btn btn-primary" href="challenge.php?id=<?= (int)$missionId ?>">Написать код миссии<?= empty($lesson['free']) && !$hasSubscription ? ' · по подписке' : '' ?></a>
<?php endif; endif; ?>
<?php if ($next): ?><a class="btn btn-outline" href="?course=<?= escape($key) ?>&amp;lesson=<?= escape($next) ?>">Дальше · <?= escape($lessons[$next]['title']) ?> →</a>
<?php elseif ($key === 'station'): ?><a class="btn btn-outline" href="?course=rover">К курсу про марсоход →</a>
<?php else: ?><a class="btn btn-outline" href="courses.php">К списку курсов</a><?php endif; ?>
<?php endif; endif; ?></article></div>
<?php endif; ?></div></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
