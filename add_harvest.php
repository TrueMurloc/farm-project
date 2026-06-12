<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}
require 'db_connect.php';

$plots = [];
$res = $mysqli->query("SELECT PlotID, PlotName FROM Plots ORDER BY PlotName");
while ($r = $res->fetch_assoc()) $plots[] = $r;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plotId = intval($_POST['plot'] ?? 0);
    $crop = trim($_POST['crop'] ?? '');
    $qty = trim($_POST['quantity'] ?? '');
    $date = $_POST['date'] ?? '';
    
    if ($plotId <= 0) $errors[] = "Виберіть ділянку.";
    if ($crop === '') $errors[] = "Вкажіть культуру.";
    if ($date === '') $errors[] = "Вкажіть дату.";
    if ($qty === '' || !is_numeric($qty)) $errors[] = "Кількість має бути числом.";
    
    if (empty($errors)) {
        $stmt = $mysqli->prepare("INSERT INTO Harvests (PlotID,Crop,Quantity,HarvestDate) VALUES (?,?,?,?)");
        $stmt->bind_param('isds', $plotId, $crop, $qty, $date);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: harvests_list.php');
            exit;
        } else {
            $errors[] = $stmt->error;
        }
        $stmt->close();
    }
}

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Додати врожай</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.top-actions { 
    display: flex; 
    justify-content: flex-end; 
    gap: 10px; 
    margin-bottom: 10px; 
}
.dark-btn { 
    padding: 6px 10px; 
    border-radius: 8px; 
    border: 1px solid #ccc; 
    background: #fff; 
    cursor: pointer; 
}
body.dark-mode .dark-btn { 
    background: #444; 
    color: #fff; 
    border-color: #555; 
}
.gen-form input, .gen-form select, .gen-form textarea { 
    width: 100%; 
    padding: 8px; 
    border-radius: 8px; 
    border: 1px solid #ccc; 
    margin-bottom: 10px; 
}
.gen-form label { 
    display: block; 
    font-weight: 600; 
    margin-bottom: 4px; 
}
.gen-form .form-group {
    margin-bottom: 10px;
}
.gen-form .form-group label {
    font-weight: normal;
}

.gen-form label {
    display: block;
    font-weight: 600;
    margin-bottom: 4px;
    color: #000; /* Чорний колір для тексту */
}


.small {
    font-size: 12px;
    color: #666;
}
</style>
</head>
<body>
<div class="container">
    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>
    <h2>Додати врожай</h2>

    <?php if (!empty($errors)): ?>
        <div style="color:#c00;margin-bottom:10px;">
            <ul><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">

        <div class="form-group">
            <label>Ділянка:</label>
            <select name="plot" required>
                <option value="0">-- вибрати --</option>
                <?php foreach ($plots as $p): ?>
                    <option value="<?= $p['PlotID'] ?>"><?= htmlspecialchars($p['PlotName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Культура:</label>
            <input type="text" name="crop" required>
        </div>

        <div class="form-group">
            <label>Кількість:</label>
            <input type="number" step="0.01" name="quantity" required>
        </div>

        <div class="form-group">
            <label>Дата:</label>
            <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Додати</button>
            <a href="harvests_list.php" class="btn btn-secondary" style="text-decoration:none;">Скасувати</a>
        </div>
    </form>
</div>

<script>
(function(){
    var darkToggleId = <?= json_encode($darkToggleId) ?>;
    var btn = document.getElementById(darkToggleId);
    function update(){
        btn.textContent = document.body.classList.contains('dark-mode') ? 'Світлий режим' : 'Темний режим';
    }
    if (localStorage.getItem('dark-mode') === 'enabled') document.body.classList.add('dark-mode');
    update();
    btn.addEventListener('click', function(e){
        e.preventDefault();
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('dark-mode', document.body.classList.contains('dark-mode') ? 'enabled' : 'disabled');
        update();
    });
})();
</script>
</body>
</html>
