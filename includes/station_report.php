<section class="radio-console station-report" data-report aria-label="Бортовой отчёт">
<header><strong>Бортовой отчёт</strong><span>После трёх уроков</span></header>
<div class="lab-body"><label>Батареи <select data-cells><?php foreach ([1,2,3,4,5] as $n): ?><option <?= $n === 3 ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label>
<label>Заряд одной <select data-charge><?php foreach ([0,2,4,6,8] as $n): ?><option <?= $n === 4 ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label>
<p>Общий заряд <output data-total aria-live="polite">12</output></p>
<details><summary>Посмотреть программу</summary><pre class="lesson-example"><code data-report-code>batteries = 3
charge = 4
power = batteries * charge
print("Общий заряд")
print(power)</code></pre></details></div></section>
