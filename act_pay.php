<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['user_role'] != 'Бухгалтер' && $_SESSION['user_role'] != 'Директор') {
    header('Location: dashboard.php');
    exit;
}

$act_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getInstance()->getConnection();

// Получаем информацию об акте
$stmt = $db->prepare("
    SELECT a.*, p.name as project_name, p.id as project_id, p.budget, p.spent
    FROM acts a
    LEFT JOIN projects p ON a.project_id = p.id
    WHERE a.id = ?
");
$stmt->execute([$act_id]);
$act = $stmt->fetch();

if (!$act) {
    header('Location: finance.php');
    exit;
}

$message = '';
$error = '';

// Обработка оплаты
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    
    if ($action == 'pay') {
        // Отмечаем акт как оплаченный
        $stmt = $db->prepare("UPDATE acts SET status = 'paid' WHERE id = ?");
        $stmt->execute([$act_id]);
        
        // Обновляем потраченную сумму в проекте
        $new_spent = $act['spent'] + $act['sum'];
        $stmt = $db->prepare("UPDATE projects SET spent = ? WHERE id = ?");
        $stmt->execute([$new_spent, $act['project_id']]);
        
        // Обновляем прогресс проекта
        $progress = ($act['budget'] > 0) ? round(($new_spent / $act['budget']) * 100) : 0;
        $stmt = $db->prepare("UPDATE projects SET progress = ? WHERE id = ?");
        $stmt->execute([$progress, $act['project_id']]);
        
        $message = "✅ Акт отмечен как оплаченный!";
    } elseif ($action == 'partial') {
        // Частичная оплата (создаём новый акт на сумму)
        if ($amount > 0 && $amount < $act['sum']) {
            // Уменьшаем сумму текущего акта
            $new_sum = $act['sum'] - $amount;
            $stmt = $db->prepare("UPDATE acts SET sum = ? WHERE id = ?");
            $stmt->execute([$new_sum, $act_id]);
            
            // Создаём новый акт на оплаченную сумму
            $new_number = $act['number'] . '-Ч';
            $stmt = $db->prepare("
                INSERT INTO acts (number, date, project_id, sum, status, type)
                VALUES (?, NOW(), ?, ?, 'paid', ?)
            ");
            $stmt->execute([$new_number, $act['project_id'], $amount, $act['type']]);
            
            // Обновляем потраченную сумму
            $new_spent = $act['spent'] + $amount;
            $stmt = $db->prepare("UPDATE projects SET spent = ? WHERE id = ?");
            $stmt->execute([$new_spent, $act['project_id']]);
            
            $message = "✅ Частичная оплата на сумму " . number_format($amount, 0) . " ₽ проведена!";
        } else {
            $error = "Сумма частичной оплаты должна быть меньше суммы акта";
        }
    }
    
    if (!$error) {
        header("Location: act_pay.php?id=$act_id&success=1");
        exit;
    }
}

$page_title = 'Оплата акта';
include 'header.php';
?>

<style>
.pay-container {
    max-width: 800px;
    margin: 0 auto;
    background: white;
    border-radius: 12px;
    padding: 30px;
    border: 1px solid #e5e7eb;
}

.pay-info {
    background: #f8fafc;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.pay-amount {
    font-size: 32px;
    font-weight: 700;
    color: #1f2937;
    margin: 15px 0;
}

.pay-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-top: 30px;
}

.pay-btn {
    padding: 15px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
}

.pay-full {
    background: #10b981;
    color: white;
}

.pay-partial {
    background: #f97316;
    color: white;
}
</style>

<div class="pay-container">
    <h2>💰 Оплата акта</h2>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">✅ Оплата успешно проведена!</div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <div class="pay-info">
        <h3><?php echo htmlspecialchars($act['number']); ?></h3>
        <p><strong>Проект:</strong> <?php echo htmlspecialchars($act['project_name']); ?></p>
        <p><strong>Дата:</strong> <?php echo date('d.m.Y', strtotime($act['date'])); ?></p>
        <p><strong>Тип:</strong> <?php echo htmlspecialchars($act['type']); ?></p>
        
        <div class="pay-amount">
            <?php echo number_format($act['sum'], 0); ?> ₽
        </div>
        
        <p><strong>Текущий статус:</strong> 
            <?php if ($act['status'] == 'paid'): ?>
                <span style="color: #10b981;">✅ Оплачено</span>
            <?php elseif ($act['status'] == 'waiting'): ?>
                <span style="color: #f97316;">⏳ Ожидает оплаты</span>
            <?php else: ?>
                <?php echo $act['status']; ?>
            <?php endif; ?>
        </p>
    </div>
    
    <?php if ($act['status'] != 'paid'): ?>
    <div class="pay-actions">
        <form method="POST">
            <input type="hidden" name="action" value="pay">
            <button type="submit" class="pay-btn pay-full" onclick="return confirm('Отметить акт как полностью оплаченный?')">
                ✅ Оплатить полностью
            </button>
        </form>
        
        <form method="POST" onsubmit="return confirmPartial()">
            <input type="hidden" name="action" value="partial">
            <div style="margin-bottom: 10px;">
                <input type="number" name="amount" id="partialAmount" placeholder="Сумма частичной оплаты" 
                       style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px;">
            </div>
            <button type="submit" class="pay-btn pay-partial">
                💵 Частичная оплата
            </button>
        </form>
    </div>
    <?php else: ?>
        <p style="text-align: center; color: #10b981;">✅ Этот акт уже оплачен</p>
    <?php endif; ?>
    
    <div style="margin-top: 30px; text-align: center;">
        <a href="finance.php" class="btn btn-secondary">← Назад к финансам</a>
    </div>
</div>

<script>
function confirmPartial() {
    var amount = document.getElementById('partialAmount').value;
    if (!amount || amount <= 0) {
        alert('Введите сумму частичной оплаты');
        return false;
    }
    return confirm('Провести частичную оплату на сумму ' + amount + ' ₽?');
}
</script>

<?php include 'footer.php'; ?>