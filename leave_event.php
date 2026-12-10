<?php
session_start();

if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit;
}

$user_email = $_SESSION['user_email'];
$eventId    = $_POST['event_id'] ?? '';
$taskIndex  = $_POST['task_index'] ?? '';

if ($eventId === '' || $taskIndex === '') {
    header('Location: index.php');
    exit;
}

$eventsFile = __DIR__ . '/data/events.json';

if (file_exists($eventsFile)) {
    $events = json_decode(file_get_contents($eventsFile), true) ?: [];
    $success = false;

    foreach ($events as &$event) {
        if ($event['id'] == $eventId) {
            if (isset($event['tasks'][$taskIndex])) {
                $task = &$event['tasks'][$taskIndex];
                
                if (isset($task['joined'])) {
                    // Ищем пользователя в массиве и удаляем его
                    $key = array_search($user_email, $task['joined']);
                    if ($key !== false) {
                        unset($task['joined'][$key]);
                        // Переиндексируем массив, чтобы не было дыр
                        $task['joined'] = array_values($task['joined']);
                        $success = true;
                    }
                }
            }
            break;
        }
    }
    unset($event, $task);

    if ($success) {
        file_put_contents($eventsFile, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $_SESSION['join_message'] = ['type' => 'success', 'text' => 'Вы успешно отписались от задачи.'];
    } else {
        $_SESSION['join_message'] = ['type' => 'error', 'text' => 'Не удалось отписаться.'];
    }
}

header('Location: index.php');
exit;