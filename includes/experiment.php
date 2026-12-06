<?php
$experiments = [
    'radio' => ['Сообщение', ['Приём','Старт','Посадка'], 'Без кавычек Python примет слово за имя переменной. Если такое имя ещё не задано, возникнет NameError.'],
    'cargo' => ['Что передать в print?', ['cargo','"cargo"'], 'Кавычки превращают имя в текст. Сравните вывод двух вариантов.'],
    'power' => ['Действие с 3 и 4', ['*','+'], 'Плюс объединяет два числа сложением. Для трёх одинаковых батарей нужен знак умножения.'],
    'airlock' => ['Разница давлений', ['2','3','4'], 'При разнице ровно 3 условие <= 3 ещё выполняется.'],
];
if (isset($experiments[$slug])):
[$label,$choices,$explanation] = $experiments[$slug];
?>
<section class="lab-body lesson-lab" data-experiment="<?= escape($slug) ?>"><h3>Проверьте на примере</h3>
<label><?= escape($label) ?> <select><?php foreach ($choices as $choice): ?><option><?= escape($choice) ?></option><?php endforeach; ?></select></label>
<pre class="lesson-example"><code data-source></code></pre><p>Вывод программы <output aria-live="polite"></output></p>
<details><summary>Типичная ошибка</summary><p><?= escape($explanation) ?></p></details></section>
<?php endif; ?>
