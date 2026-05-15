<?php
require_once __DIR__ . '/includes/auth_check.php';
header('Content-Type: application/json');

$habit_id = $_GET['habit_id'] ?? 0;
$user_id  = $_SESSION['user_id'];
$start    = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end      = $_GET['end']   ?? date('Y-m-d');

$stmt = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
$stmt->execute([$habit_id, $user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$stmt = $pdo->prepare(
    "SELECT completed_date, note
     FROM habit_logs
     WHERE habit_id = ? AND user_id = ? AND completed_date BETWEEN ? AND ?
     ORDER BY completed_date ASC"
);
$stmt->execute([$habit_id, $user_id, $start, $end]);
$rows = $stmt->fetchAll();

$dates      = array_column($rows, 'completed_date');
$notes_map  = [];
foreach ($rows as $r) {
    if (!empty($r['note'])) {
        $notes_map[$r['completed_date']] = $r['note'];
    }
}

$total          = count($dates);
$longest_streak = 0;
$current_count  = 1;

if ($total > 0) {
    for ($i = 1; $i < $total; $i++) {
        $diff = (new DateTime($dates[$i-1]))->diff(new DateTime($dates[$i]))->days;
        if ($diff == 1) {
            $current_count++;
        } else {
            if ($current_count > $longest_streak) $longest_streak = $current_count;
            $current_count = 1;
        }
    }
    if ($current_count > $longest_streak) $longest_streak = $current_count;
}

$days_in_range = max(1, (new DateTime($start))->diff(new DateTime($end))->days + 1);
$consistency   = round(($total / $days_in_range) * 100, 1);

echo json_encode([
    'total_completions' => $total,
    'longest_streak'    => $longest_streak,
    'consistency'       => $consistency,
    'dates'             => $dates,
    'notes'             => $notes_map,   // { "2026-05-01": "Ran 5km", ... }
]);
