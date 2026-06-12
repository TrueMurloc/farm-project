<?php
session_start();
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contacts.php');
    exit;
}

// Отримуємо дані
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $message === '') {
    header('Location: contacts.php');
    exit;
}

// Додаткові дані
$ip  = $_SERVER['REMOTE_ADDR'] ?? null;
$ua  = $_SERVER['HTTP_USER_AGENT'] ?? null;

// Запис у БД
$stmt = $mysqli->prepare("
    INSERT INTO ContactMessages (Name, Email, Message, IPAddress, UserAgent)
    VALUES (?, ?, ?, ?, ?)
");

if (!$stmt) {
    die('DB error: ' . htmlspecialchars($mysqli->error));
}

$stmt->bind_param('sssss', $name, $email, $message, $ip, $ua);
$stmt->execute();
$stmt->close();

// Перехід на сторінку подяки
header('Location: thank_you.php');
exit;
