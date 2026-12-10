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
    $error = '';

    foreach ($events as &$event) {
        if ($event['id'] == $eventId) {
            
            // ПРОВЕРКА: не записан ли пользователь уже на другую задачу этого события?
            $alreadyJoined = false;
            foreach ($event['tasks'] as $t) {
                if (in_array($user_email, $t['joined'] ?? [])) {
                    $alreadyJoined = true;
                    break;
                }
            }

            if ($alreadyJoined) {
                $error = 'Вы уже записаны на одну из задач этого мероприятия. Сначала отпишитесь от нее.';
            } else {
                // Если не записан — проверяем выбранную задачу
                if (isset($event['tasks'][$taskIndex])) {
                    $task = &$event['tasks'][$taskIndex];
                    
                    if (!isset($task['joined'])) {
                        $task['joined'] = [];
                    }

                    if (count($task['joined']) >= $task['count']) {
                        $error = 'К сожалению, свободных мест больше нет.';
                    } else {
                        $task['joined'][] = $user_email;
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
        $_SESSION['join_message'] = ['type' => 'success', 'text' => 'Вы успешно записались на задачу!'];
    } else {
        $_SESSION['join_message'] = ['type' => 'error', 'text' => $error ?: 'Произошла ошибка при записи.'];
    }
}

header('Location: index.php');
exit;