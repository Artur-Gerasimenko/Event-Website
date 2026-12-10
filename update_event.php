<?php
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    die('Доступ запрещен.');
}

$id = $_POST['id'] ?? '';
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$event_date = trim($_POST['event_date'] ?? '');
$event_time = trim($_POST['event_time'] ?? '');
$location = trim($_POST['location'] ?? '');
$category_id = trim($_POST['category_id'] ?? ''); // Получаем ID новой вкладки

if ($id !== '' && $title !== '' && $event_date !== '') {
    $eventsFile = __DIR__ . '/data/events.json';
    
    if (file_exists($eventsFile)) {
        $events = json_decode(file_get_contents($eventsFile), true) ?: [];
        
        // Находим старое событие, чтобы сохранить записавшихся
        $oldTasks = [];
        foreach ($events as $e) {
            if ($e['id'] == $id) {
                $oldTasks = $e['tasks'] ?? [];
                break;
            }
        }

        // Сборка новых задач
        $tasks = [];
        $task_names = $_POST['task_name'] ?? [];
        $task_counts = $_POST['task_count'] ?? [];

        for ($i = 0; $i < count($task_names); $i++) {
            if (trim($task_names[$i]) !== '' && !empty($task_counts[$i])) {
                $newTaskName = trim($task_names[$i]);
                $joinedUsers = []; 

                // Переносим записавшихся, если название задачи не менялось
                foreach ($oldTasks as $oldTask) {
                    if ($oldTask['name'] === $newTaskName) {
                        $joinedUsers = $oldTask['joined'] ?? [];
                        break;
                    }
                }

                $tasks[] = [
                    'name' => $newTaskName,
                    'count' => (int)$task_counts[$i],
                    'joined' => $joinedUsers 
                ];
            }
        }
        
        // Обновляем событие
        foreach ($events as &$event) {
            if ($event['id'] == $id) {
                $event['title'] = $title;
                $event['description'] = $description;
                $event['event_date'] = $event_date;
                $event['event_time'] = $event_time;
                $event['location'] = $location;
                $event['tasks'] = $tasks;
                $event['category_id'] = $category_id; // <--- ГЛАВНАЯ СТРОКА: обновляем вкладку
                break;
            }
        }
        unset($event);
        
        file_put_contents($eventsFile, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

header('Location: admin.php');
exit;