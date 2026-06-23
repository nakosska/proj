<?php
session_start();
require_once __DIR__ . '/includes/data.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['user_role'] != 'Менеджер' && $_SESSION['user_role'] != 'Директор') {
    header('Location: dashboard.php');
    exit;
}

$page_title = 'Команда';
 include __DIR__ . '/includes/header.php'; 

$storage = loadData();
$all_employees = $storage['employees'] ?? [];
$tasks = $storage['tasks'] ?? [];

// Подсчет задач
foreach ($all_employees as &$emp) {
    $emp['tasks_count'] = 0;
    foreach ($tasks as $task) {
        if (isset($task['assignee_id']) && $task['assignee_id'] == $emp['id']) {
            $emp['tasks_count']++;
        }
    }
}
unset($emp);

// ПАГИНАЦИЯ
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 9;
$total = count($all_employees);
$total_pages = ceil($total / $per_page);
$offset = ($page - 1) * $per_page;
$employees = array_slice($all_employees, $offset, $per_page);
?>

<div class="page-header">
    <h2>👥 Команда</h2>
    <?php if ($_SESSION['user_role'] == 'Менеджер'): ?>
    <a href="users_manage.php" class="btn-primary"><i class="fas fa-users-cog"></i> Управление пользователями</a>
    <?php endif; ?>
</div>

<div class="team-grid" id="employeesContainer">
    <?php if (empty($employees)): ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <p>Нет сотрудников</p>
        </div>
    <?php else: ?>
        <?php foreach ($employees as $emp): ?>
        <div class="team-card">
            <div class="team-avatar"><i class="fas fa-user-circle"></i></div>
            <h3><?php echo htmlspecialchars($emp['name'] ?? '—'); ?></h3>
            <p class="team-role"><?php echo htmlspecialchars($emp['role'] ?? '—'); ?></p>
            <div class="team-info">
                <p><i class="fas fa-tasks"></i> <?php echo $emp['tasks_count'] ?? 0; ?> задач</p>
                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($emp['phone'] ?? '—'); ?></p>
                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($emp['email'] ?? '—'); ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- ПАГИНАЦИЯ -->
<?php if ($total_pages > 1): ?>
<div style="display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 30px;">
    <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>" style="padding: 8px 14px; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #6b7280;">← Назад</a>
    <?php endif; ?>
    
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>" style="padding: 8px 14px; border-radius: 6px; text-decoration: none; min-width: 40px; text-align: center;
                  <?php echo $i == $page ? 'background: #f97316; color: white; font-weight: bold;' : 'background: white; color: #6b7280; border: 1px solid #e5e7eb;'; ?>">
            <?php echo $i; ?>
        </a>
    <?php endfor; ?>
    
    <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?>" style="padding: 8px 14px; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #6b7280;">Вперед →</a>
    <?php endif; ?>
</div>
<p style="text-align: center; margin-top: 8px; color: #9ca3af; font-size: 13px;">
    Всего сотрудников: <?php echo $total; ?> | Страница <?php echo $page; ?> из <?php echo $total_pages; ?>
</p>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>