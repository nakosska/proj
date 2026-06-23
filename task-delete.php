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

if ($id > 0) {
    try {
        $db = Database::getInstance()->getConnection();
        
        // Получаем project_id перед удалением
        $stmt = $db->prepare("SELECT project_id, status FROM tasks WHERE id = ?");
        $stmt->execute([$id]);
        $task = $stmt->fetch();
        
        if ($task) {
            // Удаляем задачу
            $stmt = $db->prepare("DELETE FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
            
            // Обновляем счетчики в проекте
            $db->prepare("UPDATE projects SET tasks_total = GREATEST(tasks_total - 1, 0) WHERE id = ?")->execute([$task['project_id']]);
            if ($task['status'] == 'done') {
                $db->prepare("UPDATE projects SET tasks_completed = GREATEST(tasks_completed - 1, 0) WHERE id = ?")->execute([$task['project_id']]);
            }
        }
    } catch (PDOException $e) {
        // Ошибка
    }
}

header('Location: tasks.php?deleted=1');
exit;
?>