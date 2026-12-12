<?php
session_start();
require_once 'db.php';

// Если не авторизован — на вход
if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit;
}

// Получаем данные из формы
$name       = trim($_POST['name'] ?? '');
$surname    = trim($_POST['surname'] ?? '');
$age        = (int)($_POST['age'] ?? 0);
$gender     = trim($_POST['gender'] ?? '');
$faculty    = trim($_POST['faculty'] ?? '');
$department = trim($_POST['department'] ?? '');

// Валидация
if ($name === '' || $surname === '' || $age < 1 || $age > 120 || $gender === '' || $faculty === '' || $department === '') {
    $_SESSION['profile_error'] = 'Заполните все поля корректно.';
    header('Location: account.php');
    exit;
}

try {
    // Обновляем данные в БД (email не трогаем, ищем по нему)
    $stmt = $pdo->prepare("UPDATE users SET name=?, surname=?, age=?, gender=?, faculty=?, department=? WHERE email=?");
    $stmt->execute([$name, $surname, $age, $gender, $faculty, $department, $_SESSION['user_email']]);

    // Обновляем имя в сессии (чтобы в шапке сайта сразу отобразилось новое имя)
    $_SESSION['user_name'] = $name;

    $_SESSION['profile_success'] = 'Данные профиля успешно обновлены!';
    header('Location: account.php');
    exit;

} catch (PDOException $e) {
    $_SESSION['profile_error'] = 'Ошибка базы данных: ' . $e->getMessage();
    header('Location: account.php');
    exit;
}