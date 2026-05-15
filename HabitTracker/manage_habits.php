<?php
require_once __DIR__ . '/includes/auth_check.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$user_id = $_SESSION['user_id'];

if ($action === 'add') {
    $name          = trim($data['name'] ?? '');
    $desc          = trim($data['description'] ?? '');
    $freq          = $data['frequency'] ?? 'daily';
    $category      = trim($data['category'] ?? 'General');
    $reminder_time = trim($data['reminder_time'] ?? '');

    $allowed = ['General','Health','Fitness','Learning','Productivity','Mindfulness','Social','Finance','Other'];
    if (!in_array($category, $allowed)) $category = 'General';

    // Validate HH:MM format
    if (!preg_match('/^\d{2}:\d{2}$/', $reminder_time)) $reminder_time = null;

    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Name is required']);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO habits (user_id, name, description, frequency, category, reminder_time) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $name, $desc, $freq, $category, $reminder_time]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);

} elseif ($action === 'edit') {
    $id            = $data['id'] ?? 0;
    $name          = trim($data['name'] ?? '');
    $desc          = trim($data['description'] ?? '');
    $freq          = $data['frequency'] ?? 'daily';
    $category      = trim($data['category'] ?? 'General');
    $reminder_time = trim($data['reminder_time'] ?? '');

    $allowed = ['General','Health','Fitness','Learning','Productivity','Mindfulness','Social','Finance','Other'];
    if (!in_array($category, $allowed)) $category = 'General';

    if (!preg_match('/^\d{2}:\d{2}$/', $reminder_time)) $reminder_time = null;

    $stmt = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }

    $stmt = $pdo->prepare("UPDATE habits SET name = ?, description = ?, frequency = ?, category = ?, reminder_time = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$name, $desc, $freq, $category, $reminder_time, $id, $user_id]);
    echo json_encode(['success' => true]);
    
} elseif ($action === 'delete') {
    $id = $data['id'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }
    
    $stmt = $pdo->prepare("DELETE FROM habits WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    echo json_encode(['success' => true]);

} elseif ($action === 'archive') {
    $id = $data['id'] ?? 0;
    $stmt = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }
    $pdo->prepare("UPDATE habits SET is_archived = 1 WHERE id = ? AND user_id = ?")->execute([$id, $user_id]);
    echo json_encode(['success' => true]);

} elseif ($action === 'unarchive') {
    $id = $data['id'] ?? 0;
    $stmt = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }
    $pdo->prepare("UPDATE habits SET is_archived = 0 WHERE id = ? AND user_id = ?")->execute([$id, $user_id]);
    echo json_encode(['success' => true]);
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>