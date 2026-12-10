<?php
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    die('Доступ запрещен.');
}

$id = $_POST['id'] ?? '';
$title = trim($_POST['title'] ?? '');

if ($id !== '' && $title !== '') {
    $menuFile = __DIR__ . '/data/menu.json';
    if (file_exists($menuFile)) {
        $menu = json_decode(file_get_contents($menuFile), true) ?: [];
        foreach ($menu as &$item) {
            if ($item['id'] == $id) {
                $item['title'] = $title;
                break;
            }
        }
        unset($item);
        file_put_contents($menuFile, json_encode($menu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
header('Location: admin.php');
exit;