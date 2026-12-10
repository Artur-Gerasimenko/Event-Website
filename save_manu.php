<?php
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    die('Доступ запрещен.');
}

$title = trim($_POST['title'] ?? '');
if ($title === '') {
    header('Location: admin.php');
    exit;
}

$menuFile = __DIR__ . '/data/menu.json';
if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0777, true);

$menu = [];
if (file_exists($menuFile)) {
    $menu = json_decode(file_get_contents($menuFile), true) ?: [];
}

// Добавляем новую вкладку с уникальным ID (текущее время)
$menu[] = [
    'id' => time(),
    'title' => $title
];

file_put_contents($menuFile, json_encode($menu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
header('Location: admin.php');
exit;