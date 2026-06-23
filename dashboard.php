<?php
session_start();
require_once __DIR__ . '/includes/data.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = 'Дашборд';
include __DIR__ . '/includes/header.php';


$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];

$storage = loadData();
$projects = $storage['projects'] ?? [];
$tasks = $storage['tasks'] ?? [];
$employees = $storage['employees'] ?? [];
$acts = $storage['acts'] ?? [];
?>

<div class="stats-grid">
    <?php if ($user_role == 'Прораб'): ?>
        <?php 
        $my_tasks = array_filter($tasks, function($t) use ($user_id) {
            return ($t['assignee_id'] ?? 0) == $user_id;
        });
        $my_todo = count(array_filter($my_tasks, function($t) { return ($t['status'] ?? '') == 'todo'; }));
        $my_progress = count(array_filter($my_tasks, function($t) { return ($t['status'] ?? '') == 'inprogress'; }));
        $my_done = count(array_filter($my_tasks, function($t) { return ($t['status'] ?? '') == 'done'; }));
        ?>
        <div class="stat-card">
            <i class="fas fa-tasks stat-icon blue"></i>
            <div>
                <div class="stat-value"><?php echo $my_todo; ?></div>
                <div class="stat-label">К выполнению</div>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-spinner stat-icon orange"></i>
            <div>
                <div class="stat-value"><?php echo $my_progress; ?></div>
                <div class="stat-label">В работе</div>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-check-circle stat-icon green"></i>
            <div>
                <div class="stat-value"><?php echo $my_done; ?></div>
                <div class="stat-label">Выполнено</div>
            </div>
        </div>
        
    <?php elseif ($user_role == 'Менеджер'): ?>
        <div class="stat-card">
            <i class="fas fa-folder stat-icon blue"></i>
            <div>
                <div class="stat-value"><?php echo count($projects); ?></div>
                <div class="stat-label">Проектов</div>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-tasks stat-icon green"></i>
            <div>
                <div class="stat-value"><?php echo count($tasks); ?></div>
                <div class="stat-label">Задач</div>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-users stat-icon orange"></i>
            <div>
                <div class="stat-value"><?php echo count($employees); ?></div>
                <div class="stat-label">Сотрудников</div>
            </div>
        </div>
        
    <?php elseif ($user_role == 'Директор'): ?>
        <?php 
        $total_budget = array_sum(array_column($projects, 'budget'));
        $active_projects = count(array_filter($projects, function($p) { return ($p['status'] ?? '') == 'active'; }));
        ?>
        <div class="stat-card">
            <i class="fas fa-chart-line stat-icon blue"></i>
            <div>
                <div class="stat-value"><?php echo $active_projects; ?></div>
                <div class="stat-label">Активных проектов</div>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-ruble-sign stat-icon green"></i>
            <div>
                <div class="stat-value"><?php echo number_format($total_budget/1000000, 1); ?> млн</div>
                <div class="stat-label">Общий бюджет</div>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-users stat-icon orange"></i>
            <div>
                <div class="stat-value"><?php echo count($employees); ?></div>
                <div class="stat-label">Сотрудников</div>
            </div>
        </div>
        
    <?php elseif ($user_role == 'Бухгалтер'): ?>
        <?php 
        $total_acts = array_sum(array_column($acts, 'sum'));
        $paid_acts = array_sum(array_column(array_filter($acts, function($a) { return ($a['status'] ?? '') == 'paid'; }), 'sum'));
        ?>
        <div class="stat-card">
            <i class="fas fa-file-invoice stat-icon blue"></i>
            <div>
                <div class="stat-value"><?php echo count($acts); ?></div>
                <div class="stat-label">Актов</div>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-check-circle stat-icon green"></i>
            <div>
                <div class="stat-value"><?php echo number_format($paid_acts/1000000, 1); ?> млн</div>
                <div class="stat-label">Оплачено</div>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-clock stat-icon orange"></i>
            <div>
                <div class="stat-value"><?php echo number_format(($total_acts - $paid_acts)/1000000, 1); ?> млн</div>
                <div class="stat-label">Ожидает</div>
            </div>
        </div>
    <?php endif; ?>
</div>

