<?php
// get_supplier.php
// Повертає JSON з полем { supply_date: "YYYY-MM-DD" } для вказаного supplier_id

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');
require 'db_connect.php';

$sid = isset($_GET['supplier_id']) ? intval($_GET['supplier_id']) : 0;
if ($sid <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Invalid supplier_id']);
    exit;
}

$stmt = $mysqli->prepare("SELECT Date FROM Suppliers WHERE SupplierID = ?");
if (!$stmt) {
    echo json_encode(['ok' => false, 'error' => 'Prepare failed']);
    exit;
}
$stmt->bind_param('i', $sid);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

$supply_date = $row['Date'] ?? null; // may be NULL
// ensure format YYYY-MM-DD or empty
if ($supply_date) {
    $d = DateTime::createFromFormat('Y-m-d', $supply_date);
    if (!$d) $supply_date = null;
}

echo json_encode(['ok' => true, 'supply_date' => $supply_date]);
exit;
