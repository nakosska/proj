<?php

session_start();
require_once 'config/database.php';
require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['user_role'] != 'Менеджер' && $_SESSION['user_role'] != 'Директор') {
    header('Location: dashboard.php');
    exit;
}

$page_title = 'Управление резервными копиями';

$backupDir = 'C:\\xamppp\\mysql\\data\\';
$backupFiles = [];
if (is_dir($backupDir)) {
    $files = scandir($backupDir);
    foreach ($files as $file) {
        if (preg_match('/\.sql$/', $file)) {
            $backupFiles[] = [
                'name' => $file,
                'size' => filesize($backupDir . $file),
                'date' => date('d.m.Y H:i:s', filemtime($backupDir . $file))
            ];
        }
    }
    rsort($backupFiles);
}

$logFile = $backupDir . 'backup_log.txt';
$logContent = file_exists($logFile) ? file_get_contents($logFile) : 'Лог-файл не найден';
?>

<div style="max-width: 1200px; margin: 0 auto;">
    <h2> Управление резервными копиями</h2>
    
    <div style="background: #f8fafc; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
        <h3>Создание резервной копии</h3>
        <a href="scripts/backup_runner.php" class="btn-primary" style="display: inline-block; margin-top: 10px;" 
           onclick="return confirm('Создать резервную копию сейчас?')">
             Создать бэкап сейчас
        </a>
    </div>
    
    <div style="background: white; border-radius: 12px; padding: 20px; border: 1px solid #e5e7eb;">
        <h3>Список резервных копий</h3>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 10px; text-align: left;">Имя файла</th>
                    <th style="padding: 10px; text-align: left;">Дата создания</th>
                    <th style="padding: 10px; text-align: left;">Размер</th>
                 </tr>
            </thead>
            <tbody>
                <?php if (empty($backupFiles)): ?>
                    <tr><td colspan="3" style="padding: 20px; text-align: center;">Нет резервных копий</td></tr>
                <?php else: ?>
                    <?php foreach ($backupFiles as $file): ?>
                    <tr style="border-bottom: 1px solid #e5e7eb;">
                        <td style="padding: 10px;"><?php echo $file['name']; ?></td>
                        <td style="padding: 10px;"><?php echo $file['date']; ?></td>
                        <td style="padding: 10px;"><?php echo round($file['size'] / 1024, 2); ?> KB</td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
         </table>
    </div>
    
    <div style="background: #f8fafc; border-radius: 12px; padding: 20px; margin-top: 20px;">
        <h3> Журнал операций</h3>
        <pre style="background: #1f2937; color: #10b981; padding: 15px; border-radius: 8px; overflow-x: auto; font-size: 12px;"><?php echo htmlspecialchars($logContent); ?></pre>
    </div>
</div>


<?php include 'includes/footer.php'; ?>