<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

/* ===== helper ===== */
function v($value) {
    if ($value === null || $value === '') {
        return '-';
    }
    return htmlspecialchars((string)$value);
}

$q = trim($_GET['q'] ?? '');
$q_sql = $mysqli->real_escape_string($q);

$farmer = null;
$farmerID = null;

/* ===== ПОШУК ФЕРМЕРА ===== */
if ($q !== '') {
    $sql = "SELECT * FROM Farmers
            WHERE FullName LIKE '%$q_sql%'
            LIMIT 1";
    $res = $mysqli->query($sql);
    if ($res && $res->num_rows > 0) {
        $farmer = $res->fetch_assoc();
        $farmerID = (int)$farmer['FarmerID'];
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Профіль фермера</title>
<link rel="stylesheet" href="assets/accruals_style.css">
<style>
h3 { margin-top:30px }
table { border-collapse:collapse; width:100%; margin-top:10px }
th,td { border:1px solid #ccc; padding:6px }
th { background:#f5f5f5 }
</style>
</head>
<body>

<?= nav_html() ?>

<h2>Профіль фермера</h2>

<form method="get">
    <input type="search"
           name="q"
           placeholder="Введіть ПІБ фермера"
           value="<?= htmlspecialchars($q) ?>"
           style="width:300px;padding:6px">
    <button type="submit">Шукати</button>
</form>

<?php if ($q !== '' && !$farmer): ?>
    <p><strong>Фермера не знайдено</strong></p>
<?php endif; ?>

<?php if ($farmer): ?>

<h3>👤 Фермер</h3>
<table>
<tr><th>ID</th><td><?= v($farmer['FarmerID']) ?></td></tr>
<tr><th>ПІБ</th><td><?= v($farmer['FullName']) ?></td></tr>
<tr><th>Телефон</th><td><?= v($farmer['Phone']) ?></td></tr>
<tr><th>Email</th><td><?= v($farmer['Email']) ?></td></tr>
</table>

<h3>🌱 Ділянки</h3>
<table>
<tr><th>Назва</th><th>Код</th><th>Площа</th><th>Культура</th><th>Тариф</th></tr>
<?php
$res = $mysqli->query("SELECT * FROM Plots WHERE FarmerID = $farmerID");
if ($res->num_rows === 0):
?>
<tr><td colspan="5">-</td></tr>
<?php else:
while ($r = $res->fetch_assoc()): ?>
<tr>
<td><?= v($r['PlotName']) ?></td>
<td><?= v($r['PlotCode']) ?></td>
<td><?= v($r['Area']) ?></td>
<td><?= v($r['Crop']) ?></td>
<td><?= v($r['Tariff']) ?></td>
</tr>
<?php endwhile; endif; ?>
</table>

<h3>💰 Нарахування</h3>
<table>
<tr><th>Тип</th><th>Сума</th><th>Дата</th></tr>
<?php
$res = $mysqli->query("
    SELECT a.*
    FROM Accruals a
    JOIN Plots p ON a.PlotID = p.PlotID
    WHERE p.FarmerID = $farmerID
");
if ($res->num_rows === 0): ?>
<tr><td colspan="3">-</td></tr>
<?php else:
while ($r = $res->fetch_assoc()): ?>
<tr>
<td><?= v($r['AccrualType']) ?></td>
<td><?= v($r['Amount']) ?></td>
<td><?= v($r['DateAccrued']) ?></td>
</tr>
<?php endwhile; endif; ?>
</table>

<h3>💳 Платежі</h3>
<table>
<tr><th>Тип</th><th>Сума</th><th>Дата</th><th>Коментар</th></tr>
<?php
$res = $mysqli->query("SELECT * FROM Payments WHERE FarmerID = $farmerID");
if ($res->num_rows === 0): ?>
<tr><td colspan="4">-</td></tr>
<?php else:
while ($r = $res->fetch_assoc()): ?>
<tr>
<td><?= v($r['PaymentType']) ?></td>
<td><?= v($r['Amount']) ?></td>
<td><?= v($r['PaymentDate']) ?></td>
<td><?= v($r['Comment']) ?></td>
</tr>
<?php endwhile; endif; ?>
</table>

<h3>📄 Договори</h3>
<table>
<tr><th>Тип</th><th>Період</th><th>Сума</th></tr>
<?php
$res = $mysqli->query("SELECT * FROM Contracts WHERE FarmerID = $farmerID");
if ($res->num_rows === 0): ?>
<tr><td colspan="3">-</td></tr>
<?php else:
while ($r = $res->fetch_assoc()): ?>
<tr>
<td><?= v($r['ContractType']) ?></td>
<td><?= v($r['StartDate']) ?> — <?= v($r['EndDate']) ?></td>
<td><?= v($r['Amount']) ?></td>
</tr>
<?php endwhile; endif; ?>
</table>

<h3>🚜 Техніка</h3>
<table>
<tr><th>Назва</th><th>Модель</th><th>Статус</th></tr>
<?php
$res = $mysqli->query("SELECT * FROM Equipment WHERE AssignedTo = $farmerID");
if ($res->num_rows === 0): ?>
<tr><td colspan="3">-</td></tr>
<?php else:
while ($r = $res->fetch_assoc()): ?>
<tr>
<td><?= v($r['Name']) ?></td>
<td><?= v($r['Model']) ?></td>
<td><?= v($r['Status']) ?></td>
</tr>
<?php endwhile; endif; ?>
</table>

<h3>🌾 Врожай</h3>
<table>
<tr><th>Культура</th><th>Кількість</th><th>Дата</th></tr>
<?php
$res = $mysqli->query("
    SELECT h.*
    FROM Harvests h
    JOIN Plots p ON h.PlotID = p.PlotID
    WHERE p.FarmerID = $farmerID
");
if ($res->num_rows === 0): ?>
<tr><td colspan="3">-</td></tr>
<?php else:
while ($r = $res->fetch_assoc()): ?>
<tr>
<td><?= v($r['Crop']) ?></td>
<td><?= v($r['Quantity']) ?></td>
<td><?= v($r['HarvestDate']) ?></td>
</tr>
<?php endwhile; endif; ?>
</table>

<?php endif; ?>

</body>
</html>

<?php $mysqli->close(); ?>
