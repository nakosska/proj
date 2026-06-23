<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['user_role'] != 'Менеджер') {
    header('Location: projects.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getInstance()->getConnection();

// Получаем проект
$stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();

if (!$project) {
    header('Location: projects.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $address = $_POST['address'] ?? '';
    $client = $_POST['client'] ?? '';
    $budget = (float)($_POST['budget'] ?? 0);
    $deadline = $_POST['deadline'] ?? '';
    $status = $_POST['status'] ?? 'planning';
    $description = $_POST['description'] ?? '';
    
    if (empty($name) || empty($address) || empty($client)) {
        $error = 'Заполните все обязательные поля';
    } else {
        $stmt = $db->prepare("
            UPDATE projects SET 
                name = ?, address = ?, client = ?, description = ?, 
                status = ?, budget = ?, deadline = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $address, $client, $description, $status, $budget, $deadline, $id]);
        
        $success = 'Проект успешно обновлен!';
        header('refresh:2;url=projects.php');
    }
}

$page_title = 'Редактирование проекта';
include 'header.php';
?>

<div class="form-container">
    <h2>Редактирование проекта: <?php echo htmlspecialchars($project['name']); ?></h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>Название проекта *</label>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($project['name']); ?>">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Адрес *</label>
                <input type="text" name="address" required value="<?php echo htmlspecialchars($project['address']); ?>">
            </div>
            <div class="form-group">
                <label>Заказчик *</label>
                <input type="text" name="client" required value="<?php echo htmlspecialchars($project['client']); ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Бюджет (₽)</label>
                <input type="number" name="budget" value="<?php echo $project['budget']; ?>">
            </div>
            <div class="form-group">
                <label>Срок сдачи</label>
                <input type="date" name="deadline" value="<?php echo $project['deadline']; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label>Статус</label>
            <select name="status">
                <option value="active" <?php echo $project['status'] == 'active' ? 'selected' : ''; ?>>Активен</option>
                <option value="pause" <?php echo $project['status'] == 'pause' ? 'selected' : ''; ?>>На паузе</option>
                <option value="planning" <?php echo $project['status'] == 'planning' ? 'selected' : ''; ?>>Планирование</option>
                <option value="completed" <?php echo $project['status'] == 'completed' ? 'selected' : ''; ?>>Завершен</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Описание</label>
            <textarea name="description" rows="4"><?php echo htmlspecialchars($project['description'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn-primary">Сохранить</button>
            <a href="projects.php" class="btn-secondary">Отмена</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>