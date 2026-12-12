<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['is_admin'])) die('Доступ запрещен.');

$id = $_POST['id'] ?? '';
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$event_date = trim($_POST['event_date'] ?? '');
$event_time = trim($_POST['event_time'] ?? '');
$location = trim($_POST['location'] ?? '');
$category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
$points = (int)($_POST['points'] ?? 0);

if ($id && $title && $event_date) {
    try {
        // 1. Обновляем основные данные
        $stmt = $pdo->prepare("UPDATE events SET category_id=?, title=?, description=?, event_date=?, event_time=?, location=?, points=? WHERE id=?");
        $stmt->execute([$category_id, $title, $description, $event_date, $event_time, $location, $points, $id]);

        // 2. Запоминаем, кто был записан на старые задачи (по названию задачи)
        $oldJoined = [];
        $stmt = $pdo->prepare("SELECT et.name, ut.user_id FROM event_tasks et LEFT JOIN user_tasks ut ON et.id = ut.task_id WHERE et.event_id = ?");
        $stmt->execute([$id]);
        while ($row = $stmt->fetch()) {
            if ($row['user_id']) $oldJoined[$row['name']][] = $row['user_id'];
        }

        // 3. Удаляем старые задачи (записи из user_tasks удалятся автоматически благодаря ON DELETE CASCADE)
        $stmt = $pdo->prepare("DELETE FROM event_tasks WHERE event_id = ?");
        $stmt->execute([$id]);

        // 4. Вставляем новые задачи и восстанавливаем записавшихся
        $task_names = $_POST['task_name'] ?? [];
        $task_counts = $_POST['task_count'] ?? [];
        $stmtTask = $pdo->prepare("INSERT INTO event_tasks (event_id, name, max_count) VALUES (?, ?, ?)");
        $stmtUserTask = $pdo->prepare("INSERT INTO user_tasks (user_id, task_id) VALUES (?, ?)");

        for ($i = 0; $i < count($task_names); $i++) {
            $taskName = trim($task_names[$i]);
            $taskCount = (int)($task_counts[$i] ?? 0);

            if ($taskName !== '' && $taskCount > 0) {
                $stmtTask->execute([$id, $taskName, $taskCount]);
                $newTaskId = $pdo->lastInsertId();

                if (isset($oldJoined[$taskName])) {
                    foreach ($oldJoined[$taskName] as $userId) {
                        if ($taskCount > 0) {
                            $stmtUserTask->execute([$userId, $newTaskId]);
                            $taskCount--;
                        }
                    }
                }
            }
        }
    } catch (PDOException $e) {
        die("Ошибка при обновлении: " . $e->getMessage());
    }
}
header('Location: admin.php');
exit;