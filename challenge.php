<?php
$pageTitle = 'Задача';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/CodeRunner.php';
require_once __DIR__ . '/includes/progress.php';

$challengeId = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT c.*, l.name as language_name, l.color as language_color, l.slug as language_slug
    FROM challenges c
    JOIN languages l ON c.language_id = l.id
    WHERE l.slug = 'python' AND c.id = ? AND c.is_active = 1");
$stmt->execute([$challengeId]);
$challenge = $stmt->fetch();

if (!$challenge) {
    header('HTTP/1.0 404 Not Found');
    echo '<div class="container"><h1>Задача не найдена</h1><a href="/codewize04.12/challenges.php">← Вернуться к задачам</a></div>';
    exit;
}

$pageTitle = $challenge['title'];
$courseKey = null;
$mission = null;
foreach (json_decode(file_get_contents(__DIR__ . '/includes/courses.json'), true) as $key => $course) {
    foreach ($course['lessons'] as $lesson) {
        if ($lesson['slug'] === $challenge['slug']) {
            $mission = $lesson;
            $courseKey = $key;
            break 2;
        }
    }
}
if ($mission && ($_SESSION['flight_lessons'][$mission['slug']] ?? 0) < 2) {
    header('Location: courses.php?course=' . $courseKey . '&lesson=' . $mission['slug']);
    exit;
}
$requiresSubscription = (!$mission || empty($mission['free'])) && !(isLoggedIn() && getActiveSubscription($pdo, $_SESSION['user_id']));
$submissionResult = null;
$programResult = null;
$submittedCode = $challenge['starter_code'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn() && !$requiresSubscription) {
    $submittedCode = is_string($_POST['code'] ?? null) ? $_POST['code'] : '';
    $runOnly = ($_POST['action'] ?? '') === 'run';
    $languageId = $challenge['language_id'];
    $canSubmit = true;

    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $canSubmit = false;
        $submissionResult = [
            'status' => 'error',
            'errors' => ['Сессия формы устарела. Обновите страницу и попробуйте ещё раз.'],
            'submission_id' => null,
            'execution_time' => null,
        ];
    }

    if ($canSubmit && !canUserAccessLanguage($pdo, $_SESSION['user_id'], $languageId)) {
        $canSubmit = false;
        $submissionResult = [
            'status' => 'error',
            'errors' => ['Этот язык не выбран в вашей подписке. Сначала добавьте его в разделе «Языки».'],
            'submission_id' => null,
            'execution_time' => null,
        ];
    }

    if ($canSubmit && $runOnly) {
        $programResult = (new CodeRunner())->runPythonProgram($submittedCode);
    } elseif ($canSubmit) {
        $stmt = $pdo->prepare("INSERT INTO submissions (user_id, challenge_id, language_id, code, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$_SESSION['user_id'], $challengeId, $languageId, $submittedCode]);
        $submissionId = $pdo->lastInsertId();

        $testCases = json_decode($challenge['test_cases'], true);
        if (!is_array($testCases)) {
            $submissionResult = [
                'status' => 'error',
                'errors' => ['Тесты задачи повреждены. Сообщите об этом администратору.'],
                'execution_time' => null,
            ];
        } else {
            $runner = new CodeRunner();
            $submissionResult = $runner->run($challenge['language_slug'], $submittedCode, $testCases);
        }

        $status = $submissionResult['status'];
        $executionTimeSeconds = isset($submissionResult['execution_time'])
            ? $submissionResult['execution_time'] / 1000
            : null;
        $pdo->prepare("UPDATE submissions SET status = ?, execution_time = ? WHERE id = ?")
            ->execute([$status, $executionTimeSeconds, $submissionId]);

        if ($status === 'correct') {
            $pdo->prepare("UPDATE challenges SET solved_count = (
                SELECT COUNT(DISTINCT s.user_id) FROM submissions s
                WHERE s.challenge_id = ? AND s.status = 'correct'
            ) WHERE id = ?")->execute([$challengeId, $challengeId]);
        }

        $submissionResult['submission_id'] = $submissionId;
        logActivity($pdo, $_SESSION['user_id'], 'submission', "Решение задачи #$challengeId: $status");
    }
}

