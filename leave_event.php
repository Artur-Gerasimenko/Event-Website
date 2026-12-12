<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit;
}

$taskId = $_POST['task_id'] ?? '';

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$_SESSION['user_email']]);
$user = $stmt->fetch();
if ($user && $taskId) {
    $stmt = $pdo->prepare("DELETE FROM user_tasks WHERE user_id = ? AND task_id = ?");
    $stmt->execute([$user['id'], $taskId]);
    $_SESSION['join_message'] = ['type' => 'success', 'text' => 'Вы отписались от задачи.'];
}
header('Location: index.php');
exit;