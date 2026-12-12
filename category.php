<?php
session_start();
require_once 'db.php';

$isLoggedIn = isset($_SESSION['user_email']);
$isAdmin    = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
$userName   = $_SESSION['user_name'] ?? '';
$userEmail  = $_SESSION['user_email'] ?? '';

$joinMessage = $_SESSION['join_message'] ?? null;
unset($_SESSION['join_message']);

$categoryId = $_GET['id'] ?? null;

// Получаем меню ИЗ БАЗЫ ДАННЫХ
$menu = $pdo->query("SELECT * FROM menu_tabs ORDER BY id ASC")->fetchAll();

// Ищем название текущей вкладки
$currentCategoryName = 'Раздел';
foreach ($menu as $m) {
    if ($m['id'] == $categoryId) {
        $currentCategoryName = $m['title'];
        break;
    }
}

// Получаем ID текущего пользователя
$currentUserId = null;
if ($isLoggedIn) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$userEmail]);
    $u = $stmt->fetch();
    if ($u) $currentUserId = $u['id'];
}

// Получаем события ТОЛЬКО для этой вкладки ИЗ БАЗЫ ДАННЫХ
$stmt = $pdo->prepare("SELECT * FROM events WHERE category_id = ? ORDER BY id DESC");
$stmt->execute([$categoryId]);
$events = $stmt->fetchAll();

// Подтягиваем задачи и записавшихся
foreach ($events as &$event) {
    $stmtTasks = $pdo->prepare("
        SELECT t.*, 
        (SELECT COUNT(*) FROM user_tasks ut WHERE ut.task_id = t.id) as joined_count
        FROM event_tasks t WHERE t.event_id = ?
    ");
    $stmtTasks->execute([$event['id']]);
    $event['tasks'] = $stmtTasks->fetchAll();
    
    $event['user_joined_task'] = null;
    if ($currentUserId) {
        foreach ($event['tasks'] as $task) {
            $stmtCheck = $pdo->prepare("SELECT id FROM user_tasks WHERE user_id = ? AND task_id = ?");
            $stmtCheck->execute([$currentUserId, $task['id']]);
            if ($stmtCheck->fetch()) {
                $event['user_joined_task'] = $task['id'];
                break;
            }
        }
    }
}
unset($event);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($currentCategoryName) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="auth-buttons">
<?php if ($isAdmin): ?>
    <a href="admin.php" class="account-btn" style="background: #f59e0b;">⚙️ Админка</a>
<?php endif; ?>

<?php if ($isLoggedIn): ?>
    <a href="account.php" class="account-btn">👤 Личный кабинет (<?= htmlspecialchars($userName) ?>)</a>
    <a href="logout.php" class="logout-btn">Выйти</a>
<?php else: ?>
    <a href="login.php" class="login-btn">Войти</a>
    <a href="register.php" class="register-btn">Регистрация</a>
<?php endif; ?>
</div>

<!-- Меню: Все + вкладки из БД -->
<div class="top-buttons">
    <a href="index.php" class="nav-link">Все</a>
    <?php foreach ($menu as $item): ?>
        <a href="category.php?id=<?= htmlspecialchars($item['id']) ?>" 
           class="nav-link <?= $categoryId == $item['id'] ? 'active-tab' : '' ?>">
            <?= htmlspecialchars($item['title']) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="panels">
    <h2 style="color:#fff; text-align:center; margin-bottom: 10px;">Раздел: <?= htmlspecialchars($currentCategoryName) ?></h2>

    <?php if ($joinMessage): ?>
        <div class="message <?= $joinMessage['type'] ?>" style="width: 90%; max-width: 900px; margin-bottom: 0;">
            <?= $joinMessage['type'] === 'success' ? '✅' : '⚠️' ?> <?= htmlspecialchars($joinMessage['text']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($events)): ?>
        <div class="panel">В этой вкладке пока нет мероприятий</div>
    <?php else: ?>
        <?php foreach ($events as $event): ?>
            <div class="panel event-card">
                <h2><?= htmlspecialchars($event['title']) ?></h2>
                
                <div class="event-meta">
                    <span>📅 <b><?= htmlspecialchars($event['event_date'] ?? '') ?></b> в <b><?= htmlspecialchars(substr($event['event_time'] ?? '', 0, 5)) ?></b></span>
                    <span>📍 <?= htmlspecialchars($event['location'] ?? '') ?></span>
                    <?php if (!empty($event['points'])): ?>
                        <span>💎 <b><?= (int)$event['points'] ?></b> баллов</span>
                    <?php endif; ?>
                </div>

                <p class="event-desc"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
                
                <?php if (!empty($event['tasks'])): ?>
                    <div class="event-tasks">
                        <p><b>Требуются участники:</b></p>
                        <ul class="task-list">
                            <?php foreach ($event['tasks'] as $task): ?>
                                <?php 
                                    $spotsLeft = (int)$task['max_count'] - (int)$task['joined_count'];
                                    $isThisTaskJoined = ($event['user_joined_task'] == $task['id']);
                                ?>
                                <li class="task-item">
                                    <div class="task-info">
                                        <span><?= htmlspecialchars($task['name']) ?></span>
                                        <small>(Осталось мест: <b><?= $spotsLeft ?></b> из <?= (int)$task['max_count'] ?>)</small>
                                    </div>
                                    
                                    <div class="task-action">
                                        <?php if (!$isLoggedIn): ?>
                                            <a href="login.php" class="join-btn" style="background:#6b7280;">Войдите чтобы записаться</a>
                                        <?php elseif ($isThisTaskJoined): ?>
                                            <div style="display:flex; gap:8px; align-items:center;">
                                                <span class="joined-badge">✅ Вы записаны</span>
                                                <form action="leave_event.php" method="POST" onsubmit="return confirm('Вы уверены, что хотите отписаться?');">
                                                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                                    <button type="submit" class="leave-btn">Отписаться</button>
                                                </form>
                                            </div>
                                        <?php elseif ($event['user_joined_task'] !== null): ?>
                                            <span class="disabled-badge">Вы уже заняты в другой задаче</span>
                                        <?php elseif ($spotsLeft <= 0): ?>
                                            <span class="full-badge">Мест нет</span>
                                        <?php else: ?>
                                            <form action="join_event.php" method="POST">
                                                <input type="hidden" name="event_id" value="<?= htmlspecialchars($event['id']) ?>">
                                                <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                                <button type="submit" class="join-btn">Записаться</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>