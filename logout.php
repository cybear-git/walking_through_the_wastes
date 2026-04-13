<?php
/**
 * Страница выхода для Fallout: Пустоши
 */

session_start();

// Уничтожение сессии
$_SESSION = [];
session_destroy();

// Редирект на страницу входа
header('Location: login.php');
exit;
