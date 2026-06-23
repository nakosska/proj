<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['user_role'] != 'Менеджер') {
    header('Location: tasks.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getInstance()->getConnection();

// Получаем задачу
$stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: tasks.php');
    exit;
}

// Получаем проекты и прорабов для формы
$projects = $db->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();
$employees = $db->query("SELECT id, name FROM users WHERE role = 'Прораб' AND is_active = 1 ORDER BY name")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'] ?? '';
    $project_id = (int)($_POST['project_id'] ?? 0);
    $assignee_id = (int)($_POST['assignee_id'] ?? 0);
    $deadline = $_POST['deadline'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';
    $status = $_POST['status'] ?? 'todo';
    $description = $_POST['description'] ?? '';
    
    if (empty($title) || empty($project_id) || empty($assignee_id) || empty($deadline)) {
        $error = 'Заполните все обязательные поля';
    } else {
        $stmt = $db->prepare("
            UPDATE tasks SET 
                title = ?, description = ?, project_id = ?, assignee_id = ?, 
                deadline = ?, status = ?, priority = ?
            WHERE id = ?
        ");
        $stmt->execute([$title, $description, $project_id, $assignee_id, $deadline, $status, $priority, $id]);
        
        $success = 'Задача успешно обновлена!';
        header('refresh:2;url=tasks.php');
    }
}

$page_title = 'Редактирование задачи';
include 'header.php';
?>

<div class="form-container">
    <h2>Редактирование задачи</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST" class="task-form">
        <div class="form-group">
            <label>Название задачи *</label>
            <input type="text" name="title" required value="<?php echo htmlspecialchars($task['title']); ?>">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Проект *</label>
                <select name="project_id" required>
                    <?php foreach ($projects as $p): ?>
                        <option value="<?php echo $p['id']; ?>" <?php echo $p['id'] == $task['project_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($p['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Исполнитель *</label>
                <select name="assignee_id" required>
                    <?php foreach ($employees as $e): ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo $e['id'] == $task['assignee_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($e['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Срок выполнения *</label>
                <input type="date" name="deadline" required value="<?php echo $task['deadline']; ?>">
            </div>
            
            <div class="form-group">
                <label>Приоритет</label>
                <select name="priority">
                    <option value="low" <?php echo $task['priority'] == 'low' ? 'selected' : ''; ?>>Низкий</option>
                    <option value="medium" <?php echo $task['priority'] == 'medium' ? 'selected' : ''; ?>>Средний</option>
                    <option value="high" <?php echo $task['priority'] == 'high' ? 'selected' : ''; ?>>Высокий</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label>Статус</label>
            <select name="status">
                <option value="todo" <?php echo $task['status'] == 'todo' ? 'selected' : ''; ?>>К выполнению</option>
                <option value="inprogress" <?php echo $task['status'] == 'inprogress' ? 'selected' : ''; ?>>В работе</option>
                <option value="review" <?php echo $task['status'] == 'review' ? 'selected' : ''; ?>>На проверке</option>
                <option value="done" <?php echo $task['status'] == 'done' ? 'selected' : ''; ?>>Выполнено</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Описание</label>
            <textarea name="description" rows="4"><?php echo htmlspecialchars($task['description'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn-primary">Сохранить</button>
            <a href="tasks.php" class="btn-secondary">Отмена</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>