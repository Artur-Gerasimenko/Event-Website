<?php
// save_event.php
session_start();
require_once 'db.php';

if (!isset($_SESSION['is_admin'])) die('Доступ запрещен.');

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$event_date = trim($_POST['event_date'] ?? '');
$event_time = trim($_POST['event_time'] ?? '');
$location = trim($_POST['location'] ?? '');
$category_id = trim($_POST['category_id'] ?? '');
$points = (int)($_POST['points'] ?? 0);

if ($title && $event_date) {
    $stmt = $pdo->prepare("INSERT INTO events (category_id, title, description, event_date, event_time, location, points) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$category_id, $title, $description, $event_date, $event_time, $location, $points]);
    
    $event_id = $pdo->lastInsertId();
    
    // Сохраняем задачи
    $task_names = $_POST['task_name'] ?? [];
    $task_counts = $_POST['task_count'] ?? [];
    $stmtTask = $pdo->prepare("INSERT INTO event_tasks (event_id, name, max_count) VALUES (?, ?, ?)");
    
    for ($i = 0; $i < count($task_names); $i++) {
        if (trim($task_names[$i]) !== '' && !empty($task_counts[$i])) {
            $stmtTask->execute([$event_id, trim($task_names[$i]), (int)$task_counts[$i]]);
        }
    }
}
header('Location: admin.php');
exit;