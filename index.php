<?php
session_start();
require_once 'db.php';

$isLoggedIn = isset($_SESSION['user_email']);
$isAdmin    = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
$userName   = $_SESSION['user_name'] ?? '';
$userEmail  = $_SESSION['user_email'] ?? '';

$joinMessage = $_SESSION['join_message'] ?? null;
unset($_SESSION['join_message']);
// ID текущего пользователя (нужен для проверки записей)
$currentUserId = null;
if ($isLoggedIn) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$userEmail]);
    $u = $stmt->fetch();
    if ($u) $currentUserId = $u['id'];
}

$menu = $pdo->query("SELECT * FROM menu_tabs ORDER BY id ASC")->fetchAll();

// Запрос на получение событий (для index.php)
$sql = "SELECT * FROM events ORDER BY id DESC";
$events = $pdo->query($sql)->fetchAll();

// Для каждого события подтягиваем задачи и записавшихся
foreach ($events as &$event) {
    $stmtTasks = $pdo->prepare("
        SELECT t.*, 
        (SELECT COUNT(*) FROM user_tasks ut WHERE ut.task_id = t.id) as joined_count
        FROM event_tasks t WHERE t.event_id = ?
    ");
    $stmtTasks->execute([$event['id']]);
    $event['tasks'] = $stmtTasks->fetchAll();
    
    // Проверяем, записан ли текущий пользователь на какую-то задачу в этом событии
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
<title>Главное меню</title>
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

<!-- Динамическое меню -->
<!-- Динамическое меню: Все + вкладки из БД -->
<div class="top-buttons">
    <a href="index.php" class="nav-link active-tab">Все</a>
    <?php foreach ($menu as $item): ?>
        <a href="category.php?id=<?= htmlspecialchars($item['id']) ?>" class="nav-link">
            <?= htmlspecialchars($item['title']) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="panels">
    <h2 style="color:#fff; text-align:center; margin-bottom: 10px;">Все мероприятия</h2>

    <?php if ($joinMessage): ?>
        <div class="message <?= $joinMessage['type'] ?>" style="width: 90%; max-width: 900px; margin-bottom: 0;">
            <?= $joinMessage['type'] === 'success' ? '✅' : '⚠️' ?> <?= htmlspecialchars($joinMessage['text']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($events)): ?>
        <div class="panel">Пока нет добавленных событий</div>
    <?php else: ?>
        <?php foreach (array_reverse($events) as $event): ?>
            <div class="panel event-card">
                <h2><?= htmlspecialchars($event['title']) ?></h2>
                
                <div class="event-meta">
                    <span>📅 <b><?= htmlspecialchars($event['event_date'] ?? '') ?></b> в <b><?= htmlspecialchars(substr($event['event_time'] ?? '', 0, 5)) ?></b></span>
                    <span>📍 <?= htmlspecialchars($event['location'] ?? '') ?></span>
                    <span>💎 <b><?= (int)($event['points'] ?? 0) ?></b> баллов</span> <!-- <--- ДОБАВИТЬ ЭТУ СТРОКУ -->
                </div>

                <p class="event-desc"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
                
                <?php if (!empty($event['tasks'])): ?>
                    <div class="event-tasks">
                        <p><b>Требуются участники:</b></p>
                        <?php 
                        $userJoinedTaskIndex = null;
                        if ($isLoggedIn) {
                            foreach ($event['tasks'] as $i => $t) {
                                if (in_array($userEmail, $t['joined'] ?? [])) {
                                    $userJoinedTaskIndex = $i;
                                    break;
                                }
                            }
                        }
                        ?>
                        <ul class="task-list">
                            <?php foreach ($event['tasks'] as $index => $task): ?>
                                <?php 
                                    $joined = $task['joined'] ?? [];
                                    $spotsLeft = $task['max_count'] - $task['joined_count'];
                                    $isThisTaskJoined = ($event['user_joined_task'] == $task['id'])
                                ?>
                                                                <li class="task-item">
                                    <div class="task-info">
                                        <span><?= htmlspecialchars($task['name']) ?></span>
                                        <small>(Осталось мест: <b><?= $spotsLeft ?></b> из <?= (int)$task['max_count'] ?>)</small>
                                    </div>
                                    
                                    <div class="task-action">
                                        <!-- ВОТ ЭТА ПРОВЕРКА ОТВЕЧАЕТ ЗА ГОСТЕЙ -->
                                        <?php if (!$isLoggedIn): ?>
                                            <a href="login.php" class="join-btn" style="background:#6b7280;">Войдите чтобы записаться</a>
                                            
                                        <!-- Дальше идут проверки для авторизованных -->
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