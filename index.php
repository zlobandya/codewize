<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/subscription_plans.php';
$plans = subscriptionPlans();

?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="station-hero">
    <div class="container station-deck">
        <div class="station-intro">
            <h1>Python с нуля<br>на борту станции</h1>
            <p>Передай первое сообщение, открой шлюз и проложи маршрут марсохода. Перед каждой миссией — короткий урок с примером.</p>
            <div class="station-actions"><a class="btn btn-primary" href="courses.php?course=station">Начать первый урок →</a><a href="challenges.php">Все задачи</a></div>
        </div>
        <?php require __DIR__ . '/includes/station_report.php'; ?>
    </div>
</section>
<section class="features-section" id="features"><div class="container"><div class="section-header"><h2>Курсы Python</h2></div>
<?php
$courses = json_decode(file_get_contents(__DIR__ . '/includes/courses.json'), true);
require __DIR__ . '/includes/course_catalog.php';
?></div></section>
<section class="pricing-section" id="pricing"><div class="container">
    <div class="subscription-hero home-subscription">
        <p class="plan-kicker">CodeWize Python</p>
        <h2>Откройте все миссии станции</h2>
        <p>Пройдите путь от первого сигнала до управления марсоходом. Все уроки и первые три задачи открыты бесплатно.</p>
        <p class="home-plan-price"><strong><?= $plans[1]['price'] ?> ₽</strong> за месяц <span>· до <?= max(array_column($plans, 'discount')) ?>% скидки на длительных тарифах</span></p>
        <a class="btn btn-primary" href="subscription.php">Выбрать срок подписки →</a>
    </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
