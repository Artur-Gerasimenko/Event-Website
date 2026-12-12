<?php
// db.php
$host = 'localhost';
$dbname = 'event_site_dstu_db';
$user = 'root';      // Ваш логин от БД (по умолчанию root)
$pass = '';          // Ваш пароль (по умолчанию пустой)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>