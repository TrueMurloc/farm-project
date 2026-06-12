<?php
session_start();
require 'db_connect.php';

// Перевірка ролі
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'editor'])) {
    die('Доступ заборонено');
}

// Отримуємо ID повідомлення та дію
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = $_GET['action'] ?? '';

if ($id <= 0 || !in_array($action, ['read', 'unread'])) {
    header('Location: contact_messages.php');
    exit;
}

// Встановлюємо значення поля IsRead
$isRead = $action === 'read' ? 1 : 0;

$stmt = $mysqli->prepare("UPDATE ContactMessages SET IsRead = ? WHERE MessageID = ?");
if (!$stmt) {
    die("Помилка БД: " . htmlspecialchars($mysqli->error));
}

$stmt->bind_param('ii', $isRead, $id);
if (!$stmt->execute()) {
    die("Помилка оновлення: " . htmlspecialchars($stmt->error));
}

$stmt->close();

// Повертаємося на сторінку повідомлень
header('Location: contact_messages.php');
exit;
