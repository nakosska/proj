<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Тест подключения</h2>";

echo "<h3>Проверка файлов:</h3>";
echo "<p>data.php: " . (file_exists('data.php') ? '✅' : '❌') . "</p>";
echo "<p>config/database.php: " . (file_exists('config/database.php') ? '✅' : '❌') . "</p>";
echo "<p>style.css: " . (file_exists('style.css') ? '✅' : '❌') . "</p>";

echo "<h3>Проверка БД:</h3>";
try {
    require_once 'data.php';
    $data = loadData();
    echo "<p>✅ loadData() работает</p>";
    echo "<p>Проектов: " . count($data['projects']) . "</p>";
    echo "<p>Задач: " . count($data['tasks']) . "</p>";
    echo "<p>Сотрудников: " . count($data['employees']) . "</p>";
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Ошибка: " . $e->getMessage() . "</p>";
}

echo "<h3>Проверка сессии:</h3>";
session_start();
echo "<p>user_id: " . ($_SESSION['user_id'] ?? 'не задан') . "</p>";
echo "<p>user_name: " . ($_SESSION['user_name'] ?? 'не задан') . "</p>";
echo "<p>user_role: " . ($_SESSION['user_role'] ?? 'не задан') . "</p>";

echo "<hr>";
echo "<p><a href='dashboard.php'>Перейти на дашборд</a></p>";
?>