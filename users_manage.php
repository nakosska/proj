<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!in_array($_SESSION['user_role'], ['Менеджер', 'Директор'])) {
    header('Location: dashboard.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// ========== СОЗДАНИЕ ПОЛЬЗОВАТЕЛЯ ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Прораб';
    $phone = trim($_POST['phone'] ?? '');
    
    $errors = [];
    
    if (empty($name)) {
        $errors[] = '❌ Введите имя пользователя';
    } elseif (strlen($name) < 3) {
        $errors[] = '❌ Имя должно быть не менее 3 символов';
    }
    
    if (empty($email)) {
        $errors[] = '❌ Введите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '❌ Некорректный email. Должен содержать @ и домен (например: user@mail.ru)';
    }
    
    if (empty($password)) {
        $errors[] = '❌ Введите пароль';
    } elseif (strlen($password) < 4) {
        $errors[] = '❌ Пароль должен быть не менее 4 символов';
    }
    
    if (!empty($phone)) {
        $phone_clean = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone_clean) < 7) {
            $errors[] = '❌ Номер телефона должен содержать минимум 7 цифр';
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    } else {
        $result = Auth::register($name, $email, $password, $role, $phone);
        if ($result['success']) {
            $message = "✅ Пользователь <strong>$name</strong> успешно создан!<br>
                        📧 Логин: <strong>$email</strong><br>
                        🔑 Пароль: <strong>$password</strong><br>
                        ⚠️ Запишите пароль! Он показан только сейчас.";
        } else {
            $error = $result['message'];
        }
    }
}

// ========== УДАЛЕНИЕ ПОЛЬЗОВАТЕЛЯ ==========
if (isset($_GET['delete']) && $_SESSION['user_role'] == 'Менеджер') {
    $id = (int)$_GET['delete'];
    
    if ($id != $_SESSION['user_id']) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assignee_id = ?");
        $stmt->execute([$id]);
        $has_tasks = $stmt->fetchColumn() > 0;
        
        if ($has_tasks) {
            $error = "❌ Нельзя удалить пользователя, у которого есть задачи. Сначала переназначьте задачи.";
        } else {
            $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user_role_to_delete = $stmt->fetchColumn();
            
            if ($user_role_to_delete == 'Директор') {
                $error = "❌ Нельзя удалить директора";
            } else {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $message = "✅ Пользователь удален";
            }
        }
    } else {
        $error = "❌ Нельзя удалить самого себя";
    }
}

// ========== БЛОКИРОВКА/АКТИВАЦИЯ ==========
if (isset($_GET['toggle']) && $_SESSION['user_role'] == 'Менеджер') {
    $id = (int)$_GET['toggle'];
    
    if ($id != $_SESSION['user_id']) {
        $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        $message = "✅ Статус пользователя изменен";
    } else {
        $error = "❌ Нельзя деактивировать самого себя";
    }
}

// ========== СБРОС ПАРОЛЯ ==========
if (isset($_GET['reset']) && $_SESSION['user_role'] == 'Менеджер') {
    $id = (int)$_GET['reset'];
    
    // Генерируем новый пароль
    $new_password = substr(md5(time() . rand(1000, 9999)), 0, 8);
    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
    
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hashed, $id]);
    
    // Получаем данные пользователя
    $stmt = $db->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $reset_user = $stmt->fetch();
    
    // Сохраняем сообщение в сессии
    $_SESSION['message'] = "✅ Пароль для <strong>{$reset_user['name']}</strong> сброшен!<br>
                📧 Логин: <strong>{$reset_user['email']}</strong><br>
                🔑 Новый пароль: <strong>$new_password</strong><br>
                ⚠️ Запишите пароль! Он показан только сейчас.";
    
    // Редирект на чистую страницу (без ?reset=...)
    header('Location: users_manage.php');
    exit;
}

// Показываем сообщение из сессии
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
// Получаем всех пользователей
$stmt = $db->query("SELECT * FROM users ORDER BY id ASC");
$users = $stmt->fetchAll();

