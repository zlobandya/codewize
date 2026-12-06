<?php

function subscriptionPlans(): array
{
    $monthlyPrice = getSubscriptionPrice('basic');
    $plans = [
        1 => ['label' => '1 месяц', 'discount' => 0],
        3 => ['label' => '3 месяца', 'discount' => 10],
        6 => ['label' => '6 месяцев', 'discount' => 20],
        12 => ['label' => '12 месяцев', 'discount' => 30],
    ];
    foreach ($plans as $months => &$plan) {
        $plan['regular_price'] = $monthlyPrice * $months;
        $plan['price'] = (int)round($plan['regular_price'] * (100 - $plan['discount']) / 100);
    }
    return $plans;
}

function subscriptionEndDate(DateTimeImmutable $start, int $months): DateTimeImmutable
{
    $targetMonth = $start->modify('first day of this month')->modify("+$months months");
    return $targetMonth->setDate(
        (int)$targetMonth->format('Y'),
        (int)$targetMonth->format('n'),
        min((int)$start->format('j'), (int)$targetMonth->format('t'))
    );
}
