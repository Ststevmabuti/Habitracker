<?php
require_once __DIR__ . '/includes/auth_check.php';
header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$today   = date('Y-m-d');

// Get all habits for this user
$stmt = $pdo->prepare("SELECT id, name FROM habits WHERE user_id = ?");
$stmt->execute([$user_id]);
$habits = $stmt->fetchAll();

$undone = [];
foreach ($habits as $habit) {
    $stmt = $pdo->prepare(
        "SELECT id FROM habit_logs WHERE habit_id = ? AND user_id = ? AND completed_date = ?"
    );
    $stmt->execute([$habit['id'], $user_id, $today]);
    if (!$stmt->fetch()) {
        $undone[] = $habit['name'];
    }
}

echo json_encode([
    'undone'       => $undone,
    'undone_count' => count($undone),
    'total'        => count($habits),
]);
