<?php
session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Тільки адміністратор може видаляти записи.";
    exit;
}
require 'db_connect.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: requests_list.php'); exit; }

$stmt = $mysqli->prepare("SELECT r.RequestID, r.PlotID, r.Description, r.Status, r.RequestDate, r.Executor, pl.PlotName
                          FROM Requests r LEFT JOIN Plots pl ON r.PlotID = pl.PlotID
                          WHERE r.RequestID = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) { echo "Заявку не знайдено."; exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $mysqli->prepare("DELETE FROM Requests WHERE RequestID=?");
    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) $err = $stmt->error;
    else { $stmt->close(); header('Location: requests_list.php'); exit; }
}

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Підтвердження видалення заявки</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
      .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
      .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
      body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
      table.confirm { width:100%; border-collapse:collapse; margin-bottom:12px; }
      table.confirm th { text-align:left; padding:8px; border-bottom:1px solid #eee; width:180px; }
      table.confirm td { padding:8px; }
      .btn { padding:8px 12px; text-decoration:none; display:inline-block; line-height:24px; border-radius:6px; border:none; cursor:pointer; }
      .btn-danger { background:#c00; color:#fff; }
      .btn-secondary { background:#ccc; color:#000; }
    </style>
</head>
<body>
<div class="container">
    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Підтвердження видалення заявки</h2>

    <?php if (!empty($err)): ?>
        <div style="color:#c00;margin-bottom:10px;"><strong><?= htmlspecialchars($err) ?></strong></div>
    <?php endif; ?>

    <table class="confirm">
      <tr><th>ID</th><td><?= $request['RequestID'] ?></td></tr>
      <tr><th>Ділянка</th><td><?= htmlspecialchars($request['PlotName']) ?> (ID <?= htmlspecialchars($request['PlotID']) ?>)</td></tr>
      <tr><th>Опис</th><td><?= nl2br(htmlspecialchars($request['Description'])) ?></td></tr>
      <tr><th>Статус</th><td><?= htmlspecialchars($request['Status']) ?></td></tr>
      <tr><th>Дата</th><td><?= htmlspecialchars($request['RequestDate']) ?></td></tr>
      <tr><th>Виконавець</th><td><?= htmlspecialchars($request['Executor']) ?></td></tr>
    </table>

    <form method="post" style="display:flex;gap:10px;">
      <button type="submit" class="btn btn-danger">Видалити</button>
      <a href="requests_list.php" class="btn btn-secondary">Скасувати</a>
    </form>
</div>

<script>
(function(){
    var darkToggleId = <?= json_encode($darkToggleId) ?>;
    function $id(id){ return document.getElementById(id); }
    document.addEventListener('DOMContentLoaded', function(){
        var btn = $id(darkToggleId);
        if (!btn) return;
        function updateButtonText(){ btn.textContent = (document.body.classList.contains('dark-mode')) ? 'Світлий режим' : 'Темний режим'; }
        if (localStorage.getItem('dark-mode') === 'enabled') document.body.classList.add('dark-mode');
        updateButtonText();
        btn.addEventListener('click', function(e){ e.preventDefault(); document.body.classList.toggle('dark-mode'); localStorage.setItem('dark-mode', document.body.classList.contains('dark-mode')?'enabled':'disabled'); updateButtonText(); });
        new MutationObserver(updateButtonText).observe(document.body,{ attributes:true, attributeFilter:['class'] });
    });
})();
</script>
</body>
</html>
