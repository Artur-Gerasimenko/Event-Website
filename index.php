<?php
session_start();
$isLoggedIn = isset($_SESSION['user_email']);
$userName   = $_SESSION['user_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Главное меню</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Правый верхний угол: кнопки меняются в зависимости от входа -->
<div class="auth-buttons">
<?php if ($isLoggedIn): ?>
    <a href="account.php" class="account-btn">👤 Личный кабинет (<?= htmlspecialchars($userName) ?>)</a>
    <a href="logout.php" class="logout-btn">Выйти</a>
<?php else: ?>
    <a href="login.php" class="login-btn">Войти</a>
    <a href="register.php" class="register-btn">Регистрация</a>
<?php endif; ?>
</div>

<!-- Верхний ряд кнопок -->
<div class="top-buttons">
    <button>Кнопка 1</button>
    <button>Кнопка 2</button>
    <button>Кнопка 3</button>
    <button>Кнопка 4</button>
</div>

<!-- Панели -->
<div class="panels">
    <div class="panel">Панель 1</div>
    <div class="panel">Панель 2</div>
    <div class="panel">Панель 3</div>
    <div class="panel">Панель 4</div>
    <div class="panel">Панель 5</div>
</div>

</body>
</html>