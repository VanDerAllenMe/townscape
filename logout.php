<?php
session_start();
$_SESSION = [];           // очищаем данные сессии
session_destroy();        // удаляем саму сессию на сервере
header('Location: login.php');
exit;