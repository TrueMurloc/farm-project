<?php
session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403); echo "Тільки адміністратор може видаляти записи."; exit;
}
require 'db_connect.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: payments_list.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $mysqli->prepare("DELETE FROM Payments WHERE PaymentID = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    header('Location: payments_list.php'); exit;
}

$stmt = $mysqli->prepare("SELECT p.PaymentID, p.PlotID, p.FarmerID, p.PaymentDate, p.Amount, p.PaymentType, p.Status, p.Comment,
                                 pl.PlotName, f.FullName
                          FROM Payments p
                          LEFT JOIN Plots pl ON p.PlotID = pl.PlotID
                          LEFT JOIN Farmers f ON p.FarmerID = f.FarmerID
                          WHERE p.PaymentID = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$payment) { echo "Платіж не знайдено."; exit; }

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Підтвердження видалення платежу</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

table.confirm { width:100%; border-collapse:collapse; margin-bottom:12px; }
table.confirm th { text-align:left; padding:8px; border-bottom:1px solid #eee; width:180px; }
table.confirm td { padding:8px; }

.btn { padding:8px 12px; border-radius:6px; border:none; cursor:pointer; }
.btn-danger { background:#c00; color:#fff; }
.btn-secondary { background:#ccc; color:#000; text-decoration:none; display:inline-block; line-height:24px; text-align:center; border-radius:6px; }
</style>
</head>
<body>
<div class="container">

    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Підтвердження видалення платежу</h2>

    <table class="confirm">
      <tr><th>ID</th><td><?= $payment['PaymentID'] ?></td></tr>
      <tr><th>Ділянка</th><td><?= htmlspecialchars($payment['PlotName']) ?> (ID <?= $payment['PlotID'] ?>)</td></tr>
      <tr><th>Фермер</th><td><?= htmlspecialchars($payment['FullName']) ?> (ID <?= $payment['FarmerID'] ?>)</td></tr>
      <tr><th>Дата</th><td><?= htmlspecialchars($payment['PaymentDate']) ?></td></tr>
      <tr><th>Сума</th><td><?= htmlspecialchars($payment['Amount']) ?></td></tr>
      <tr><th>Тип</th><td><?= htmlspecialchars($payment['PaymentType']) ?></td></tr>
      <tr><th>Статус</th><td><?= htmlspecialchars($payment['Status']) ?></td></tr>
      <tr><th>Коментар</th><td><?= nl2br(htmlspecialchars($payment['Comment'])) ?></td></tr>
    </table>

    <form method="post" style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-danger">Видалити</button>
        <a href="payments_list.php" class="btn btn-secondary">Скасувати</a>
    </form>
</div>

<script>
(function(){
    var darkToggleId = <?= json_encode($darkToggleId) ?>;
    function $id(id){ return document.getElementById(id); }
    document.addEventListener('DOMContentLoaded', function(){
        var btn = $id(darkToggleId);
        if (!btn) return;
        function updateButtonText(){ btn.textContent = (localStorage.getItem('dark-mode')==='enabled')?'Світлий режим':'Темний режим'; }
        if (localStorage.getItem('dark-mode')==='enabled') document.body.classList.add('dark-mode');
        updateButtonText();
        btn.addEventListener('click', function(e){ e.preventDefault(); document.body.classList.toggle('dark-mode'); localStorage.setItem('dark-mode',document.body.classList.contains('dark-mode')?'enabled':'disabled'); updateButtonText(); });
    });
})();
</script>
</body>
</html>
