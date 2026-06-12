<?php
session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Тільки адміністратор може видаляти записи.";
    exit;
}
require 'db_connect.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) header('Location: harvests_list.php');

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $stmt = $mysqli->prepare("DELETE FROM Harvests WHERE HarvestID=?");
    $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close();
    header('Location: harvests_list.php'); exit;
}

$stmt = $mysqli->prepare("SELECT h.HarvestID, h.PlotID, h.Crop, h.Quantity, h.HarvestDate, p.PlotName FROM Harvests h LEFT JOIN Plots p ON h.PlotID=p.PlotID WHERE h.HarvestID=?");
$stmt->bind_param('i',$id); $stmt->execute();
$rec = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$rec) { echo "Запис врожаю не знайдено."; exit; }

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Підтвердження видалення врожаю</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
table.confirm { width:100%; border-collapse:collapse; margin-bottom:12px; }
table.confirm th { text-align:left; padding:8px; border-bottom:1px solid #eee; width:180px; }
table.confirm td { padding:8px; }
</style>
</head>
<body>
<div class="container">
    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>
    <h2>Підтвердження видалення врожаю</h2>

    <table class="confirm">
        <tr><th>ID</th><td><?= $rec['HarvestID'] ?></td></tr>
        <tr><th>Ділянка</th><td><?= htmlspecialchars($rec['PlotName'] ?? $rec['PlotID']) ?> (ID <?= $rec['PlotID'] ?>)</td></tr>
        <tr><th>Культура</th><td><?= htmlspecialchars($rec['Crop']) ?></td></tr>
        <tr><th>Кількість</th><td><?= htmlspecialchars($rec['Quantity']) ?></td></tr>
        <tr><th>Дата</th><td><?= htmlspecialchars($rec['HarvestDate']) ?></td></tr>
    </table>

    <form method="post" style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-danger">Видалити</button>
        <a href="harvests_list.php" class="btn btn-secondary" style="text-decoration:none;">Скасувати</a>
    </form>
</div>

<script>
(function(){
    var darkToggleId = <?= json_encode($darkToggleId) ?>;
    var btn=document.getElementById(darkToggleId);
    function update(){ btn.textContent=document.body.classList.contains('dark-mode')?'Світлий режим':'Темний режим'; }
    if(localStorage.getItem('dark-mode')==='enabled') document.body.classList.add('dark-mode'); update();
    btn.addEventListener('click',function(e){ e.preventDefault(); document.body.classList.toggle('dark-mode'); localStorage.setItem('dark-mode',document.body.classList.contains('dark-mode')?'enabled':'disabled'); update(); });
})();
</script>
</body>
</html>
