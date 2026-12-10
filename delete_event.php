<?php
session_start();

// Проверка на админа
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    die('Доступ запрещен.');
}

$id = $_POST['id'] ?? '';

if ($id !== '') {
    $eventsFile = __DIR__ . '/data/events.json';
    
    if (file_exists($eventsFile)) {
        $events = json_decode(file_get_contents($eventsFile), true) ?: [];
        
        // Оставляем только те события, чей ID не совпадает с тем, что мы удаляем
        $events = array_filter($events, function($event) use ($id) {
            return $event['id'] != $id;
        });
        
        // Переиндексируем массив, чтобы в JSON не было "дыр" в ключах
        $events = array_values($events);
        
        // Записываем обновленный массив обратно в файл
        file_put_contents($eventsFile, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

// Возвращаемся в админку
header('Location: admin.php');
exit;