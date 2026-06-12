<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login_form.php'); exit; }
if (!in_array($_SESSION['role'], ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}
require 'db_connect.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: harvests_list.php'); exit; }

$plots = [];
$res = $mysqli->query("SELECT PlotID, PlotName FROM Plots ORDER BY PlotName");
if ($res) while($r = $res->fetch_assoc()) $plots[] = $r;

$stmt = $mysqli->prepare("SELECT HarvestID, PlotID, Crop, Quantity, HarvestDate FROM Harvests WHERE HarvestID = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$harvest = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$harvest) { echo "<p>Запис врожаю не знайдено.</p>"; exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plotId = intval($_POST['plot'] ?? 0);
    $crop = trim($_POST['crop'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $hdate = trim($_POST['date'] ?? '');

    if ($plotId <= 0) $errors[] = "Виберіть ділянку.";
    if ($crop === '') $errors[] = "Вкажіть культуру.";
    if ($hdate === '') $errors[] = "Вкажіть дату збору.";
    if ($quantity === '' || !is_numeric($quantity)) $errors[] = "Кількість має бути числом.";

    if (empty($errors)) {
        $stmt2 = $mysqli->prepare("UPDATE Harvests SET PlotID=?, Crop=?, Quantity=?, HarvestDate=? WHERE HarvestID=?");
        $stmt2->bind_param('isdsi', $plotId, $crop, $quantity, $hdate, $id);
        if ($stmt2->execute()) {
            $stmt2->close();
            header('Location: harvests_list.php');
            exit;
        } else $errors[] = $stmt2->error;
        $stmt2->close();
    }

    $harvest['PlotID'] = $plotId;
    $harvest['Crop'] = $crop;
    $harvest['Quantity'] = $quantity;
    $harvest['HarvestDate'] = $hdate;
}

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Редагувати врожай</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
.gen-form input, .gen-form select, .gen-form textarea { width:100%; padding:8px; border-radius:8px; border:1px solid #ccc; margin-bottom:10px; }
.gen-form label { display:block; font-weight:600; margin-bottom:4px; }
.gen-form label {
    display: block;
    font-weight: 600;
    margin-bottom: 4px;
    color: #000; /* Чорний колір для тексту */
}

</style>
</head>
<body>
<div class="container">
    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Редагувати врожай (ID <?= htmlspecialchars($harvest['HarvestID']) ?>)</h2>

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
                    <option value="<?= $p['PlotID'] ?>" <?= intval($harvest['PlotID'])===intval($p['PlotID'])?'selected':'' ?>>
                        <?= htmlspecialchars($p['PlotName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Культура:</label>
            <input type="text" name="crop" value="<?= htmlspecialchars($harvest['Crop']) ?>" required>
        </div>

        <div>
            <label>Кількість:</label>
            <input type="number" step="0.01" name="quantity" value="<?= htmlspecialchars($harvest['Quantity']) ?>" required>
        </div>

        <div>
            <label>Дата збору:</label>
            <input type="date" name="date" value="<?= htmlspecialchars($harvest['HarvestDate']) ?>" required>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Зберегти</button>
            <a href="harvests_list.php" class="btn btn-secondary" style="text-decoration:none;">Скасувати</a>
        </div>
    </form>
</div>

<script>
(function(){
    var darkToggleId = <?= json_encode($darkToggleId) ?>;
    function $id(id){ return document.getElementById(id); }
    document.addEventListener('DOMContentLoaded', function(){
        var btn = $id(darkToggleId);
        function update(){ btn.textContent = document.body.classList.contains('dark-mode') ? 'Світлий режим' : 'Темний режим'; }
        if(localStorage.getItem('dark-mode')==='enabled') document.body.classList.add('dark-mode');
        update();
        btn.addEventListener('click', function(e){ e.preventDefault(); document.body.classList.toggle('dark-mode'); localStorage.setItem('dark-mode', document.body.classList.contains('dark-mode')?'enabled':'disabled'); update(); });
    });
})();
</script>
</body>
</html>
