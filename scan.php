<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: login.php?redirect=scan.php?event_id=' . urlencode($_GET['event_id'] ?? ''));
    exit;
}

$eventId = $_GET['event_id'] ?? '';
if (empty($eventId)) die('Не указано мероприятие.');

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$_SESSION['user_email']]);
$user = $stmt->fetch();

if (!$user) die('Пользователь не найден.');

try {
    $stmt = $pdo->prepare("INSERT INTO event_attendance (user_id, event_id) VALUES (?, ?)");
    $stmt->execute([$user['id'], $eventId]);
    $message = "✅ Вы успешно отмечены как присутствующий!";
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        $message = "Вы уже отмечены на этом мероприятии!";
    } else {
        $message = "Ошибка отметки.";
    }
}
?>
<!-- HTML с выводом сообщения -->
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Отметка</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="register-container" style="text-align: center;">
    <h1>Отметка о присутствии</h1>
    <p style="font-size: 18px; margin: 20px 0;"><?= htmlspecialchars($message) ?></p>
    <a href="index.php" class="submit-btn" style="text-decoration: none; display: inline-block;">На главную</a>
</div>
</body>
</html>