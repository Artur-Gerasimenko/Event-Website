<?php
// Если пользователь уже зарегистрировался — показываем сообщение
$success = isset($_GET['success']) && $_GET['success'] === '1';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Регистрация</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- Кнопка выхода в главное меню -->
  <a href="index.html" class="back-btn">← В главное меню</a>

  <div class="register-container">
    <h1>Регистрация</h1>

    <?php if ($success): ?>
      <div class="message success">
        ✅ Данные успешно сохранены!
      </div>
    <?php endif; ?>

    <form id="registerForm" action="save.php" method="POST">
      <label>
        Номер телефона:
        <input type="tel" name="phone" id="phone"
               placeholder="+7 (999) 123-45-67" required>
      </label>

      <label>
        Электронная почта:
        <input type="email" name="email" id="email"
               placeholder="example@mail.ru" required>
      </label>

      <label>
        Возраст:
        <input type="number" name="age" id="age"
               min="1" max="120" placeholder="25" required>
      </label>

      <button type="submit" class="submit-btn">Зарегистрироваться</button>
    </form>
  </div>

  <script src="script.js"></script>
</body>
</html>