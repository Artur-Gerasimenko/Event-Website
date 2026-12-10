<?php
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    die('Доступ запрещен.');
}

$dataDir = __DIR__ . '/data';
$eventsFile = $dataDir . '/events.json';

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$event_date = trim($_POST['event_date'] ?? '');
$event_time = trim($_POST['event_time'] ?? '');
$location = trim($_POST['location'] ?? '');
$category_id = trim($_POST['category_id'] ?? ''); // <--- ДОБАВИТЬ ЭТУ СТРОКУ


if ($title === '' || $description === '' || $event_date === '' || $event_time === '' || $location === '') {
    die('Заполните все обязательные поля.');
}

// Сборка задач из массивов полей
$tasks = [];
$task_names = $_POST['task_name'] ?? [];
$task_counts = $_POST['task_count'] ?? [];

for ($i = 0; $i < count($task_names); $i++) {
    if (trim($task_names[$i]) !== '' && !empty($task_counts[$i])) {
        $tasks[] = [
            'name' => trim($task_names[$i]),
            'count' => (int)$task_counts[$i]
        ];
    }
}

if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$events = [];
if (file_exists($eventsFile)) {
    $json = file_get_contents($eventsFile);
    $events = json_decode($json, true) ?: [];
}

// Добавляем новое событие
$events[] = [
    'id' => time(),
    'category_id' => $category_id, // <--- ДОБАВИТЬ
    'title' => $title,
    'description' => $description,
    'event_date' => $event_date,
    'event_time' => $event_time,
    'location' => $location,
    'tasks' => $tasks,
    'created_at' => date('d.m.Y H:i') // Оставляем дату публикации отдельно
];

file_put_contents($eventsFile, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

header('Location: admin.php');
exit;