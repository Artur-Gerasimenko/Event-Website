<?php
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: index.php');
    exit;
}

$eventsFile = __DIR__ . '/data/events.json';
$events = [];
if (file_exists($eventsFile)) {
    $json = file_get_contents($eventsFile);
    $events = json_decode($json, true) ?: [];
}

$editId = $_GET['edit_id'] ?? null;
$editEvent = null;

if ($editId !== null) {
    foreach ($events as $e) {
        if ($e['id'] == $editId) {
            $editEvent = $e;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Админ-панель</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<a href="index.php" class="back-btn">← На главную</a>

<div class="register-container" style="max-width: 800px;">
    <h1>⚙️ Админ-панель</h1>
    
    <h2 style="font-size: 20px; margin-bottom: 15px; color: #374151;">
        <?= $editEvent ? '📝 Редактировать событие' : 'Добавить событие' ?>
    </h2>
    
    <form action="<?= $editEvent ? 'update_event.php' : 'save_event.php' ?>" method="POST">
        <?php if ($editEvent): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars($editEvent['id']) ?>">
        <?php endif; ?>

        <label>Название события:
            <input type="text" name="title" required placeholder="Например: День открытых дверей" 
                   value="<?= $editEvent ? htmlspecialchars($editEvent['title']) : '' ?>">
        </label>
        
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <label style="flex: 1; min-width: 200px;">Дата проведения:
                <input type="date" name="event_date" required 
                       value="<?= $editEvent ? htmlspecialchars($editEvent['event_date'] ?? '') : '' ?>">
            </label>
            <label style="flex: 1; min-width: 200px;">Время:
                <input type="time" name="event_time" required 
                       value="<?= $editEvent ? htmlspecialchars($editEvent['event_time'] ?? '') : '' ?>">
            </label>
        </div>

        <label>Местоположение:
            <input type="text" name="location" required placeholder="Например: Главный корпус, ауд. 301" 
                   value="<?= $editEvent ? htmlspecialchars($editEvent['location'] ?? '') : '' ?>">
        </label>

        <label>Описание события:
            <textarea name="description" rows="4" required placeholder="Подробности события..." 
                      style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-family: Arial, sans-serif; font-size: 15px; resize: vertical;"><?= $editEvent ? htmlspecialchars($editEvent['description']) : '' ?></textarea>
        </label>

        <div style="background: #f9fafb; padding: 15px; border-radius: 8px; border: 1px solid #e5e7eb; margin-bottom: 20px;">
            <p style="font-weight: 600; margin-bottom: 10px; color: #374151;">Группы и задачи:</p>
            <div id="tasks-container">
                <?php if ($editEvent && !empty($editEvent['tasks'])): ?>
                    <?php foreach ($editEvent['tasks'] as $task): ?>
                        <?php $joinedCount = isset($task['joined']) ? count($task['joined']) : 0; ?>
                        <div class="task-row">
                            <input type="text" name="task_name[]" placeholder="Название задачи" value="<?= htmlspecialchars($task['name']) ?>" required>
                            <div style="flex: 1; display: flex; flex-direction: column;">
                                <input type="number" name="task_count[]" placeholder="Мест" min="1" value="<?= htmlspecialchars($task['count']) ?>" required>
                                <small style="color: #6b7280; font-size: 11px; margin-top: 2px;">Записано: <?= $joinedCount ?></small>
                            </div>
                            <button type="button" class="delete-task-btn" onclick="this.parentElement.remove()">✕</button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" onclick="addTaskRow()" class="add-task-btn">+ Добавить задачу</button>
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="submit-btn" style="margin-top: 0;">
                <?= $editEvent ? 'Сохранить изменения' : 'Опубликовать событие' ?>
            </button>
            <?php if ($editEvent): ?>
                <a href="admin.php" class="back-step-btn" style="flex: 1; text-align: center; text-decoration: none; display: flex; align-items: center; justify-content: center;">Отмена</a>
            <?php endif; ?>
        </div>
    </form>

    <hr style="margin: 40px 0 30px; border: 0; border-top: 1px solid #e5e7eb;">

    <h2 style="font-size: 20px; margin-bottom: 15px; color: #374151;">Управление событиями</h2>
    
    <div class="admin-events-list">
        <?php if (empty($events)): ?>
            <p class="hint">Вы еще не добавили ни одного события.</p>
        <?php else: ?>
            <?php foreach (array_reverse($events) as $event): ?>
                <div class="admin-event-item">
                    <div class="admin-event-info">
                        <strong><?= htmlspecialchars($event['title']) ?></strong><br>
                        <small>📅 <?= htmlspecialchars($event['event_date'] ?? 'Дата не указана') ?> в <?= htmlspecialchars($event['event_time'] ?? '--:--') ?></small>
                    </div>
                    <div class="admin-event-actions">
                        <a href="admin.php?edit_id=<?= htmlspecialchars($event['id']) ?>" class="edit-btn">Редактировать</a>
                        <form action="delete_event.php" method="POST" onsubmit="return confirm('Вы уверены, что хотите удалить это событие?');">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($event['id']) ?>">
                            <button type="submit" class="delete-btn">Удалить</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function addTaskRow() {
    const container = document.getElementById('tasks-container');
    const div = document.createElement('div');
    div.className = 'task-row';
    div.innerHTML = `
        <input type="text" name="task_name[]" placeholder="Название задачи" required>
        <div style="flex: 1; display: flex; flex-direction: column;">
            <input type="number" name="task_count[]" placeholder="Мест" min="1" required>
        </div>
        <button type="button" class="delete-task-btn" onclick="this.parentElement.remove()">✕</button>
    `;
    container.appendChild(div);
}
</script>

</body>
</html>