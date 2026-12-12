<?php
session_start();
require_once 'phpqrcode/qrlib.php';

// Проверка на админа
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    die('Доступ запрещен.');
}

$eventId = $_GET['id'] ?? '';
if (empty($eventId)) {
    die('Не указан ID мероприятия.');
}

// Формируем ссылку, которая будет зашита в QR-код
// Важно: замените http://ваш-сайт.ru на реальный адрес вашего сайта
$baseUrl = "http://ваш-сайт.ru"; 
$scanUrl = $baseUrl . "/scan.php?event_id=" . urlencode($eventId);

// Генерируем QR-код и выводим его в браузер как картинку
// Параметры: текст, файл (false = вывод в браузер), уровень коррекции, размер, отступ
QRcode::png($scanUrl, false, QR_ECLEVEL_L, 10, 4);
exit;