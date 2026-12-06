<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="users_export_' . date('Y-m-d') . '.csv"');
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Username', 'Email', 'Full Name', 'Subscription', 'Is Admin', 'Is Active', 'Registered', 'Last Login', 'Submissions', 'Solved']);

$stmt = $pdo->query("SELECT u.*,
    (SELECT COUNT(*) FROM submissions WHERE user_id = u.id) as submissions,
    (SELECT COUNT(DISTINCT challenge_id) FROM submissions WHERE user_id = u.id AND status = 'correct') as solved
    FROM users u ORDER BY u.id");

while ($row = $stmt->fetch()) {
    fputcsv($output, [
        $row['id'],
        $row['username'],
        $row['email'],
        $row['full_name'],
        $row['subscription_tier'],
        $row['is_admin'],
        $row['is_active'],
        $row['created_at'],
        $row['last_login'],
        $row['submissions'],
        $row['solved'],
    ]);
}
fclose($output);
exit;
