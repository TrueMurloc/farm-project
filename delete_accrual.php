<?php
session_start();
require 'db_connect.php';

if (($_SESSION['role'] ?? '') !== 'admin') { http_response_code(403); echo "Тільки адміністратор може видаляти записи."; exit; }

$id = intval($_GET['id'] ?? 0);
if ($id<=0) { header('Location: accruals_list.php'); exit; }

// Отримати дані
$stmt = $mysqli->prepare("SELECT a.AccrualID, a.PlotID, a.AccrualType, a.Amount, a.DateAccrued, p.PlotName FROM Accruals a LEFT JOIN Plots p ON a.PlotID=p.PlotID WHERE a.AccrualID=?");
$stmt->bind_param('i',$id);
$stmt->execute();
$ac = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$ac) { echo "Нарахування не знайдено."; exit; }

$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $stmt = $mysqli->prepare("DELETE FROM Accruals WHERE AccrualID=?");
    $stmt->bind_param('i',$id);
    if ($stmt->execute()) { header('Location: accruals_list.php'); exit; }
    else $err="Помилка видалення: ".$stmt->error;
    $stmt->close();
}

// Темний режим
$darkToggleId = 'darkToggle_'.bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Видалення нарахування</title>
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

  <h2>Підтвердження видалення нарахування</h2>

  <?php if($err): ?><div style="color:#c00;margin-bottom:10px;"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <table class="confirm">
    <tr><th>ID</th><td><?= $ac['AccrualID'] ?></td></tr>
    <tr><th>Ділянка</th><td><?= htmlspecialchars($ac['PlotID']) ?> — <?= htmlspecialchars($ac['PlotName']) ?></td></tr>
    <tr><th>Тип</th><td><?= htmlspecialchars($ac['AccrualType']) ?></td></tr>
    <tr><th>Сума</th><td><?= htmlspecialchars($ac['Amount']) ?></td></tr>
    <tr><th>Дата</th><td><?= htmlspecialchars($ac['DateAccrued']) ?></td></tr>
  </table>

  <form method="post" style="display:flex;gap:10px;">
    <button type="submit" class="btn btn-danger" style="padding:8px 12px;">Видалити</button>
    <a href="accruals_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;">Скасувати</a>
  </form>
</div>

<script>
(function(){
    var darkToggleId = <?= json_encode($darkToggleId) ?>;
    var btn = document.getElementById(darkToggleId);
    function updateText(){ btn.textContent = document.body.classList.contains('dark-mode')?'Світлий режим':'Темний режим'; }
    if(localStorage.getItem('dark-mode')==='enabled') document.body.classList.add('dark-mode');
    updateText();
    btn.addEventListener('click', function(){ document.body.classList.toggle('dark-mode'); localStorage.setItem('dark-mode', document.body.classList.contains('dark-mode')?'enabled':'disabled'); updateText(); });
})();
</script>
</body>
</html>
