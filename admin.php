<?php
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: index.php');
    exit;
}

// --- ИНИЦИАЛИЗАЦИЯ И ОБРАБОТКА ВКЛАДОК ---
$menuFile = __DIR__ . '/data/menu.json';
if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0777, true);

$menu = [];
if (file_exists($menuFile)) {
    $menu = json_decode(file_get_contents($menuFile), true) ?: [];
}

$hasHome = false;
foreach ($menu as $m) {
    if (isset($m['id']) && $m['id'] === 'home') {
        $hasHome = true;
        break;
    }
}

if (empty($menu) || !$hasHome) {
    if (empty($menu)) {
        $menu = [
            ['id' => 'home', 'title' => 'Главная'],
            ['id' => '1', 'title' => 'Кнопка 1'],
            ['id' => '2', 'title' => 'Кнопка 2']
        ];
    } else {
        array_unshift($menu, ['id' => 'home', 'title' => 'Главная']);
    }
    file_put_contents($menuFile, json_encode($menu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// ОБРАБОТКА ДОБАВЛЕНИЯ / ИЗМЕНЕНИЯ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['menu_action'])) {
    if ($_POST['menu_action'] === 'add') {
        $title = trim($_POST['title'] ?? '');
        if ($title !== '') {
            $menu[] = ['id' => (string)time(), 'title' => $title];
            file_put_contents($menuFile, json_encode($menu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    } elseif ($_POST['menu_action'] === 'update') {
        $id = $_POST['id'] ?? '';
        $title = trim($_POST['title'] ?? '');
        if ($id !== '' && $title !== '') {
            foreach ($menu as &$item) {
                if ($item['id'] == $id) {
                    $item['title'] = $title;
                    break;
                }
            }
            unset($item);
            file_put_contents($menuFile, json_encode($menu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
    // Перезагружаем страницу, чтобы обновить список
    header('Location: admin.php');
    exit;
}

// ОБРАБОТКА УДАЛЕНИЯ
if (isset($_GET['delete_menu_id'])) {
    $id = $_GET['delete_menu_id'];
    if ($id !== 'home') { // Запрещаем удалять главную
        $menu = array_filter($menu, function($item) use ($id) {
            return $item['id'] != $id;
        });
        $menu = array_values($menu);
        file_put_contents($menuFile, json_encode($menu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    header('Location: admin.php');
    exit;
}
// ------------------------------------------

$eventsFile = __DIR__ . '/data/events.json';
$events = [];
if (file_exists($eventsFile)) {
    $events = json_decode(file_get_contents($eventsFile), true) ?: [];
}

$editId = $_GET['edit_id'] ?? null;
$preselectTabId = $_GET['tab_id'] ?? null;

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
<style>
    .add-event-btn {
        padding: 8px 15px;
        background: #10b981;
        color: #fff;
        text-decoration: none;
        border-radius: 6px;
        font-weight: 600;
        font-size: 14px;
        transition: background 0.2s;
        white-space: nowrap;
    }
    .add-event-btn:hover { background: #059669; }
</style>
</head>
<body>

<a href="index.php" class="back-btn">← На главную</a>

<div class="register-container" style="max-width: 800px;">
    <h1>⚙️ Админ-панель</h1>
    
    <!-- УПРАВЛЕНИЕ ВКЛАДКАМИ -->
    <div style="background: #f0fdf4; padding: 20px; border-radius: 8px; border: 1px solid #bbf7d0; margin-bottom: 30px;">
        <h2 style="font-size: 18px; margin-bottom: 15px; color: #166534;">🗂 Управление вкладками</h2>
        
        <!-- Форма добавления (отправляет данные в этот же файл admin.php) -->
        <form method="POST" style="display:flex; gap:10px; margin-bottom: 15px;">
            <input type="hidden" name="menu_action" value="add">
            <input type="text" name="title" placeholder="Название новой вкладки" required style="flex:1; margin-top:0;">
            <button type="submit" class="submit-btn" style="width: auto; margin-top:0; padding: 10px 20px;">Добавить</button>
        </form>

        <div style="display:flex; flex-direction:column; gap:8px;">
            <?php foreach ($menu as $item): ?>
                <div style="display:flex; gap:10px; align-items:center; background:#fff; padding:10px; border-radius:6px; border:1px solid #e5e7eb; flex-wrap: wrap;">
                    
                    <a href="admin.php?tab_id=<?= htmlspecialchars($item['id']) ?>#event-form" class="add-event-btn">+ Событие</a>

                    <!-- Форма изменения (отправляет данные в этот же файл admin.php) -->
                    <form method="POST" style="display:flex; gap:10px; flex:1; min-width: 200px;">
                        <input type="hidden" name="menu_action" value="update">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>">
                        <input type="text" name="title" value="<?= htmlspecialchars($item['title']) ?>" required style="flex:1; margin-top:0;">
                        <button type="submit" class="edit-btn" style="padding:8px 15px;">Сохранить</button>
                    </form>
                    
                    <?php if ($item['id'] !== 'home'): ?>
                        <!-- Ссылка на удаление -->
                        <a href="admin.php?delete_menu_id=<?= htmlspecialchars($item['id']) ?>" class="delete-btn" onclick="return confirm('Удалить вкладку?');" style="text-decoration:none; padding:8px 15px;">Удалить</a>
                    <?php else: ?>
                        <span style="padding:8px 15px; color:#9ca3af; font-size:14px;">Системная</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ДОБАВЛЕНИЕ / РЕДАКТИРОВАНИЕ СОБЫТИЯ -->
    <h2 id="event-form" style="font-size: 20px; margin-bottom: 15px; color: #374151; padding-top: 20px;">
        <?= $editEvent ? '📝 Редактировать событие' : 'Добавить событие' ?>
    </h2>
    
    <form action="<?= $editEvent ? 'update_event.php' : 'save_event.php' ?>" method="POST">
        <?php if ($editEvent): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars($editEvent['id']) ?>">
        <?php endif; ?>

        <label>Привязать к вкладке:
            <select name="category_id" required>
                <option value="">— выберите вкладку —</option>
                <?php foreach ($menu as $m): ?>
                    <?php 
                        $isSelected = false;
                        if ($editEvent && ($editEvent['category_id'] ?? '') == $m['id']) {
                            $isSelected = true;
                        } elseif (!$editEvent && $preselectTabId == $m['id']) {
                            $isSelected = true;
                        }
                    ?>
                    <option value="<?= htmlspecialchars($m['id']) ?>" <?= $isSelected ? 'selected' : '' ?>>
                        <?= htmlspecialchars($m['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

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
                        <small>📅 <?= htmlspecialchars($event['event_date'] ?? '') ?> в <?= htmlspecialchars($event['event_time'] ?? '') ?></small>
                    </div>
                    <div class="admin-event-actions">
                        <a href="admin.php?edit_id=<?= htmlspecialchars($event['id']) ?>#event-form" class="edit-btn">Редактировать</a>
                        <form action="delete_event.php" method="POST" onsubmit="return confirm('Удалить событие?');">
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