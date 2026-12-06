<?php

const XP_PER_LEVEL = 25;

function getUserExperience(PDO $pdo, int $userId): int
{
    $query = $pdo->prepare("SELECT COALESCE(SUM(c.points), 0)
        FROM challenges c
        JOIN (SELECT DISTINCT challenge_id FROM submissions
              WHERE user_id = ? AND status = 'correct') solved ON solved.challenge_id = c.id");
    $query->execute([$userId]);
    return (int)$query->fetchColumn();
}

function experienceLevel(int $xp): int
{
    return intdiv($xp, XP_PER_LEVEL) + 1;
}
