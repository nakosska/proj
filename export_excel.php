<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /project/login.php');
    exit;
}

if ($_SESSION['user_role'] == 'Прораб') {
    header('Location: /project/dashboard.php');
    exit;
}

// ПРОСТАЯ ФУНКЦИЯ ЭКСПОРТА
function downloadCSV($filename, $rows) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM для Excel
    
    foreach ($rows as $row) {
        fputcsv($output, $row, ';');
    }
    
    fclose($output);
    exit;
}

$action = $_GET['action'] ?? '';
$db = Database::getInstance()->getConnection();

// ========== ФИНАНСОВЫЙ ОТЧЕТ ==========
if ($action == 'financial') {
    $stmt = $db->query("SELECT a.number, a.date, p.name as project, p.client, a.sum, a.status 
                        FROM acts a LEFT JOIN projects p ON a.project_id = p.id ORDER BY a.date DESC");
    $acts = $stmt->fetchAll();
    
    $rows = [];
    $rows[] = ['ФИНАНСОВЫЙ ОТЧЕТ'];
    $rows[] = ['Дата: ' . date('d.m.Y')];
    $rows[] = [];
    $rows[] = ['Номер акта', 'Дата', 'Проект', 'Клиент', 'Сумма', 'Статус'];
    
    foreach ($acts as $a) {
        $rows[] = [
            $a['number'],
            $a['date'],
            $a['project'],
            $a['client'],
            $a['sum'],
            $a['status'] == 'paid' ? 'Оплачено' : 'Ожидание'
        ];
    }
    
    downloadCSV('finance_report.csv', $rows);
}

// ========== ОТЧЕТ ПО ВСЕМ ПРОЕКТАМ ==========
if ($action == 'projects') {
    $stmt = $db->query("SELECT * FROM projects ORDER BY created_at DESC");
    $projects = $stmt->fetchAll();
    
    $rows = [];
    $rows[] = ['ОТЧЕТ ПО ПРОЕКТАМ'];
    $rows[] = ['Дата: ' . date('d.m.Y')];
    $rows[] = [];
    $rows[] = ['Проект', 'Бюджет', 'Потрачено', 'Остаток', 'Прогресс'];
    
    foreach ($projects as $p) {
        $rows[] = [
            $p['name'],
            $p['budget'],
            $p['spent'],
            $p['budget'] - $p['spent'],
            $p['progress'] . '%'
        ];
    }
    
    downloadCSV('projects_report.csv', $rows);
}

// ========== ОТЧЕТ ПО ЗАДАЧАМ ПРОЕКТА ==========
if ($action == 'tasks') {
    $projectId = (int)($_GET['project_id'] ?? 0);
    
    if ($projectId > 0) {
        // Данные проекта
        $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $project = $stmt->fetch();
        
        // Задачи проекта
        $stmt = $db->prepare("SELECT * FROM tasks WHERE project_id = ? ORDER BY deadline ASC");
        $stmt->execute([$projectId]);
        $tasks = $stmt->fetchAll();
        
        // Акты проекта
        $stmt = $db->prepare("SELECT * FROM acts WHERE project_id = ? ORDER BY date DESC");
        $stmt->execute([$projectId]);
        $acts = $stmt->fetchAll();
        
        $rows = [];
        $rows[] = ['ОТЧЕТ ПО ПРОЕКТУ: ' . ($project['name'] ?? 'Не найден')];
        $rows[] = ['Дата: ' . date('d.m.Y')];
        $rows[] = [];
        
        if ($project) {
            $rows[] = ['Бюджет:', number_format($project['budget'], 0) . ' ₽'];
            $rows[] = ['Потрачено:', number_format($project['spent'], 0) . ' ₽'];
            $rows[] = ['Остаток:', number_format($project['budget'] - $project['spent'], 0) . ' ₽'];
            $rows[] = ['Прогресс:', $project['progress'] . '%'];
        }
        $rows[] = [];
        
        if (!empty($tasks)) {
            $rows[] = ['ЗАДАЧИ ПРОЕКТА'];
            $rows[] = ['Задача', 'Статус', 'Дедлайн', 'Приоритет'];
            $statuses = ['todo'=>'К выполнению', 'inprogress'=>'В работе', 'review'=>'На проверке', 'done'=>'Выполнено'];
            foreach ($tasks as $t) {
                $rows[] = [$t['title'], $statuses[$t['status']] ?? $t['status'], $t['deadline'], $t['priority']];
            }
            $rows[] = [];
        }
        
        if (!empty($acts)) {
            $rows[] = ['ИСТОРИЯ ОПЛАТ'];
            $rows[] = ['Акт', 'Дата', 'Сумма', 'Статус'];
            foreach ($acts as $a) {
                $rows[] = [$a['number'], $a['date'], number_format($a['sum'], 0) . ' ₽', $a['status'] == 'paid' ? 'Оплачено' : 'Ожидание'];
            }
        }
        
        downloadCSV('project_' . $projectId . '_report.csv', $rows);
    }
}

// ========== СТРАНИЦА С ОТЧЕТАМИ ==========
$page_title = 'Экспорт отчетов';
include __DIR__ . '/includes/header.php';
?>

<div style="max-width: 1000px; margin: 0 auto;">
    <h2>📊 Экспорт отчетов</h2>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; margin: 30px 0;">
        
      <div class="export-options">
    <div class="export-card">
        <i class="fas fa-file-invoice"></i>
        <h3>Финансовый отчет</h3>
        <p>Все акты и платежи</p>
        <a href="/project/export_excel.php?action=financial" class="btn-primary" style="background: #3b82f6 !important; color: white !important; border: none !important; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block;">📥 Скачать CSV</a>
    </div>
    
    <div class="export-card">
        <i class="fas fa-folder"></i>
        <h3>Отчет по проектам</h3>
        <p>Бюджеты всех проектов</p>
        <a href="/project/export_excel.php?action=projects" class="btn-primary" style="background: #3b82f6 !important; color: white !important; border: none !important; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block;">📥 Скачать CSV</a>
    </div>
    
    <div class="export-card">
        <i class="fas fa-tasks"></i>
        <h3>Отчет по задачам</h3>
        <p>Выберите проект</p>
        <form method="GET" action="/project/export_excel.php" style="margin-top: 10px;">
            <input type="hidden" name="action" value="tasks">
            <select name="project_id" style="width: 100%; padding: 8px; margin-bottom: 10px; border-radius: 6px; background: #1e293b; color: #e2e8f0; border: 1px solid #334155;">
                <?php
                $projects = $db->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();
                foreach ($projects as $p) {
                    echo '<option value="' . $p['id'] . '">' . htmlspecialchars($p['name']) . '</option>';
                }
                ?>
            </select>
            <button type="submit" class="btn-primary" style="background: #3b82f6 !important; color: white !important; border: none !important; padding: 10px 20px; border-radius: 8px; cursor: pointer; width: 100%;">📥 Скачать CSV</button>
        </form>
    </div>
</div>
        
    </div>
    
    <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 15px 20px; margin-top: 20px;">
        <i class="fas fa-info-circle" style="color: #0284c7;"></i>
        Файлы CSV открываются в Excel. При открытии выберите разделитель "Точка с запятой" (;)
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>