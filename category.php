<?php
session_start();
$isLoggedIn = isset($_SESSION['user_email']);
$isAdmin    = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
$userName   = $_SESSION['user_name'] ?? '';
$userEmail  = $_SESSION['user_email'] ?? '';

$joinMessage = $_SESSION['join_message'] ?? null;
unset($_SESSION['join_message']);

$categoryId = $_GET['id'] ?? null;

$menuFile = __DIR__ . '/data/menu.json';
$menu = [];
$currentCategoryName = 'Все мероприятия';

if (file_exists($menuFile)) {
    $menu = json_decode(file_get_contents($menuFile), true) ?: [];
}

foreach ($menu as $m) {
    if ($m['id'] == $categoryId) {
        $currentCategoryName = $m['title'];
        break;
    }
}

$eventsFile = __DIR__ . '/data/events.json';
$events = [];
if (file_exists($eventsFile)) {
    $json = file_get_contents($eventsFile);
    $events = json_decode($json, true) ?: [];
}

if ($categoryId !== null) {
    $events = array_filter($events, function($e) use ($categoryId) {
        return ($e['category_id'] ?? '') == $categoryId;
    });
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($currentCategoryName) ?> - Мероприятия</title>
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
<div class="top-buttons">
    <?php foreach ($menu as $item): ?>
        <a href="<?= $item['id'] === 'home' ? 'index.php' : 'category.php?id=' . htmlspecialchars($item['id']) ?>" 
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
        <?php foreach (array_reverse($events) as $event): ?>
            <div class="panel event-card">
                <h2><?= htmlspecialchars($event['title']) ?></h2>
                
                <div class="event-meta">
                    <span>📅 <b><?= htmlspecialchars($event['event_date'] ?? '') ?></b> в <b><?= htmlspecialchars($event['event_time'] ?? '') ?></b></span>
                    <span>📍 <?= htmlspecialchars($event['location'] ?? '') ?></span>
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
                                    $spotsLeft = (int)$task['count'] - count($joined);
                                    $isThisTaskJoined = ($userJoinedTaskIndex === $index);
                                ?>
                                <li class="task-item">
                                    <div class="task-info">
                                        <span><?= htmlspecialchars($task['name']) ?></span>
                                        <small>(Осталось мест: <b><?= $spotsLeft ?></b> из <?= (int)$task['count'] ?>)</small>
                                    </div>
                                    
                                    <div class="task-action">
                                        <?php if (!$isLoggedIn): ?>
                                            <a href="login.php" class="join-btn" style="background:#6b7280;">Войдите чтобы записаться</a>
                                        <?php elseif ($isThisTaskJoined): ?>
                                            <div style="display:flex; gap:8px; align-items:center;">
                                                <span class="joined-badge">✅ Вы записаны</span>
                                                <form action="leave_event.php" method="POST" onsubmit="return confirm('Вы уверены, что хотите отписаться?');">
                                                    <input type="hidden" name="event_id" value="<?= htmlspecialchars($event['id']) ?>">
                                                    <input type="hidden" name="task_index" value="<?= $index ?>">
                                                    <button type="submit" class="leave-btn">Отписаться</button>
                                                </form>
                                            </div>
                                        <?php elseif ($userJoinedTaskIndex !== null): ?>
                                            <span class="disabled-badge">Вы уже заняты в другой задаче</span>
                                        <?php elseif ($spotsLeft <= 0): ?>
                                            <span class="full-badge">Мест нет</span>
                                        <?php else: ?>
                                            <form action="join_event.php" method="POST">
                                                <input type="hidden" name="event_id" value="<?= htmlspecialchars($event['id']) ?>">
                                                <input type="hidden" name="task_index" value="<?= $index ?>">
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