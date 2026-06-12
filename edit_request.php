<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login_form.php'); exit; }
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

require 'db_connect.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: requests_list.php'); exit; }

$plots = [];
$r = $mysqli->query("SELECT PlotID, PlotName FROM Plots ORDER BY PlotName");
if ($r) while($x = $r->fetch_assoc()) $plots[] = $x;

$stmt = $mysqli->prepare("SELECT PlotID, Description, Status, RequestDate, Executor FROM Requests WHERE RequestID=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) { echo "Заявку не знайдено."; exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plotId = intval($_POST['plot'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? 'new');
    $executor = trim($_POST['executor'] ?? '');
    $requestDate = trim($_POST['request_date'] ?? date('Y-m-d'));

    if ($plotId <= 0) $errors[] = "Виберіть ділянку.";
    if ($description === '') $errors[] = "Опис обов'язковий.";

    if (empty($errors)) {
        $stmt2 = $mysqli->prepare("UPDATE Requests SET PlotID=?, Description=?, Status=?, RequestDate=?, Executor=? WHERE RequestID=?");
        $stmt2->bind_param('issssi', $plotId, $description, $status, $requestDate, $executor, $id);
        if (!$stmt2->execute()) $errors[] = $stmt2->error;
        $stmt2->close();
        if (empty($errors)) { header('Location: requests_list.php'); exit; }
    }

    $req['PlotID'] = $plotId;
    $req['Description'] = $description;
    $req['Status'] = $status;
    $req['Executor'] = $executor;
    $req['RequestDate'] = $requestDate;
}

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Редагувати заявку</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
      .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
      .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
      body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
      .gen-form div { margin-bottom:12px; }
      .gen-form label { display:block; font-weight:600; color:#000; margin-bottom:4px; }
      .gen-form input, .gen-form select, .gen-form textarea { width:100%; padding:8px; border-radius:8px; border:1px solid #ccc; }
      .gen-form .btn { padding:8px 12px; text-decoration:none; display:inline-block; line-height:24px; border-radius:6px; border:none; cursor:pointer; }
      .btn-primary { background:#28a745; color:#fff; }
      .btn-secondary { background:#ccc; color:#000; }
    </style>
</head>
<body>
<div class="container">
    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Редагувати заявку (ID <?= $id ?>)</h2>

    <?php if (!empty($errors)): ?>
        <div style="color:#c00; margin-bottom:10px;">
            <ul><?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">
        <div>
            <label>Ділянка:</label>
            <select name="plot" required>
                <option value="0">-- вибрати --</option>
                <?php foreach($plots as $p): ?>
                    <option value="<?= $p['PlotID'] ?>" <?= (intval($req['PlotID'])==$p['PlotID'])?'selected':'' ?>><?= htmlspecialchars($p['PlotName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Опис:</label>
            <textarea name="description" rows="6" required><?= htmlspecialchars($req['Description']) ?></textarea>
        </div>

        <div>
            <label>Виконавець:</label>
            <input type="text" name="executor" value="<?= htmlspecialchars($req['Executor']) ?>">
        </div>

        <div>
            <label>Статус:</label>
            <select name="status">
                <option value="new" <?= ($req['Status']=='new')?'selected':'' ?>>new</option>
                <option value="in_progress" <?= ($req['Status']=='in_progress')?'selected':'' ?>>in_progress</option>
                <option value="done" <?= ($req['Status']=='done')?'selected':'' ?>>done</option>
            </select>
        </div>

        <div>
            <label>Дата:</label>
            <input type="date" name="request_date" value="<?= htmlspecialchars($req['RequestDate']) ?>">
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Зберегти</button>
            <a href="requests_list.php" class="btn btn-secondary">Скасувати</a>
        </div>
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
