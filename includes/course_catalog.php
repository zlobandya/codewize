<div class="syllabus-grid">
<?php foreach ($courses as $id => $item):
    $units = $item['lessons'];
    $syllabusDone = 0;
    $resume = null;
    $started = false;
    foreach ($units as $unit) {
        $state = $_SESSION['flight_lessons'][$unit['slug']] ?? 0;
        $started = $started || $state > 0;
        if ($state === 2) {
            $syllabusDone++;
        } elseif ($resume === null) {
            $resume = $unit['slug'];
        }
    }
    $resume = $resume ?? $units[0]['slug'];
    $prefix = '/codewize04.12/courses.php?course=' . $id . '&amp;lesson=';
    $review = $syllabusDone === count($units);
?>
<article class="syllabus-card">
<div class="syllabus-head">
<span class="syllabus-level"><?= $id === 'station' ? 'Основы Python' : 'Циклы и условия' ?></span>
<h2><?= escape($item['title']) ?></h2>
<p><?= $id === 'station' ? 'Выведите первое сообщение, сохраните число и напишите функцию для управления шлюзом.' : 'Запишите команды ровера в строку и научите программу выполнять их шаг за шагом.' ?></p>
</div>
<ol class="syllabus-list">
<?php foreach ($units as $n => $unit): ?>
<li><a href="<?= $prefix . escape($unit['slug']) ?>"><span class="unit-mark"><?= ($_SESSION['flight_lessons'][$unit['slug']] ?? 0) === 2 ? '✓' : sprintf('%02d', $n + 1) ?></span><?= escape($unit['title']) ?><span class="unit-open" aria-hidden="true">→</span></a></li>
<?php endforeach; ?></ol>
<div class="syllabus-actions">
<?php if ($started): ?><small>Пройдено <?= $syllabusDone ?> из <?= count($units) ?></small><?php endif; ?>
<a class="btn <?= $id === 'station' ? 'btn-primary' : 'btn-outline' ?>" href="<?= $prefix . escape($resume) ?><?= ($_SESSION['flight_lessons'][$resume] ?? 0) === 1 ? '&amp;practice=1' : '' ?>"><?= $review ? 'Повторить курс' : ($started ? 'Продолжить курс' : 'Начать курс') ?> →</a>
<small><?= $id === 'station' ? 'Первые 3 задачи бесплатно' : 'Уроки открыты · задачи по подписке' ?></small>
</div></article>
<?php endforeach; ?></div>
