<?php
session_start();

$excelFile = __DIR__ . '/data/users.xls';

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password']      ?? '';

if ($email === '' || $password === '') {
    $_SESSION['login_error'] = 'Заполните все поля.';
    header('Location: login.php');
    exit;
}

if (!file_exists($excelFile)) {
    $_SESSION['login_error'] = 'Пользователи ещё не зарегистрированы.';
    header('Location: login.php');
    exit;
}

// Читаем Excel
$content = file_get_contents($excelFile);
$content = preg_replace('/<\?mso-application[^>]*\?>/', '', $content);
$xml = @simplexml_load_string($content);

if (!$xml) {
    $_SESSION['login_error'] = 'Ошибка чтения базы данных.';
    header('Location: login.php');
    exit;
}

$found = false;
foreach ($xml->Worksheet->Table->Row as $row) {
    $cells = [];
    foreach ($row->Cell as $cell) {
        $cells[] = (string)$cell->Data;
    }
    // Пропускаем заголовок
    
    if (isset($cells[0]) && $cells[0] === 'Дата') continue;

    // 7 = Email, 8 = Пароль
    if (isset($cells[7], $cells[8]) &&
        mb_strtolower($cells[7]) === mb_strtolower($email) &&
        password_verify($password, $cells[8])) {

        $_SESSION['user_email'] = $cells[7];
        $_SESSION['user_name']  = $cells[1];
                // --- НАЧАЛО ПРОВЕРКИ НА АДМИНА ---
        // Замените admin@mail.ru на вашу реальную почту, с которой будете заходить
        if (mb_strtolower($cells[7]) === 'arturatest56@gmail.com') {
            $_SESSION['is_admin'] = true;
        }
        // --- КОНЕЦ ПРОВЕРКИ ---
        $_SESSION['user_data']  = [
            'date'       => $cells[0],
            'name'       => $cells[1],
            'surname'    => $cells[2],
            'age'        => $cells[3],
            'gender'     => $cells[4],
            'faculty'    => $cells[5],
            'department' => $cells[6],
            'email'      => $cells[7],
        ];
        $found = true;
        break;
    }
}

if (!$found) {
    $_SESSION['login_error'] = 'Неверная почта или пароль. Попробуйте ещё раз.';
    header('Location: login.php');
    exit;
}

header('Location: index.php');
exit;