<section class="program-output" role="status" aria-label="Вывод программы">
    <h3>Вывод программы</h3>
    <?php if (($programResult['output'] ?? '') !== ''): ?>
        <pre><code><?= escape($programResult['output']) ?></code></pre>
    <?php elseif (!$programResult['errors']): ?>
        <p>Программа ничего не вывела. Для вывода используйте <code>print()</code>.</p>
    <?php endif; ?>
    <?php foreach ($programResult['errors'] as $error): ?>
        <p class="program-error"><?= escape($error) ?></p>
    <?php endforeach; ?>
</section>
