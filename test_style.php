<?php
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user_name'] = 'Тест';
$_SESSION['user_role'] = 'Менеджер';

$page_title = 'Тест стилей';
include __DIR__ . '/includes/header.php'; 
?>

<div class="stats-grid">
    <div class="stat-card">
        <i class="fas fa-folder stat-icon blue"></i>
        <div>
            <div class="stat-value">5</div>
            <div class="stat-label">Проектов</div>
        </div>
    </div>
</div>

<div class="projects-grid">
    <div class="project-card">
        <div class="project-header">
            <h3>Тестовый проект</h3>
            <span class="project-status status-active">Активен</span>
        </div>
        <div class="project-progress">
            <div class="progress-bar">
                <div class="progress-fill" style="width: 50%"></div>
            </div>
        </div>
    </div>
</div>

<div class="tasks-list">
    <div class="task-item">
        <div class="task-checkbox"></div>
        <div class="task-info">
            <div class="task-title">Тестовая задача</div>
            <div class="task-meta">
                <span class="task-project">Проект</span>
            </div>
        </div>
        <span class="status-badge status-todo">К выполнению</span>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>