<?php
// delete_maintenance.php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

// Перевірка - авторизований та адмін
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Тільки адміністратор може видаляти записи.";
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: equipment_maintenance_list.php');
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $mysqli->prepare("DELETE FROM EquipmentMaintenance WHERE MaintenanceID = ?");
    if (!$del) {
        $err = "DB error: " . htmlspecialchars($mysqli->error);
    } else {
        $del->bind_param('i', $id);
        if (!$del->execute()) $err = "Помилка видалення: " . htmlspecialchars($del->error);
        else { $del->close(); header('Location: equipment_maintenance_list.php'); exit; }
        $del->close();
    }
}

// Отримати дані
$stmt = $mysqli->prepare(
    "SELECT m.MaintenanceID, m.EquipmentID, e.Name AS EquipmentName, e.Model AS EquipmentModel,
            m.Date, m.Description, m.Cost
     FROM EquipmentMaintenance m
     LEFT JOIN Equipment e ON m.EquipmentID = e.EquipmentID
     WHERE m.MaintenanceID = ?"
);
if (!$stmt) die("DB error: " . htmlspecialchars($mysqli->error));
$stmt->bind_param('i', $id);
$stmt->execute();
$m = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$m) {
    echo "Запис не знайдено.";
    exit;
}

// Темний режим
$darkToggleId = 'darkToggle_DelMaint_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Підтвердження видалення запису ТО</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
  .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
  .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
  body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

  table.confirm th,
  table.confirm td {
      color:#000;
  }

  table.confirm {
      width:100%; border-collapse:collapse; margin-bottom:12px;
  }
  table.confirm th {
      text-align:left; padding:8px; border-bottom:1px solid #eee; width:180px; font-weight:600;
  }
  table.confirm td {
      padding:8px;
  }
</style>
</head>
<body>
<div class="container">

<div class="top-actions">
    <button id="<?= $darkToggleId ?>" class="dark-btn">Темний режим</button>
</div>

<h2>Підтвердження видалення сервісного запису</h2>



<?php if ($err): ?>
<div style="color:#c00;margin-bottom:10px;"><strong><?= htmlspecialchars($err) ?></strong></div>
<?php endif; ?>

<table class="confirm">
  <tr><th>ID</th><td><?= $m['MaintenanceID'] ?></td></tr>
  <tr><th>Техніка</th><td><?= htmlspecialchars($m['EquipmentName'] ?? $m['EquipmentID']) ?></td></tr>
  <tr><th>Модель</th><td><?= htmlspecialchars($m['EquipmentModel'] ?? '—') ?></td></tr>
  <tr><th>Дата</th><td><?= htmlspecialchars($m['Date']) ?></td></tr>
  <tr><th>Опис</th><td><?= nl2br(htmlspecialchars($m['Description'])) ?></td></tr>
  <tr><th>Вартість</th><td><?= htmlspecialchars($m['Cost']) ?></td></tr>
</table>

<form method="post" style="display:flex;gap:12px;">
    <button type="submit" class="btn btn-danger">Видалити</button>
    <a href="equipment_maintenance_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;">Скасувати</a>
</form>

</div>

<script>
(function(){
    var btn = document.getElementById(<?= json_encode($darkToggleId) ?>);

    function updateText(){
        btn.textContent = (localStorage.getItem('dark-mode') === 'enabled')
                          ? 'Світлий режим' : 'Темний режим';
    }

    if (localStorage.getItem('dark-mode') === 'enabled')
        document.body.classList.add('dark-mode');

    updateText();

    btn.addEventListener('click', function(){
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('dark-mode',
            document.body.classList.contains('dark-mode') ? 'enabled' : 'disabled'
        );
        updateText();
    });
})();
</script>

</body>
</html>
