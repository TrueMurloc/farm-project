<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: equipment_list.php'); exit; }

// Отримати список фермерів
$farmers = [];
$resf = $mysqli->query("SELECT FarmerID, FullName FROM Farmers ORDER BY FullName");
while($row = $resf->fetch_assoc()) $farmers[] = $row;

// Отримати дані техніки
$stmt = $mysqli->prepare("SELECT EquipmentID, Name, Model, Status, AssignedTo FROM Equipment WHERE EquipmentID = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$equipment = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$equipment) { echo "Техніка не знайдена."; exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $assigned = intval($_POST['assigned'] ?? 0);
    $assigned = $assigned > 0 ? $assigned : null;

    if ($name === '') $errors[] = "Вкажіть назву техніки.";

    if (empty($errors)) {
        $stmt = $mysqli->prepare("UPDATE Equipment SET Name=?, Model=?, Status=?, AssignedTo=? WHERE EquipmentID=?");
        $stmt->bind_param('sssii', $name, $model, $status, $assigned, $id);
        if (!$stmt->execute()) $errors[] = $stmt->error;
        else { $stmt->close(); header('Location: equipment_list.php'); exit; }
    }

    // оновити дані для повторного відображення при помилці
    $equipment['Name'] = $name;
    $equipment['Model'] = $model;
    $equipment['Status'] = $status;
    $equipment['AssignedTo'] = $assigned;
}

// Темний режим
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Редагувати техніку</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
</style>
</head>
<body>
<div class="container">
    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Редагувати техніку</h2>

    <?php if (!empty($errors)): ?>
        <div style="color:#c00; margin-bottom:10px;">
            <?php foreach($errors as $e) echo "<strong>".htmlspecialchars($e)."</strong><br>"; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">
        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Назва:</label>
            <input type="text" name="name" required
                   value="<?= htmlspecialchars($equipment['Name']) ?>"
                   style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Модель:</label>
            <input type="text" name="model"
                   value="<?= htmlspecialchars($equipment['Model']) ?>"
                   style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Статус:</label>
            <select name="status" style="padding:6px;border-radius:6px;border:1px solid #ccc;">
                <option value="active" <?= $equipment['Status']=='active'?'selected':'' ?>>active</option>
                <option value="repair" <?= $equipment['Status']=='repair'?'selected':'' ?>>repair</option>
                <option value="broken" <?= $equipment['Status']=='broken'?'selected':'' ?>>broken</option>
            </select>
        </div>

        <div style="margin-bottom:12px;">
            <label style="display:block;font-weight:600;color:#000;">Відповідальний (фермер):</label>
            <select name="assigned" style="padding:6px;border-radius:6px;border:1px solid #ccc;">
                <option value="0">-- не призначено --</option>
                <?php foreach($farmers as $f): ?>
                    <option value="<?= $f['FarmerID'] ?>" <?= intval($equipment['AssignedTo'])===intval($f['FarmerID'])?'selected':'' ?>>
                        <?= htmlspecialchars($f['FullName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Зберегти</button>
            <a href="equipment_list.php" class="btn btn-secondary"
               style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">
               Скасувати
            </a>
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
            btn.textContent = (localStorage.getItem('dark-mode')==='enabled') ? 'Світлий режим' : 'Темний режим';
        }
        if (localStorage.getItem('dark-mode')==='enabled') document.body.classList.add('dark-mode');
        updateButtonText();
        btn.addEventListener('click', function(e){
            e.preventDefault();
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
