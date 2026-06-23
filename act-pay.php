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
    echo "Акт не найден!";
    exit;
}

echo "<h2>Оплата акта: " . htmlspecialchars($act['number']) . "</h2>";
echo "<p>Проект: " . htmlspecialchars($act['project_name']) . "</p>";
echo "<p>Сумма: " . number_format($act['sum'], 0) . " ₽</p>";
echo "<p>Статус: " . $act['status'] . "</p>";

if ($act['status'] == 'paid') {
    echo "<p style='color:green;'>✅ Акт уже оплачен</p>";
} else {
    echo "<form method='POST'>";
    echo "<button type='submit' name='pay' style='background: #10b981; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>✅ Отметить как оплаченный</button>";
    echo "</form>";
}

// Обработка оплаты
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pay'])) {
    $stmt = $db->prepare("UPDATE acts SET status = 'paid' WHERE id = ?");
    $stmt->execute([$act_id]);
    
    $new_spent = $act['spent'] + $act['sum'];
    $stmt = $db->prepare("UPDATE projects SET spent = ? WHERE id = ?");
    $stmt->execute([$new_spent, $act['project_id']]);
    
    $progress = ($act['budget'] > 0) ? round(($new_spent / $act['budget']) * 100) : 0;
    $stmt = $db->prepare("UPDATE projects SET progress = ? WHERE id = ?");
    $stmt->execute([$progress, $act['project_id']]);
    
    echo "<p style='color:green;'>✅ Оплата проведена! <a href='finance.php'>Вернуться</a></p>";
}

echo "<p><a href='finance.php'>← Назад к финансам</a></p>";
?>