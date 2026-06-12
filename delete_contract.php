<?php
// delete_contract.php
session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
  http_response_code(403);
  echo "Тільки адміністратор може видаляти записи.";
  exit;
}
require 'db_connect.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: contracts_list.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $mysqli->prepare("DELETE FROM Contracts WHERE ContractID = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    header('Location: contracts_list.php');
    exit;
}

$stmt = $mysqli->prepare(
    "SELECT c.ContractID, c.FarmerID, f.FullName, c.ContractType, c.StartDate, c.EndDate, c.Amount
     FROM Contracts c
     LEFT JOIN Farmers f ON c.FarmerID = f.FarmerID
     WHERE c.ContractID = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$rec = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$rec) { echo "Договір не знайдено."; exit; }
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Підтвердження видалення договору</title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/general_style.css">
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
        <button id="darkToggle" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Підтвердження видалення договору</h2>

    <table class="confirm">
      <tr><th>ID</th><td><?= $rec['ContractID'] ?></td></tr>
      <tr><th>Фермер</th><td><?= htmlspecialchars($rec['FullName'] ?? '—') ?> (ID <?= $rec['FarmerID'] ?>)</td></tr>
      <tr><th>Тип</th><td><?= htmlspecialchars($rec['ContractType']) ?></td></tr>
      <tr><th>Початок</th><td><?= htmlspecialchars($rec['StartDate']) ?></td></tr>
      <tr><th>Кінець</th><td><?= htmlspecialchars($rec['EndDate']) ?></td></tr>
      <tr><th>Сума</th><td><?= htmlspecialchars($rec['Amount']) ?></td></tr>
    </table>

    <form method="post" style="display:flex;gap:12px;">
      <button type="submit" class="btn btn-danger" style="padding:8px 12px;">Видалити</button>
      <a href="contracts_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">Скасувати</a>
    </form>
</div>

<script>
(function(){
    function updateButtonText() {
        var dark = (localStorage.getItem('dark-mode') === 'enabled');
        document.getElementById('darkToggle').textContent = dark ? 'Світлий режим' : 'Темний режим';
    }

    if (localStorage.getItem('dark-mode') === 'enabled') {
        document.body.classList.add('dark-mode');
    }

    updateButtonText();

    document.getElementById('darkToggle').addEventListener('click', function(e) {
        e.preventDefault();
        document.body.classList.toggle('dark-mode');
        if (document.body.classList.contains('dark-mode')) {
            localStorage.setItem('dark-mode', 'enabled');
        } else {
            localStorage.setItem('dark-mode', 'disabled');
        }
        updateButtonText();
    });
})();
</script>
</body>
</html>
