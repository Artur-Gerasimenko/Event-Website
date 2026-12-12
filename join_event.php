<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit;
}

$eventId = $_POST['event_id'] ?? '';
$taskId = $_POST['task_id'] ?? ''; // Внимание: теперь мы передаем task_id, а не index!

// Получаем ID пользователя
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$_SESSION['user_email']]);
$user = $stmt->fetch();
if (!$user) die('Пользователь не найден.');

$userId = $user['id'];

try {
    // Проверка: не записан ли он на другую задачу этого события?
    $stmt = $pdo->prepare("
        SELECT ut.id FROM user_tasks ut 
        JOIN event_tasks et ON ut.task_id = et.id 
        WHERE ut.user_id = ? AND et.event_id = ?
    ");
    $stmt->execute([$userId, $eventId]);
    if ($stmt->fetch()) {
        $_SESSION['join_message'] = ['type' => 'error', 'text' => 'Вы уже записаны на другую задачу этого мероприятия.'];
        header('Location: index.php');
        exit;
    }

    // Проверка: есть ли свободные места?
    $stmt = $pdo->prepare("
        SELECT max_count, (SELECT COUNT(*) FROM user_tasks WHERE task_id = event_tasks.id) as joined 
        FROM event_tasks WHERE id = ?
    ");
    $stmt->execute([$taskId]);
    $task = $stmt->fetch();
    
    if ($task['joined'] >= $task['max_count']) {
        $_SESSION['join_message'] = ['type' => 'error', 'text' => 'Свободных мест нет.'];
    } else {
        $stmt = $pdo->prepare("INSERT INTO user_tasks (user_id, task_id) VALUES (?, ?)");
        $stmt->execute([$userId, $taskId]);
        $_SESSION['join_message'] = ['type' => 'success', 'text' => 'Вы успешно записались!'];
    }
} catch (PDOException $e) {
    $_SESSION['join_message'] = ['type' => 'error', 'text' => 'Ошибка записи.'];
}

header('Location: index.php');
exit;