<h2 style="margin: 30px 0 15px;">Текущие проекты</h2>
<div class="projects-grid">
    <?php 
    $display_projects = array_slice($projects, 0, 3);
    foreach ($display_projects as $project): 
    ?>
    <div class="project-card">
        <div class="project-header">
            <h3><?php echo htmlspecialchars($project['name'] ?? 'Без названия'); ?></h3>
            <span class="project-status status-<?php echo $project['status'] ?? 'planning'; ?>">
                <?php 
                $status = $project['status'] ?? 'planning';
                echo $status == 'active' ? 'Активен' : ($status == 'pause' ? 'На паузе' : 'Планирование'); 
                ?>
            </span>
        </div>
        <p class="project-address">
            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($project['address'] ?? 'Адрес не указан'); ?>
        </p>
        <p class="project-client">
            <i class="fas fa-user"></i> <?php echo htmlspecialchars($project['client'] ?? 'Клиент не указан'); ?>
        </p>
        <div class="project-progress">
            <div class="progress-info">
                <span>Прогресс</span>
                <span><?php echo $project['progress'] ?? 0; ?>%</span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $project['progress'] ?? 0; ?>%"></div>
            </div>
        </div>
        <div class="project-footer">
            <span><i class="fas fa-calendar"></i> до <?php echo date('d.m.Y', strtotime($project['deadline'] ?? 'now')); ?></span>
            <span><i class="fas fa-ruble-sign"></i> <?php echo number_format(($project['budget'] ?? 0)/1000000, 1); ?> млн</span>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($user_role == 'Менеджер'): ?>
<h2 style="margin: 30px 0 15px;">Последние задачи</h2>
<div class="tasks-list">
    <?php 
    $recent_tasks = array_slice(array_reverse($tasks), 0, 5);
    foreach ($recent_tasks as $task): 
    ?>
    <div class="task-item">
        <div class="task-info">
            <div class="task-title"><?php echo htmlspecialchars($task['title']); ?></div>
            <div class="task-meta">
                <span class="task-project"><?php echo htmlspecialchars($task['project']); ?></span>
                <span class="task-user"><i class="fas fa-user"></i> <?php echo htmlspecialchars($task['assignee']); ?></span>
                <span class="task-deadline"><i class="fas fa-calendar"></i> до <?php echo date('d.m.Y', strtotime($task['deadline'])); ?></span>
            </div>
        </div>
        <span class="status-badge status-<?php echo $task['status']; ?>">
            <?php 
            echo $task['status'] == 'todo' ? 'К выполнению' : 
                 ($task['status'] == 'inprogress' ? 'В работе' : 
                 ($task['status'] == 'review' ? 'На проверке' : 'Выполнено')); 
            ?>
        </span>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($user_role == 'Прораб'): ?>
<h2 style="margin: 30px 0 15px;">Мои задачи</h2>
<div class="tasks-list">
    <?php 
    $my_tasks = array_filter($tasks, function($t) use ($user_id) {
        return ($t['assignee_id'] ?? 0) == $user_id && ($t['status'] ?? '') != 'done';
    });
    foreach ($my_tasks as $task): 
    ?>
    <div class="task-item">
        <a href="task-complete.php?id=<?php echo $task['id']; ?>" class="task-checkbox-link">
            <div class="task-checkbox <?php echo ($task['status'] == 'done') ? 'checked' : ''; ?>">
                <?php if ($task['status'] == 'done'): ?><i class="fas fa-check"></i><?php endif; ?>
            </div>
        </a>
        <div class="task-info">
            <div class="task-title"><?php echo htmlspecialchars($task['title']); ?></div>
            <div class="task-meta">
                <span class="task-project"><?php echo htmlspecialchars($task['project']); ?></span>
                <span class="task-deadline"><i class="fas fa-calendar"></i> <?php echo date('d.m.Y', strtotime($task['deadline'])); ?></span>
            </div>
        </div>
        <span class="status-badge status-<?php echo $task['status']; ?>">
            <?php 
            echo $task['status'] == 'todo' ? 'К выполнению' : 
                 ($task['status'] == 'inprogress' ? 'В работе' : 
                 ($task['status'] == 'review' ? 'На проверке' : 'Выполнено')); 
            ?>
        </span>
    </div>
    <?php endforeach; ?>
</div>

<button id="testPushBtn" class="btn-primary" style="margin-top: 20px;">
    🔔 Тест уведомления
</button>

<script>
document.getElementById('testPushBtn')?.addEventListener('click', function() {
    if (Notification.permission === 'granted') {
        new Notification('✅ Тест', {
            body: 'Push-уведомления работают!',
            icon: '/favicon.ico'
        });
    } else {
        alert('Сначала разрешите уведомления в браузере');
    }
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>