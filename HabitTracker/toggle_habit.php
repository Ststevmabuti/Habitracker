<?php
require_once __DIR__ . '/includes/auth_check.php';
header('Content-Type: application/json');

$data     = json_decode(file_get_contents('php://input'), true);
$habit_id = $data['habit_id'] ?? null;
$note     = trim($data['note'] ?? '');
$user_id  = $_SESSION['user_id'];
$today    = date('Y-m-d');

if (!$habit_id) {
    echo json_encode(['success' => false, 'message' => 'Missing habit ID']);
    exit();
}

$stmt = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
$stmt->execute([$habit_id, $user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$stmt = $pdo->prepare("SELECT id FROM habit_logs WHERE habit_id = ? AND user_id = ? AND completed_date = ?");
$stmt->execute([$habit_id, $user_id, $today]);
$existing = $stmt->fetch();

if ($existing) {
    // If already checked — unchecking, delete the log
    $stmt = $pdo->prepare("DELETE FROM habit_logs WHERE id = ?");
    $stmt->execute([$existing['id']]);
    echo json_encode(['success' => true, 'status' => 'removed']);
} else {
    // Checking in — save with optional note
    $stmt = $pdo->prepare("INSERT INTO habit_logs (habit_id, user_id, completed_date, note) VALUES (?, ?, ?, ?)");
    $stmt->execute([$habit_id, $user_id, $today, $note ?: null]);
    echo json_encode(['success' => true, 'status' => 'added']);
}
