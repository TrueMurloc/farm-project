<?php
session_start();
require 'db_connect.php';
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Тільки адміністратор може видаляти записи.";
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: equipment_list.php'); exit; }

$stmt = $mysqli->prepare(
    "SELECT e.EquipmentID, e.Name, e.Model, e.Status, e.AssignedTo, f.FullName AS AssignedName
     FROM Equipment e
     LEFT JOIN Farmers f ON e.AssignedTo = f.FarmerID
     WHERE e.EquipmentID=?"
);
$stmt->bind_param('i',$id);
$stmt->execute();
$eq = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$eq) { echo "Техніка не знайдена."; exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $mysqli->prepare("DELETE FROM Equipment WHERE EquipmentID=?");
    $del->bind_param('i',$id);
    if (!$del->execute()) $err = $del->error;
    else { $del->close(); header('Location: equipment_list.php'); exit; }
}
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Підтвердження видалення техніки</title>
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

    <h2>Підтвердження видалення техніки</h2>

    <?php if (!empty($err)): ?>
        <div style="color:#c00;margin-bottom:10px;"><strong><?= htmlspecialchars($err) ?></strong></div>
    <?php endif; ?>

    <table class="confirm">
      <tr><th>ID</th><td><?= $eq['EquipmentID'] ?></td></tr>
      <tr><th>Назва</th><td><?= htmlspecialchars($eq['Name']) ?></td></tr>
      <tr><th>Модель</th><td><?= htmlspecialchars($eq['Model']) ?></td></tr>
      <tr><th>Статус</th><td><?= htmlspecialchars($eq['Status']) ?></td></tr>
      <tr><th>Відповідальний</th><td><?= htmlspecialchars($eq['AssignedName'] ?? ($eq['AssignedTo'] ?? '—')) ?></td></tr>
    </table>

    <form method="post" style="display:flex;gap:12px;">
        <button type="submit" class="btn btn-danger" style="padding:8px 12px;">Видалити</button>
        <a href="equipment_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">Скасувати</a>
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
        btn.addEventListener('click', function(e){ e.preventDefault();
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('dark-mode', document.body.classList.contains('dark-mode')?'enabled':'disabled');
            updateButtonText();
        });
        new MutationObserver(updateButtonText).observe(document.body, { attributes:true, attributeFilter:['class'] });
    });
})();
</script>
</body>
</html>
