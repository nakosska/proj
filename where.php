<?php
echo "Путь к style.css: " . __DIR__ . DIRECTORY_SEPARATOR . "style.css";
echo "<br>Файл существует: " . (file_exists('style.css') ? 'ДА' : 'НЕТ');
?>