$userSolved = false;
$showReference = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT
        COUNT(CASE WHEN status = 'correct' THEN 1 END) AS correct_count,
        COUNT(CASE WHEN status IN ('wrong', 'error') THEN 1 END) AS failed_count
        FROM submissions WHERE user_id = ? AND challenge_id = ?");
    $stmt->execute([$_SESSION['user_id'], $challengeId]);
    $attempts = $stmt->fetch();
    $userSolved = (int)$attempts['correct_count'] > 0;
    $showReference = (int)$attempts['failed_count'] >= 3;
}
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="challenge-page">
    <div class="container">
        <div class="challenge-breadcrumb">
            <a href="/codewize04.12/challenges.php">← Все задачи</a>
            <span class="sep">/</span>
            <span><?= escape($challenge['title']) ?></span>
        </div>

        <div class="challenge-layout<?= $showReference ? ' with-reference' : '' ?>">
            <div class="challenge-description-panel">
                <?php if ($mission): ?>
                <a href="courses.php?course=<?= escape($courseKey) ?>&amp;lesson=<?= escape($mission['slug']) ?>">← К уроку</a>
                <details class="lesson-example"><summary>Подсказка к миссии</summary><?= escape($mission['hint']) ?></details>
                <?php endif; ?>
                <div class="challenge-meta">
                    <?= getDifficultyBadge($challenge['difficulty']) ?>
                    <span class="challenge-lang-label" style="color: <?= escape($challenge['language_color']) ?>">
                        <?= escape($challenge['language_name']) ?>
                    </span>
                    <span class="challenge-points-label">+<?= (int)$challenge['points'] ?> XP</span>
                    <?php if ($userSolved): ?>
                        <span class="solved-label">✓ Решено</span>
                    <?php endif; ?>
                </div>

                <h1 class="challenge-title"><?= escape($challenge['title']) ?></h1>
                <div class="challenge-description">
                    <?= nl2br(escape($challenge['description'])) ?>
                </div>

                <?php if (isLoggedIn() && $userSolved && !empty($mission['free']) && completedIntro($pdo, $_SESSION['user_id'])) require __DIR__ . '/includes/station_report.php'; ?>
                <?php if ($submissionResult): ?>
                    <div class="submission-result <?= $submissionResult['status'] === 'correct' ? 'result-correct' : 'result-wrong' ?>">
                        <div class="result-header">
                            <?php if ($submissionResult['status'] === 'correct'): ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                <span>Все тесты пройдены! · <?= getUserExperience($pdo, $_SESSION['user_id']) ?> XP всего</span>
                            <?php elseif ($submissionResult['status'] === 'wrong'): ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                <span>Некоторые тесты не пройдены</span>
                            <?php else: ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                <span>Не удалось выполнить решение</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($submissionResult['errors'])): ?>
                            <ul class="result-errors">
                                <?php foreach ($submissionResult['errors'] as $error): ?>
                                    <li><?= escape($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if (!empty($submissionResult['execution_time'])): ?>
                            <div class="result-time">Время проверки: <?= escape(number_format($submissionResult['execution_time'], 2, '.', '')) ?> мс</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="challenge-editor-panel">
                <div class="editor-toolbar">
                    <span class="editor-lang"><?= escape($challenge['language_name']) ?></span>
                    <?php if ($requiresSubscription): ?><p>Проверка этой задачи доступна по подписке.</p><a class="btn btn-primary" href="subscription.php">К подписке</a><?php elseif (isLoggedIn()): ?>
                        <form method="POST" id="codeForm" class="editor-form">
                            <?= csrfInput() ?>
                            <input type="hidden" name="code" id="codeInput">
                            <button type="submit" name="action" value="run" class="btn btn-outline btn-sm">Запустить</button>
                            <button type="submit" name="action" value="check" class="btn btn-primary btn-sm">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                                Проверить решение
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="/codewize04.12/auth/login.php" class="btn btn-primary btn-sm">Войдите, чтобы отправить</a>
                    <?php endif; ?>
                </div>
                <div class="editor-wrapper">
                    <textarea id="codeEditor" class="code-textarea" spellcheck="false"><?= escape($submittedCode) ?></textarea>
                    <div class="line-numbers" id="lineNumbers"></div>
                </div>
                <?php if ($programResult): ?>
                    <?php require __DIR__ . '/includes/program_output.php'; ?>
                <?php endif; ?>
            </div>
            <?php if ($showReference): ?>
                <aside class="editor-reference lab-body" aria-labelledby="reference-title">
                    <h2 id="reference-title">Справочник Python</h2>
                    <p>Подсказки после трёх неудачных проверок.</p>
                    <?php foreach (json_decode(file_get_contents(__DIR__ . '/includes/courses.json'), true) as $referenceCourse):
                        foreach ($referenceCourse['lessons'] as $entry): ?>
                            <details <?= $entry['slug'] === $challenge['slug'] ? 'open' : '' ?>>
                                <summary><?= escape($entry['topic']) ?></summary>
                                <p><?= escape($entry['text']) ?></p>
                                <pre class="lesson-example"><code><?= escape($entry['example']) ?></code></pre>
                            </details>
                        <?php endforeach; endforeach; ?>
                </aside>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const editor = document.getElementById('codeEditor');
const lineNumbers = document.getElementById('lineNumbers');
const codeInput = document.getElementById('codeInput');
const codeForm = document.getElementById('codeForm');

function updateLineNumbers() {
    const lines = editor.value.split('\n');
    lineNumbers.innerHTML = lines.map((_, i) => `<span>${i + 1}</span>`).join('');
}

function updateEditorHeight() {
    editor.style.height = 'auto';
    editor.style.height = (editor.scrollHeight) + 'px';
}

editor.addEventListener('input', () => {
    updateLineNumbers();
    updateEditorHeight();
});

if (codeForm) {
    codeForm.addEventListener('submit', () => {
        codeInput.value = editor.value;
        codeForm.setAttribute('aria-busy', 'true');
    });
}

editor.addEventListener('keydown', (e) => {
    if (e.key === 'Tab') {
        e.preventDefault();
        const start = editor.selectionStart;
        const end = editor.selectionEnd;
        editor.value = editor.value.substring(0, start) + '    ' + editor.value.substring(end);
        editor.selectionStart = editor.selectionEnd = start + 4;
        updateLineNumbers();
        updateEditorHeight();
    }
});

updateLineNumbers();
updateEditorHeight();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
