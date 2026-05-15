<?php
require_once __DIR__ . '/includes/auth_check.php';
header('Content-Type: application/json');

$user_id    = $_SESSION['user_id'];
$today      = date('Y-m-d');
$archived   = isset($_GET['archived']) && $_GET['archived'] == '1' ? 1 : 0;

$stmt = $pdo->prepare(
    "SELECT id, name, description, frequency, category, reminder_time, is_archived, created_at
     FROM habits WHERE user_id = ? AND is_archived = ? ORDER BY created_at DESC"
);
$stmt->execute([$user_id, $archived]);
$habits = $stmt->fetchAll();

$result = [];

foreach ($habits as $habit) {
    $completed_today = false;
    $streak = 0;

    if (!$archived) {
        $stmt2 = $pdo->prepare("SELECT id FROM habit_logs WHERE habit_id = ? AND user_id = ? AND completed_date = ?");
        $stmt2->execute([$habit['id'], $user_id, $today]);
        $completed_today = $stmt2->fetch() ? true : false;
        $streak = calculateStreak($pdo, $habit['id'], $user_id, $today);
    }

    $result[] = [
        'id'             => $habit['id'],
        'name'           => $habit['name'],
        'description'    => $habit['description'],
        'frequency'      => $habit['frequency'],
        'category'       => $habit['category'] ?: 'General',
        'reminder_time'  => $habit['reminder_time'] ?: null,
        'is_archived'    => (bool)$habit['is_archived'],
        'completed_today'=> $completed_today,
        'streak'         => $streak,
        'created_at'     => $habit['created_at']
    ];
}

echo json_encode(['habits' => $result]);

function calculateStreak($pdo, $habit_id, $user_id, $today) {
    $streak     = 0;
    $check_date = new DateTime($today);
    while (true) {
        $date_str = $check_date->format('Y-m-d');
        $stmt = $pdo->prepare("SELECT id FROM habit_logs WHERE habit_id = ? AND user_id = ? AND completed_date = ?");
        $stmt->execute([$habit_id, $user_id, $date_str]);
        if ($stmt->fetch()) { $streak++; $check_date->modify('-1 day'); }
        else break;
    }
    return $streak;
}
