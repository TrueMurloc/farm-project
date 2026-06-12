<?php
$host = '127.0.0.1';
$db   = 'farm_db';
$user = 'farm_user';
$pass = 'qwerty123';
$port = 3306;

$mysqli = new mysqli($host, $user, $pass, $db, $port);
if ($mysqli->connect_errno) {
    die("Помилка підключення до БД. Перевірте налаштування.");
}
$mysqli->set_charset("utf8mb4");
?>
