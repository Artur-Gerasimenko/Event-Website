<?php
session_start();
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Вход</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<a href="index.php" class="back-btn">← В главное меню</a>

<div class="register-container">
    <h1>Вход в аккаунт</h1>

    <?php if ($error): ?>
        <div class="message error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form id="loginForm" action="check_login.php" method="POST">
        <label>Электронная почта:
            <input type="email" name="email" required placeholder="example@mail.ru">
        </label>
        <label>Пароль:
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="submit-btn">Войти</button>
    </form>

    <p class="hint" style="text-align:center; margin-top:16px;">
        Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
    </p>
</div>

</body>
</html>