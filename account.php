<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit;
}
$data = $_SESSION['user_data'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Личный кабинет</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<a href="index.php" class="back-btn">← В главное меню</a>
<a href="logout.php" class="register-btn">Выйти</a>

<div class="register-container account-card">
    <h1>👤 Личный кабинет</h1>

    <div class="account-info">
        <div class="info-row"><span class="label">Имя:</span>        <span><?= htmlspecialchars($data['name']) ?></span></div>
        <div class="info-row"><span class="label">Фамилия:</span>    <span><?= htmlspecialchars($data['surname']) ?></span></div>
        <div class="info-row"><span class="label">Возраст:</span>    <span><?= htmlspecialchars($data['age']) ?></span></div>
        <div class="info-row"><span class="label">Пол:</span>        <span><?= htmlspecialchars($data['gender']) ?></span></div>
        <div class="info-row"><span class="label">Факультет:</span>  <span><?= htmlspecialchars($data['faculty']) ?></span></div>
        <div class="info-row"><span class="label">Кафедра:</span>    <span><?= htmlspecialchars($data['department']) ?></span></div>
        <div class="info-row"><span class="label">Email:</span>      <span><?= htmlspecialchars($data['email']) ?></span></div>
        <div class="info-row"><span class="label">Дата регистрации:</span> <span><?= htmlspecialchars($data['date']) ?></span></div>
    </div>
</div>

</body>
</html>