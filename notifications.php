<?php
session_start();
require_once 'config/database.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Отметить как прочитанное
if (isset($_GET['read'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['read'], $userId]);
    header('Location: notifications.php');
    exit;
}

// Отметить все как прочитанные
if (isset($_GET['read_all'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$userId]);
    header('Location: notifications.php');
    exit;
}

// Удалить уведомление
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete'], $userId]);
    header('Location: notifications.php');
    exit;
}

// Получить уведомления
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$unread = count(array_filter($notifications, function($n) { return !$n['is_read']; }));

$page_title = 'Уведомления';
include __DIR__ . '/includes/header.php'; 
?>

<div style="max-width: 800px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>🔔 Уведомления 
            <?php if ($unread): ?>
                <span style="background: #ef4444; color: white; padding: 2px 10px; border-radius: 20px; font-size: 14px;">
                    <?php echo $unread; ?> новых
                </span>
            <?php endif; ?>
        </h2>
        <div>
            <?php if ($unread > 0): ?>
                <a href="?read_all=1" style="background: #f3f4f6; color: #4b5563; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px;">
                    ✅ Все прочитаны
                </a>
            <?php endif; ?>
            <a href="notification_settings.php" style="background: #f3f4f6; color: #4b5563; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px; margin-left: 10px;">
                ⚙️ Настройки
            </a>
        </div>
    </div>
    
    <?php if (empty($notifications)): ?>
        <div style="text-align: center; padding: 60px; background: white; border-radius: 12px;">
            <i class="fas fa-bell-slash" style="font-size: 48px; color: #d1d5db; margin-bottom: 15px;"></i>
            <p style="color: #6b7280;">У вас нет уведомлений</p>
        </div>
    <?php else: ?>
        <?php foreach ($notifications as $n): ?>
            <div style="background: <?php echo $n['is_read'] ? 'white' : '#f0f9ff'; ?>; 
                        padding: 15px; 
                        border-radius: 8px; 
                        margin-bottom: 10px; 
                        border-left: 4px solid <?php echo $n['is_read'] ? '#e5e7eb' : '#f97316'; ?>;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <strong style="font-size: 16px;"><?php echo htmlspecialchars($n['title']); ?></strong>
                        <?php if (!$n['is_read']): ?>
                            <span style="background: #f97316; color: white; padding: 2px 8px; border-radius: 12px; font-size: 10px; margin-left: 8px;">Новое</span>
                        <?php endif; ?>
                    </div>
                    <span style="color: #6b7280; font-size: 12px;"><?php echo date('d.m.Y H:i', strtotime($n['created_at'])); ?></span>
                </div>
                <p style="margin: 10px 0;"><?php echo htmlspecialchars($n['message']); ?></p>
                <div style="display: flex; gap: 10px;">
                    <?php if ($n['link']): ?>
                        <a href="<?php echo $n['link']; ?>" style="color: #f97316; text-decoration: none;">📎 Перейти →</a>
                    <?php endif; ?>
                    <?php if (!$n['is_read']): ?>
                        <a href="?read=<?php echo $n['id']; ?>" style="color: #6b7280; text-decoration: none;">✓ Отметить прочитанным</a>
                    <?php endif; ?>
                    <a href="?delete=<?php echo $n['id']; ?>" style="color: #ef4444; text-decoration: none;" onclick="return confirm('Удалить уведомление?')">🗑 Удалить</a>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div style="margin-top: 20px; text-align: center; font-size: 12px; color: #9ca3af;">
            Показано <?php echo count($notifications); ?> уведомлений
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>