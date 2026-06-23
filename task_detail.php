<?php
session_start();
require_once 'config/database.php';

$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getInstance()->getConnection();

// Получаем задачу
$stmt = $db->prepare("
    SELECT t.*, p.name as project_name, u.name as assignee_name 
    FROM tasks t
    LEFT JOIN projects p ON t.project_id = p.id
    LEFT JOIN users u ON t.assignee_id = u.id
    WHERE t.id = ?
");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: tasks.php');
    exit;
}

// Проверяем права доступа
$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];

// Кто может редактировать (загружать фото и писать комментарии)
$can_edit = ($user_role == 'Прораб' && $task['assignee_id'] == $user_id) || 
            $user_role == 'Менеджер' || 
            $user_role == 'Директор' ||
            $user_role == 'Бухгалтер';

// Загрузка фото
// Загрузка фото
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['photo']) && $can_edit) {
    $file = $_FILES['photo'];
    $description = $_POST['description'] ?? '';
    
    if ($file['error'] == 0 && $file['size'] < 5 * 1024 * 1024) {
        $allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        if (in_array($file['type'], $allowed)) {
            // Загружаем прямо в папку uploads (без подпапок)
            $uploadDir = __DIR__ . '/uploads/';
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            // Добавляем ID задачи в имя файла, чтобы знать, к какой задаче относится фото
            $filename = 'task_' . $task_id . '_' . time() . '_' . uniqid() . '.' . $ext;
            $path = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $path)) {
                // Сохраняем в БД путь относительно корня проекта
                $db_path = 'uploads/' . $filename;
                
                $stmt = $db->prepare("
                    INSERT INTO task_photos (task_id, user_id, photo_path, description, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$task_id, $user_id, $db_path, $description]);
            }
        }
    }
    header("Location: task_detail.php?id=$task_id");
    exit;
}

// Добавление комментария
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment']) && $can_edit) {
    $comment = trim($_POST['comment']);
    if (!empty($comment)) {
        $stmt = $db->prepare("
            INSERT INTO task_comments (task_id, user_id, comment, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$task_id, $user_id, $comment]);
    }
    header("Location: task_detail.php?id=$task_id");
    exit;
}

// Получаем фото
$stmt = $db->prepare("
    SELECT p.*, u.name as user_name 
    FROM task_photos p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.task_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$task_id]);
$photos = $stmt->fetchAll();

// Получаем комментарии
$stmt = $db->prepare("
    SELECT c.*, u.name as user_name, u.role as user_role
    FROM task_comments c
    LEFT JOIN users u ON c.user_id = u.id
    WHERE c.task_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$task_id]);
$comments = $stmt->fetchAll();

$page_title = "Задача: " . $task['title'];
include 'header.php';
?>

<style>
.task-detail-container { max-width: 1200px; margin: 0 auto; }
.task-info-card { background: white; border-radius: 12px; padding: 25px; margin-bottom: 30px; border: 1px solid #e5e7eb; }
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px; }
.photos-section, .comments-section { background: white; border-radius: 12px; padding: 25px; margin-bottom: 30px; border: 1px solid #e5e7eb; }
.photos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; margin-top: 20px; }
.photo-card { border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; }
.photo-card img { width: 100%; height: 180px; object-fit: cover; cursor: pointer; }
.photo-info { padding: 10px; }
.upload-form { background: #f8fafc; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
.comment-form textarea { width: 100%; padding: 12px; border: 1px solid #e5e7eb; border-radius: 8px; min-height: 80px; }
.comment-item { padding: 15px; border-bottom: 1px solid #e5e7eb; }
.comment-author { font-weight: 500; }
.comment-role { background: #e5e7eb; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin-left: 8px; }
.btn { padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; }
.btn-primary { background: #f97316; color: white; }
.btn-secondary { background: white; color: #6b7280; border: 1px solid #e5e7eb; }
</style>

<div class="task-detail-container">
    
    <div class="task-info-card">
        <h2 style="margin-bottom: 20px;"><?php echo htmlspecialchars($task['title']); ?></h2>
        
        <div class="info-grid">
            <div><strong>Проект:</strong> <?php echo htmlspecialchars($task['project_name']); ?></div>
            <div><strong>Исполнитель:</strong> <?php echo htmlspecialchars($task['assignee_name'] ?? 'Не назначен'); ?></div>
            <div><strong>Дедлайн:</strong> <?php echo date('d.m.Y', strtotime($task['deadline'])); ?></div>
            <div><strong>Статус:</strong> 
                <span class="status-badge status-<?php echo $task['status']; ?>">
                    <?php 
                    $statuses = ['todo' => '📝 К выполнению', 'inprogress' => '🔄 В работе', 'review' => '👀 На проверке', 'done' => '✅ Выполнено'];
                    echo $statuses[$task['status']] ?? $task['status'];
                    ?>
                </span>
            </div>
        </div>
        
        <?php if ($task['description']): ?>
        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
            <strong>Описание:</strong>
            <p style="margin-top: 10px;"><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
        </div>
        <?php endif; ?>
        
        <div style="margin-top: 20px;">
            <a href="tasks.php" class="btn btn-secondary">← Назад к задачам</a>
        </div>
    </div>
    
    <!-- Фотографии -->
    <div class="photos-section">
        <h3> Фотографии (<?php echo count($photos); ?>)</h3>
        
        <?php if ($can_edit): ?>
        <form method="POST" enctype="multipart/form-data" class="upload-form">
            <div style="margin-bottom: 15px;">
                <label>Выберите фото</label>
                <input type="file" name="photo" accept="image/*" required style="width: 100%; padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label>Описание (необязательно)</label>
                <input type="text" name="description" placeholder="Что изображено на фото?" style="width: 100%; padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px;">
            </div>
            <button type="submit" class="btn btn-primary">📤 Загрузить фото</button>
        </form>
        <?php endif; ?>
        
        <div class="photos-grid">
            <?php if (empty($photos)): ?>
                <p style="color: #9ca3af; text-align: center; grid-column: 1/-1; padding: 40px;">Нет загруженных фотографий</p>
            <?php else: ?>
                <?php foreach ($photos as $photo): ?>
                <div class="photo-card">
                    <img src="<?php echo $photo['photo_path']; ?>" alt="Фото" onclick="window.open(this.src)">
                    <div class="photo-info">
                        <?php if ($photo['description']): ?>
                        <div><?php echo htmlspecialchars($photo['description']); ?></div>
                        <?php endif; ?>
                        <div style="font-size: 12px; color: #9ca3af; margin-top: 5px;">
                            <?php echo htmlspecialchars($photo['user_name']); ?> • <?php echo date('d.m.Y H:i', strtotime($photo['created_at'])); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Комментарии -->
    <div class="comments-section">
        <h3> Комментарии (<?php echo count($comments); ?>)</h3>
        
        <?php if ($can_edit): ?>
        <form method="POST" class="comment-form">
            <textarea name="comment" placeholder="Написать комментарий..." required></textarea>
            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">💬 Отправить</button>
        </form>
        <?php endif; ?>
        
        <div style="margin-top: 20px;">
            <?php if (empty($comments)): ?>
                <p style="color: #9ca3af; text-align: center; padding: 40px;">Нет комментариев</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                <div class="comment-item">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <div>
                            <span class="comment-author"><?php echo htmlspecialchars($comment['user_name']); ?></span>
                            <span class="comment-role"><?php echo $comment['user_role']; ?></span>
                        </div>
                        <span style="color: #9ca3af; font-size: 12px;"><?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?></span>
                    </div>
                    <div><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>