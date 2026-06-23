<?php
session_start();
session_destroy();
echo "сессия очищена <a href= 'login.php'>зайти на сайт</a>";
?>