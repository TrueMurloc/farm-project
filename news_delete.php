<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','editor'])) {
    http_response_code(403);
    die('Доступ заборонено');
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) die('Невірний ID');

$stmt = $mysqli->prepare("DELETE FROM News WHERE NewsID=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

header('Location: news_list.php');
exit;
