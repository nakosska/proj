<?php
session_start();
require_once __DIR__ . '/includes/data.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_role = $_SESSION['user_role'] ?? '';
$page_title = 'Поиск';
 include __DIR__ . '/includes/header.php'; 

$storage = loadData();
$projects = $storage['projects'] ?? [];
$tasks = $storage['tasks'] ?? [];
$employees = $storage['employees'] ?? [];

$query = trim($_GET['q'] ?? '');
$results = [];

if (!empty($query)) {
    $q = mb_strtolower($query, 'UTF-8');
    
    foreach ($projects as $p) {
        if (strpos(mb_strtolower($p['name'] ?? '', 'UTF-8'), $q) !== false ||
            strpos(mb_strtolower($p['address'] ?? '', 'UTF-8'), $q) !== false ||
            strpos(mb_strtolower($p['client'] ?? '', 'UTF-8'), $q) !== false) {
            $results[] = ['type' => 'project', 'data' => $p];
        }
    }
    
    foreach ($tasks as $t) {
        if (strpos(mb_strtolower($t['title'] ?? '', 'UTF-8'), $q) !== false ||
            strpos(mb_strtolower($t['project'] ?? '', 'UTF-8'), $q) !== false ||
            strpos(mb_strtolower($t['assignee'] ?? '', 'UTF-8'), $q) !== false) {
            $results[] = ['type' => 'task', 'data' => $t];
        }
    }
    
    foreach ($employees as $e) {
        if (strpos(mb_strtolower($e['name'] ?? '', 'UTF-8'), $q) !== false ||
            strpos(mb_strtolower($e['role'] ?? '', 'UTF-8'), $q) !== false ||
            strpos(mb_strtolower($e['email'] ?? '', 'UTF-8'), $q) !== false) {
            $results[] = ['type' => 'employee', 'data' => $e];
        }
    }
}
?>

<div style="max-width: 900px; margin: 0 auto;">

    <h2>🔍 Поиск</h2>
    
    <form method="GET" style="margin: 20px 0;">
        <div style="display: flex; gap: 10px;">
            <input type="text" name="q" 
                   placeholder="Введите название проекта, задачи или имя сотрудника..." 
                   value="<?php echo htmlspecialchars($query); ?>" 
                   style="flex: 1; padding: 14px 18px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 16px;"
                   autofocus>
            <button type="submit" style="background: #f97316; color: white; border: none; padding: 14px 28px; border-radius: 10px; font-size: 16px; cursor: pointer;">
                <i class="fas fa-search"></i> Найти
            </button>
        </div>
        <p style="margin-top: 8px; font-size: 13px; color: #9ca3af;">
            🔍 Попробуйте: "ЖК Восход", "Сделать замеры", "Иван Петров", "ул. Ленина"
        </p>
    </form>
    
    <?php if ($query !== ''): ?>
        <p style="background: #f0f9ff; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
            По запросу «<strong><?php echo htmlspecialchars($query); ?></strong>» найдено: <strong><?php echo count($results); ?></strong>
        </p>
        
        <?php if (empty($results)): ?>
            <div class="empty-state">
                <i class="fas fa-search" style="font-size: 48px; color: #d1d5db;"></i>
                <p>Ничего не найдено</p>
                <p style="color: #9ca3af;">Попробуйте изменить запрос</p>
            </div>
        <?php else: ?>
            <?php foreach ($results as $r): ?>
            <div style="background: white; border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px; margin-bottom: 12px; display: flex; gap: 15px;">
                <div style="font-size: 30px; color: #f97316; min-width: 40px; text-align: center; padding-top: 5px;">
                    <?php echo $r['type'] == 'project' ? '📁' : ($r['type'] == 'task' ? '📝' : '👤'); ?>
                </div>
                <div style="flex: 1;">
                    <?php if ($r['type'] == 'project'): ?>
                        <h3 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($r['data']['name'] ?? '—'); ?></h3>
                        <p style="margin: 4px 0; color: #6b7280;">📍 <?php echo htmlspecialchars($r['data']['address'] ?? '—'); ?></p>
                        <p style="margin: 4px 0; color: #6b7280;">👤 <?php echo htmlspecialchars($r['data']['client'] ?? '—'); ?></p>
                        <a href="/project/modules/projects/projects.php" style="color: #f97316;">→ Перейти к проектам</a>
                        
                    <?php elseif ($r['type'] == 'task'): ?>
                        <h3 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($r['data']['title'] ?? '—'); ?></h3>
                        <p style="margin: 4px 0; color: #6b7280;">📁 <?php echo htmlspecialchars($r['data']['project'] ?? '—'); ?></p>
                        <p style="margin: 4px 0; color: #6b7280;">👤 <?php echo htmlspecialchars($r['data']['assignee'] ?? '—'); ?></p>
                        <a href="/project/tasks/task_detail.php?id=<?php echo $r['data']['id']; ?>" style="color: #f97316;">→ Открыть задачу</a>
                        
                    <?php else: ?>
                        <h3 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($r['data']['name'] ?? '—'); ?></h3>
                        <p style="margin: 4px 0; color: #6b7280;">💼 <?php echo htmlspecialchars($r['data']['role'] ?? '—'); ?></p>
                        <p style="margin: 4px 0; color: #6b7280;">📧 <?php echo htmlspecialchars($r['data']['email'] ?? '—'); ?></p>
                        <a href="team.php" style="color: #f97316;">→ К команде</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-search" style="font-size: 64px; color: #d1d5db;"></i>
            <p style="font-size: 18px;">Введите запрос для поиска</p>
            <p style="color: #9ca3af;">Ищите проекты, задачи и сотрудников</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>