<?php
require 'db_connect.php';
$res = $mysqli->query("SELECT DATABASE() AS db");
$row = $res->fetch_assoc();
echo "Connected to DB: " . htmlspecialchars($row['db']);
?>
