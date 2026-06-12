<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

require 'db_connect.php';

// Отримуємо список ділянок
$plots = [];
$r = $mysqli->query("SELECT PlotID, PlotName FROM Plots ORDER BY PlotName");
if ($r) while($x = $r->fetch_assoc()) $plots[] = $x;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plotId = intval($_POST['plot'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $executor = trim($_POST['executor'] ?? '');
    $status = 'new';
    $requestDate = trim($_POST['request_date'] ?? date('Y-m-d'));

    if ($plotId <= 0) $errors[] = "Виберіть ділянку.";
    if ($description === '') $errors[] = "Опишіть проблему.";

    if (empty($errors)) {
        $stmt = $mysqli->prepare("INSERT INTO Requests (PlotID, Description, Status, RequestDate, Executor) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            $errors[] = $mysqli->error;
        } else {
            $stmt->bind_param('issss', $plotId, $description, $status, $requestDate, $executor);
            if (!$stmt->execute()) $errors[] = $stmt->error;
            $stmt->close();
        }

        if (empty($errors)) {
            header('Location: requests_list.php');
            exit;
        }
    }
}

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Додати заявку</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.container { max-width:600px; margin:20px auto; }
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
.gen-form label { font-weight:600; color:#000; display:block; margin-bottom:4px; }
.gen-form input, .gen-form select, .gen-form textarea { width:100%; padding:8px; border-radius:8px; border:1px solid #ccc; margin-bottom:10px; }
.gen-form button { padding:8px 12px; border:none; border-radius:6px; cursor:pointer; }
.btn-primary { background:#28a745; color:#fff; }
.btn-secondary { background:#ccc; color:#000; text-decoration:none; display:inline-block; line-height:24px; text-align:center; }
</style>
</head>
<body>
<div class="container">
    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Додати заявку на роботу</h2>

    <?php if (!empty($errors)): ?>
        <div style="color:#c00; margin-bottom:10px;">
            <ul><?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">
        <label>Ділянка:</label>
        <select name="plot" required>
            <option value="0">-- вибрати --</option>
            <?php foreach($plots as $p): ?>
                <option value="<?= $p['PlotID'] ?>" <?= (isset($_POST['plot']) && intval($_POST['plot'])==$p['PlotID'])?'selected':'' ?>>
                    <?= htmlspecialchars($p['PlotName']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Опис:</label>
        <textarea name="description" rows="6" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>

        <label>Виконавець (опціонально):</label>
        <input type="text" name="executor" value="<?= htmlspecialchars($_POST['executor'] ?? '') ?>">

        <label>Дата:</label>
        <input type="date" name="request_date" value="<?= htmlspecialchars($_POST['request_date'] ?? date('Y-m-d')) ?>">

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Додати</button>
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
        function updateButtonText(){
            btn.textContent = (document.body.classList.contains('dark-mode')) ? 'Світлий режим' : 'Темний режим';
        }
        if(localStorage.getItem('dark-mode')==='enabled') document.body.classList.add('dark-mode');
        updateButtonText();
        btn.addEventListener('click', function(e){
            e.preventDefault();
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('dark-mode', document.body.classList.contains('dark-mode') ? 'enabled' : 'disabled');
            updateButtonText();
        });
    });
})();
</script>
</body>
</html>