$page_title = 'Управление пользователями';
include __DIR__ . '/includes/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto;">
    
    <?php if ($message): ?>
        <div style="background: #d1fae5; color: #065f46; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid #10b981;">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div style="background: #fee2e2; color: #991b1b; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid #ef4444;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <!-- ФОРМА СОЗДАНИЯ ПОЛЬЗОВАТЕЛЯ -->
    <div style="background: white; padding: 25px; border-radius: 12px; margin-bottom: 30px; border: 1px solid #e5e7eb;">
        <h3 style="margin-bottom: 20px; color: #1f2937;">➕ Создать нового пользователя</h3>
        
        <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            
            <div>
                <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px; color: #6b7280;">ФИО *</label>
                <input type="text" name="name" placeholder="Иванов Иван" required 
                       style="width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;"
                       minlength="3" title="Минимум 3 символа">
            </div>
            
            <div>
                <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px; color: #6b7280;">Email *</label>
                <input type="email" name="email" placeholder="user@mail.ru" required 
                       style="width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;"
                       title="Введите корректный email (содержит @ и домен)">
                <small style="color: #9ca3af; font-size: 11px;">Должен содержать @ и домен</small>
            </div>
            
            <div>
                <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px; color: #6b7280;">Пароль *</label>
                <input type="password" name="password" placeholder="Минимум 4 символа" required 
                       style="width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;"
                       minlength="4" title="Минимум 4 символа">
                <small style="color: #9ca3af; font-size: 11px;">Пароль будет показан при создании</small>
            </div>
            
            <div>
                <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px; color: #6b7280;">Телефон</label>
                <input type="tel" name="phone" placeholder="+79991234567" 
                       style="width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;"
                       title="Минимум 7 цифр">
                <small style="color: #9ca3af; font-size: 11px;">Минимум 7 цифр</small>
            </div>
            
            <div>
                <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px; color: #6b7280;">Роль *</label>
                <select name="role" required style="width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
                    <option value="Прораб">Прораб</option>
                    <option value="Бухгалтер">Бухгалтер</option>
                    <?php if ($_SESSION['user_role'] == 'Директор'): ?>
                    <option value="Менеджер">Менеджер</option>
                    <?php endif; ?>
                </select>
            </div>
            
            <div style="display: flex; align-items: flex-end;">
                <button type="submit" name="create" 
                        style="width: 100%; background: #f97316; color: white; border: none; padding: 12px; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 500;">
                    <i class="fas fa-user-plus"></i> Создать пользователя
                </button>
            </div>
        </form>
    </div>

    <!-- ТАБЛИЦА ПОЛЬЗОВАТЕЛЕЙ -->
    <div style="background: white; padding: 25px; border-radius: 12px; border: 1px solid #e5e7eb; overflow-x: auto;">
        <h3 style="margin-bottom: 20px; color: #1f2937;">👥 Список пользователей</h3>
        
        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #e5e7eb;">
                    <th style="padding: 12px; text-align: left;">ID</th>
                    <th style="padding: 12px; text-align: left;">Имя</th>
                    <th style="padding: 12px; text-align: left;">Email</th>
                    <th style="padding: 12px; text-align: left;">Роль</th>
                    <th style="padding: 12px; text-align: left;">Телефон</th>
                    <th style="padding: 12px; text-align: left;">Статус</th>
                    <th style="padding: 12px; text-align: center;">Действия</th>
                    <th style="padding: 12px; text-align: center;">Сброс пароля</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr style="border-bottom: 1px solid #e5e7eb; transition: background 0.2s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='white'">
                    <td style="padding: 12px;">#<?php echo $u['id']; ?></td>
                    <td style="padding: 12px; font-weight: 500;"><?php echo htmlspecialchars($u['name']); ?></td>
                    <td style="padding: 12px;"><?php echo htmlspecialchars($u['email']); ?></td>
                    <td style="padding: 12px;">
    <span style="background: #3b82f6; color: white !important; padding: 4px 10px; border-radius: 20px; font-size: 13px; display: inline-block;">
        <?php echo $u['role']; ?>
    </span>
</td>
                    <td style="padding: 12px;"><?php echo htmlspecialchars($u['phone'] ?? '—'); ?></td>
                    <td style="padding: 12px;">
                        <?php if ($u['is_active']): ?>
                            <span style="color: #10b981; font-weight: 500;">✅ Активен</span>
                        <?php else: ?>
                            <span style="color: #ef4444; font-weight: 500;">🚫 Заблокирован</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 12px; text-align: center; white-space: nowrap;">
                        <?php if ($u['id'] == $_SESSION['user_id']): ?>
                            <span style="color: #9ca3af; font-style: italic;">Это вы</span>
                        <?php elseif ($_SESSION['user_role'] == 'Менеджер' && $u['role'] != 'Директор'): ?>
                            <a href="?toggle=<?php echo $u['id']; ?>" 
                               style="display: inline-block; padding: 6px 12px; margin-right: 5px; border-radius: 6px; text-decoration: none; font-size: 13px;
                                      <?php echo $u['is_active'] ? 'background: #fef2f2; color: #ef4444;' : 'background: #d1fae5; color: #10b981;'; ?>">
                                <?php echo $u['is_active'] ? '🚫 Блокировать' : '✅ Активировать'; ?>
                            </a>
                            <a href="?delete=<?php echo $u['id']; ?>" 
                               onclick="return confirm('Вы уверены, что хотите удалить пользователя <?php echo htmlspecialchars($u['name']); ?>?')"
                               style="display: inline-block; padding: 6px 12px; background: #fee2e2; color: #ef4444; border-radius: 6px; text-decoration: none; font-size: 13px;">
                                🗑️ Удалить
                            </a>
                        <?php else: ?>
                            <span style="color: #9ca3af;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 12px; text-align: center;">
                        <?php if ($u['id'] != $_SESSION['user_id'] && $_SESSION['user_role'] == 'Менеджер' && $u['role'] != 'Директор'): ?>
                            <a href="?reset=<?php echo $u['id']; ?>" 
                               onclick="return confirm('Сбросить пароль для <?php echo htmlspecialchars($u['name']); ?>?\n\nНовый пароль будет показан на экране.')"
                               style="display: inline-block; padding: 6px 12px; background: #fef3c7; color: #92400e; border-radius: 6px; text-decoration: none; font-size: 13px;">
                                🔄 Сбросить пароль
                            </a>
                        <?php else: ?>
                            <span style="color: #9ca3af;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>