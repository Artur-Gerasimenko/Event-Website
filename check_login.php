<?php
session_start();
require_once 'db.php';

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password']      ?? '';

if ($email === '' || $password === '') {
    $_SESSION['login_error'] = 'Заполните все поля.';
    header('Location: login.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Сохраняем данные в сессию
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name']  = $user['name'];
        
        // Формируем массив для личного кабинета
        $_SESSION['user_data'] = [
            'date'       => $user['registration_date'],
            'name'       => $user['name'],
            'surname'    => $user['surname'],
            'age'        => $user['age'],
            'gender'     => $user['gender'],
            'faculty'    => $user['faculty'],
            'department' => $user['department'],
            'email'      => $user['email'],
        ];

        // Проверка на админа
        if (mb_strtolower($user['email']) === 'arturatest56@gmail.com') { // Замените на ваш email
            $_SESSION['is_admin'] = true;
        }

        header('Location: index.php');
        exit;
    } else {
        $_SESSION['login_error'] = 'Неверная почта или пароль.';
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['login_error'] = 'Ошибка базы данных: ' . $e->getMessage();
    header('Location: login.php');
    exit;
}