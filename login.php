<?php
session_start();
require_once 'config/database.php';

// Проверяем, выбрана ли тёмная тема
$theme = isset($_GET['theme']) ? $_GET['theme'] : (isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light');

// Если передан параметр theme, сохраняем в cookie
if (isset($_GET['theme'])) {
    setcookie('theme', $_GET['theme'], time() + 86400 * 30, '/');
    header('Location: login.php');
    exit;
}

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Неверный email или пароль';
        }
    } catch (Exception $e) {
        $error = 'Ошибка БД: ' . $e->getMessage();
    }
}

// Определяем класс для body в зависимости от темы
$bodyClass = $theme === 'dark' ? 'dark-theme' : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в систему</title>
    <link rel="stylesheet" href="style.css">
    <?php if ($theme === 'dark'): ?>
        <link id="theme-style" rel="stylesheet" href="style-dark.css">
    <?php else: ?>
        <link id="theme-style" rel="stylesheet" href="style.css">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Стили для страницы входа */
        .login-page {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: <?php echo $theme === 'dark' ? '#0f172a' : 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'; ?>;
            margin: 0;
            padding: 20px;
        }
        
        .login-container {
            width: 100%;
            max-width: 400px;
        }
        
        .login-box {
            background: <?php echo $theme === 'dark' ? '#1e293b' : 'white'; ?>;
            border-radius: 12px;
            padding: 40px;
            border: <?php echo $theme === 'dark' ? '1px solid #334155' : 'none'; ?>;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .login-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-logo i {
            font-size: 48px;
            color: <?php echo $theme === 'dark' ? '#3b82f6' : '#f97316'; ?>;
        }
        
        .login-logo h2 {
            margin-top: 10px;
            color: <?php echo $theme === 'dark' ? '#f8fafc' : '#1f2937'; ?>;
        }
        
        .login-logo p {
            color: <?php echo $theme === 'dark' ? '#94a3b8' : '#6b7280'; ?>;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: <?php echo $theme === 'dark' ? '#e2e8f0' : '#374151'; ?>;
            margin-bottom: 6px;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px 12px;
            background: <?php echo $theme === 'dark' ? '#0f172a' : 'white'; ?>;
            border: <?php echo $theme === 'dark' ? '1px solid #334155' : '1px solid #e5e7eb'; ?>;
            border-radius: 8px;
            font-size: 14px;
            color: <?php echo $theme === 'dark' ? '#e2e8f0' : '#1f2937'; ?>;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: <?php echo $theme === 'dark' ? '#3b82f6' : '#f97316'; ?>;
        }
        
        .btn-primary {
            width: 100%;
            background: <?php echo $theme === 'dark' ? '#3b82f6' : '#f97316'; ?>;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
        }
        
        .btn-primary:hover {
            background: <?php echo $theme === 'dark' ? '#2563eb' : '#ea580c'; ?>;
        }
        
        .alert-error {
            background: <?php echo $theme === 'dark' ? '#450a0a' : '#fee2e2'; ?>;
            color: <?php echo $theme === 'dark' ? '#f87171' : '#ef4444'; ?>;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: <?php echo $theme === 'dark' ? '1px solid #7f1d1d' : '1px solid #fecaca'; ?>;
        }
        
        .login-info {
            margin-top: 30px;
            padding: 15px;
            background: <?php echo $theme === 'dark' ? '#0f172a' : '#f8fafc'; ?>;
            border-radius: 8px;
            font-size: 14px;
            color: <?php echo $theme === 'dark' ? '#94a3b8' : '#6b7280'; ?>;
        }
        
        .login-info strong {
            color: <?php echo $theme === 'dark' ? '#f8fafc' : '#1f2937'; ?>;
        }
        
        .theme-toggle-link {
            margin-top: 15px;
            text-align: center;
        }
        
        .theme-toggle-link a {
            color: <?php echo $theme === 'dark' ? '#3b82f6' : '#f97316'; ?>;
            text-decoration: none;
            font-size: 14px;
        }
        
        .theme-toggle-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body class="login-page <?php echo $bodyClass; ?>">
    <div class="login-container">
        <div class="login-box">
            <div class="login-logo">
                <i class="fas fa-hard-hat"></i>
                <h2>Проект-Менеджер</h2>
                <p><?php echo $theme === 'dark' ? '🌙 Тёмная тема' : '☀️ Светлая тема'; ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="manager@test.ru" required>
                </div>
                
                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" value="123" required>
                </div>
                
                <button type="submit" class="btn-primary">Войти</button>
            </form>
            
            <div class="login-info">
                <strong>Тестовые пользователи:</strong><br>
                manager@test.ru / 123<br>
                prorab@test.ru / 123<br>
                director@test.ru / 123<br>
                buh@test.ru / 123
            </div>
            
            <div class="theme-toggle-link">
                <a href="?theme=<?php echo $theme === 'dark' ? 'light' : 'dark'; ?>">
                    <?php echo $theme === 'dark' ? '☀️ Переключить на светлую тему' : '🌙 Переключить на тёмную тему'; ?>
                </a>
            </div>
        </div>
    </div>
</body>
</html>