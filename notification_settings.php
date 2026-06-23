<?php
session_start();
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = 'Настройки уведомлений';
$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
?>

<div style="max-width: 600px; margin: 0 auto;">
    <h2> Настройки уведомлений</h2>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success"> Настройки сохранены!</div>
    <?php endif; ?>
    
    <div style="background: white; padding: 25px; border-radius: 12px; border: 1px solid #e5e7eb;">
        <?php getNotificationSettingsPage($userId, $db); ?>
    </div>
    
    <div style="margin-top: 20px; background: #f0f9ff; padding: 15px; border-radius: 8px;">
        <h4>📱 Push-уведомления</h4>
        <button id="enablePush" class="btn-primary"> Включить push-уведомления</button>
        <p id="pushStatus" style="margin-top: 10px; color: #6b7280;"></p>
    </div>
</div>

<script>
// Запрос разрешения на уведомления
document.addEventListener('DOMContentLoaded', function() {
    if ('Notification' in window) {
        Notification.requestPermission();
    }
});

// Функция отправки уведомления
function sendBrowserNotification(title, body) {
    if (Notification.permission === 'granted') {
        new Notification(title, { body: body, icon: '/favicon.ico' });
    }
}

// Пример: уведомление при загрузке страницы
setTimeout(function() {
    sendBrowserNotification('🔔 Уведомления включены', 'Вы будете получать оповещения о событиях');
}, 1000);
</script>

<script>
document.getElementById('enablePush')?.addEventListener('click', async () => {
    if (!('Notification' in window)) {
        alert('Ваш браузер не поддерживает уведомления');
        return;
    }
    
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        document.getElementById('pushStatus').innerHTML = 'Разрешение не получено';
        return;
    }
    
    // Регистрация Service Worker (упрощённо)
    if ('serviceWorker' in navigator) {
        const registration = await navigator.serviceWorker.register('/sw.js');
        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: 'ВАШ_ПУБЛИЧНЫЙ_КЛЮЧ'
        });
        
        // Отправка на сервер
        await fetch('/api/save_push_subscription.php', {
            method: 'POST',
            body: JSON.stringify(subscription),
            headers: {'Content-Type': 'application/json'}
        });
        
        document.getElementById('pushStatus').innerHTML = '✅ Push-уведомления включены!';
    }
});
</script>

<?php include 'includes/footer.php'; ?>