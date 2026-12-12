<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit;
}

// Получаем актуальные данные пользователя из БД (чтобы сразу видеть изменения)
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$_SESSION['user_email']]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$success = $_SESSION['profile_success'] ?? '';
$error = $_SESSION['profile_error'] ?? '';
unset($_SESSION['profile_success'], $_SESSION['profile_error']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Личный кабинет</title>
<link rel="stylesheet" href="style.css">
<style>
    /* Стили для переключения видов */
    .view-mode { display: block; }
    .edit-mode { display: none; }
    .edit-mode.active { display: block; }
    .view-mode.hidden { display: none; }
</style>
</head>
<body>

<a href="index.php" class="back-btn">← В главное меню</a>

<div class="register-container account-card">
    <h1>👤 Личный кабинет</h1>

    <?php if ($success): ?>
        <div class="message success">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ================= РЕЖИМ ПРОСМОТРА ================= -->
    <div class="view-mode" id="viewMode">
        <div class="account-info">
            <div class="info-row"><span class="label">Имя:</span>        <span><?= htmlspecialchars($user['name']) ?></span></div>
            <div class="info-row"><span class="label">Фамилия:</span>    <span><?= htmlspecialchars($user['surname']) ?></span></div>
            <div class="info-row"><span class="label">Возраст:</span>    <span><?= htmlspecialchars($user['age']) ?></span></div>
            <div class="info-row"><span class="label">Пол:</span>        <span><?= htmlspecialchars($user['gender']) ?></span></div>
            <div class="info-row"><span class="label">Факультет:</span>  <span><?= htmlspecialchars($user['faculty']) ?></span></div>
            <div class="info-row"><span class="label">Кафедра:</span>    <span><?= htmlspecialchars($user['department']) ?></span></div>
            <div class="info-row"><span class="label">Email:</span>      <span><?= htmlspecialchars($user['email']) ?></span></div>
            <div class="info-row"><span class="label">Дата регистрации:</span> <span><?= htmlspecialchars($user['registration_date']) ?></span></div>
        </div>
        
        <button onclick="toggleEditMode()" class="submit-btn" style="margin-top: 20px;">✏️ Редактировать профиль</button>
    </div>

    <!-- ================= РЕЖИМ РЕДАКТИРОВАНИЯ ================= -->
    <div class="edit-mode" id="editMode">
        <form action="update_profile.php" method="POST">
            <label>Имя:
                <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
            </label>
            <label>Фамилия:
                <input type="text" name="surname" value="<?= htmlspecialchars($user['surname']) ?>" required>
            </label>
            <label>Возраст:
                <input type="number" name="age" min="1" max="120" value="<?= htmlspecialchars($user['age']) ?>" required>
            </label>
            <label>Пол:
                <select name="gender" required>
                    <option value="Мужской" <?= $user['gender'] == 'Мужской' ? 'selected' : '' ?>>Мужской</option>
                    <option value="Женский" <?= $user['gender'] == 'Женский' ? 'selected' : '' ?>>Женский</option>
                </select>
            </label>
            <label>Факультет:
                <input type="text" name="faculty" value="<?= htmlspecialchars($user['faculty']) ?>" required>
            </label>
            <label>Кафедра:
                <input type="text" name="department" value="<?= htmlspecialchars($user['department']) ?>" required>
            </label>
            
            <p class="hint" style="margin-top: 10px;">Email изменить нельзя (он используется для входа).</p>

            <div class="form-buttons" style="margin-top: 20px;">
                <button type="submit" class="submit-btn" style="margin-top:0;">Сохранить</button>
                <button type="button" onclick="toggleEditMode()" class="back-step-btn">Отмена</button>
            </div>
        </form>
    </div>

</div>

<script>
    function toggleEditMode() {
        const view = document.getElementById('viewMode');
        const edit = document.getElementById('editMode');
        
        view.classList.toggle('hidden');
        edit.classList.toggle('active');
    }
</script>

</body>
</html>