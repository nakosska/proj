<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Тест загрузки фото</h2>";

// Папка для загрузок - ПРЯМО uploads (без tasks)
$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;

echo "<p>Папка для загрузки: " . $uploadDir . "</p>";
echo "<p>Папка существует: " . (is_dir($uploadDir) ? 'ДА' : 'НЕТ') . "</p>";
echo "<p>Папка доступна для записи: " . (is_writable($uploadDir) ? 'ДА' : 'НЕТ') . "</p>";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['photo'])) {
    $file = $_FILES['photo'];
    
    echo "<p>Имя файла: " . htmlspecialchars($file['name']) . "</p>";
    echo "<p>Размер: " . $file['size'] . " байт</p>";
    echo "<p>Ошибка: " . $file['error'] . " (0 = нет ошибки)</p>";
    
    if ($file['error'] == 0) {
        if (is_dir($uploadDir) && is_writable($uploadDir)) {
            // Очищаем имя файла от спецсимволов
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
            $path = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $path)) {
                echo "<p style='color:green;'>✅ Файл успешно загружен: " . $path . "</p>";
                echo "<p><img src='uploads/" . $filename . "' style='max-width: 300px;'></p>";
            } else {
                echo "<p style='color:red;'>❌ Ошибка при перемещении файла</p>";
            }
        } else {
            echo "<p style='color:red;'>❌ Папка uploads не существует или недоступна для записи</p>";
            echo "<p>Попробуйте дать права на папку uploads через Свойства → Безопасность</p>";
        }
    }
}
?>

<form method="POST" enctype="multipart/form-data">
    <input type="file" name="photo" required>
    <button type="submit">Загрузить</button>
</form>