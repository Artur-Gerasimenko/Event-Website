<?php
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    die('Доступ запрещен.');
}

$id = $_GET['id'] ?? '';
if ($id !== '') {
    $menuFile = __DIR__ . '/data/menu.json';
    if (file_exists($menuFile)) {
        $menu = json_decode(file_get_contents($menuFile), true) ?: [];
        
        // Оставляем только те вкладки, чей ID не совпадает с удаляемым
        $menu = array_filter($menu, function($item) use ($id) {
            return $item['id'] != $id;
        });
        
        // Переиндексируем массив, чтобы в JSON не было дыр
        $menu = array_values($menu);
        
        file_put_contents($menuFile, json_encode($menu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
header('Location: admin.php');
exit;