<?php
session_start();
$step    = $_SESSION['reg_step'] ?? 1;
$regData = $_SESSION['reg_data'] ?? [];
$error   = $_SESSION['reg_error'] ?? '';
$success = isset($_GET['success']) && $_GET['success'] === '1';

// Очистим сообщение об ошибке после показа
unset($_SESSION['reg_error']);

// Если регистрация завершена — покажем успех
if ($success) {
    $step = 0;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Регистрация</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<a href="index.php" class="back-btn">← В главное меню</a>

<div class="register-container">
    <h1>Регистрация</h1>

    <?php if ($step > 0 && $step < 5): ?>
        <!-- Индикатор шагов -->
        <div class="step-indicator">
            <div class="step <?= $step >= 1 ? 'active' : '' ?>">1<br><span>Данные</span></div>
            <div class="step <?= $step >= 2 ? 'active' : '' ?>">2<br><span>Почта</span></div>
            <div class="step <?= $step >= 3 ? 'active' : '' ?>">3<br><span>Код</span></div>
            <div class="step <?= $step >= 4 ? 'active' : '' ?>">4<br><span>Пароль</span></div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success">
            ✅ Регистрация завершена! Теперь вы можете <a href="login.php">войти</a>.
        </div>

    <?php elseif ($step === 1): ?>
        <!-- ШАГ 1: Личные данные -->
        <form id="regForm1" action="save.php" method="POST">
            <input type="hidden" name="step" value="1">

            <label>Имя:
                <input type="text" name="name" required placeholder="Иван">
            </label>
            <label>Фамилия:
                <input type="text" name="surname" required placeholder="Иванов">
            </label>
            <label>Возраст:
                <input type="number" name="age" min="1" max="120" required placeholder="20">
            </label>
            <label>Пол:
                <select name="gender" required>
                    <option value="">— выберите —</option>
                    <option value="Мужской">Мужской</option>
                    <option value="Женский">Женский</option>
                </select>
            </label>
            <label>Факультет:
                <input type="text" name="faculty" required placeholder="Информатики">
            </label>
            <label>Кафедра:
                <input type="text" name="department" required placeholder="Программной инженерии">
            </label>

            <button type="submit" class="submit-btn">Далее →</button>
        </form>

    <?php elseif ($step === 2): ?>
        <!-- ШАГ 2: Email -->
        <form id="regForm2" action="save.php" method="POST">
            <input type="hidden" name="step" value="2">

            <p class="step-info">
                Заполненные данные: <b><?= htmlspecialchars($regData['name'] ?? '') ?>
                <?= htmlspecialchars($regData['surname'] ?? '') ?></b>,
                возраст <?= htmlspecialchars($regData['age'] ?? '') ?>,
                <?= htmlspecialchars($regData['faculty'] ?? '') ?> /
                <?= htmlspecialchars($regData['department'] ?? '') ?>
            </p>

            <label>Электронная почта:
                <input type="email" name="email" required placeholder="example@mail.ru">
            </label>
            <p class="hint">На эту почту будет отправлен 6-значный код подтверждения.</p>

            <div class="form-buttons">
                <button type="submit" name="action" value="next" class="submit-btn">Далее →</button>
                <button type="submit" name="action" value="back" class="back-step-btn">← Назад</button>
            </div>
        </form>

    <?php elseif ($step === 3): ?>
        <!-- ШАГ 3: Ввод кода -->
        <form id="regForm3" action="save.php" method="POST">
            <input type="hidden" name="step" value="3">

            <p class="step-info">
                Код отправлен на <b><?= htmlspecialchars($regData['email'] ?? '') ?></b>.
                Введите 6 цифр из письма.
            </p>

            <!-- Для тестирования на localhost (почта может не дойти) -->
            <div class="test-code-note">
                🔧 Тестовый режим: ваш код — <b><?= htmlspecialchars($_SESSION['reg_code'] ?? '------') ?></b>
                <br><small>(в реальной системе показывался бы только в письме)</small>
            </div>

            <label>Код подтверждения:
                <input type="text" name="code" maxlength="6" pattern="\d{6}"
                       required placeholder="000000" class="code-input">
            </label>

            <div class="form-buttons">
                <button type="submit" name="action" value="next" class="submit-btn">Проверить</button>
                <button type="submit" name="action" value="back" class="back-step-btn">← Назад</button>
            </div>
        </form>

    <?php elseif ($step === 4): ?>
        <!-- ШАГ 4: Пароль -->
        <form id="regForm4" action="save.php" method="POST">
            <input type="hidden" name="step" value="4">

            <p class="step-info">✅ Email подтверждён. Придумайте пароль.</p>

            <label>Пароль (минимум 6 символов):
                <input type="password" name="password" minlength="6" required>
            </label>
            <label>Повторите пароль:
                <input type="password" name="password2" minlength="6" required>
            </label>

            <div class="form-buttons">
                <button type="submit" name="action" value="next" class="submit-btn">Завершить регистрацию</button>
                <button type="submit" name="action" value="back" class="back-step-btn">← Назад</button>
            </div>
        </form>
    <?php endif; ?>

</div>

<script src="script.js"></script>
</body>
</html>