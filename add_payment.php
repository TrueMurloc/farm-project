<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login_form.php'); exit; }
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) { http_response_code(403); echo "Недостатньо прав."; exit; }

require 'db_connect.php';

// Списки для селектів
$plots = []; $resP = $mysqli->query("SELECT PlotID, PlotName FROM Plots ORDER BY PlotName");
if ($resP) while($r=$resP->fetch_assoc()) $plots[]=$r;

$farmers = []; $resF = $mysqli->query("SELECT FarmerID, FullName FROM Farmers ORDER BY FullName");
if ($resF) while($r=$resF->fetch_assoc()) $farmers[]=$r;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plotId = intval($_POST['plot'] ?? 0);
    $farmerId = intval($_POST['farmer'] ?? 0);
    $paymentDate = trim($_POST['payment_date'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $paymentType = trim($_POST['payment_type'] ?? '');
    $status = trim($_POST['status'] ?? 'paid');
    $comment = trim($_POST['comment'] ?? '');

    if ($paymentDate === '') $errors[] = "Вкажіть дату.";
    if ($amount === '' || !is_numeric($amount)) $errors[] = "Сума має бути числом.";
    if ($paymentType === '') $errors[] = "Вкажіть тип.";

    if (empty($errors)) {
        $amountVal = round((float)$amount,2);
        $pVal = $plotId > 0 ? $plotId : null;
        $fVal = $farmerId > 0 ? $farmerId : null;

        $stmt = $mysqli->prepare("INSERT INTO Payments (PlotID, FarmerID, PaymentDate, Amount, PaymentType, Status, Comment) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) { $errors[] = "DB error: ".htmlspecialchars($mysqli->error); }
        else {
            $stmt->bind_param('iisdsss', $pVal, $fVal, $paymentDate, $amountVal, $paymentType, $status, $comment);
            if (!$stmt->execute()) $errors[] = "Помилка вставки: " . htmlspecialchars($stmt->error);
            else { $stmt->close(); header('Location: payments_list.php'); exit; }
        }
    }
}

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Додати платіж</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

.gen-form input, .gen-form select, .gen-form textarea { width:100%; padding:8px; border-radius:8px; border:1px solid #ccc; background:#fff; color:#000; }
body.dark-mode .gen-form input, body.dark-mode .gen-form select, body.dark-mode .gen-form textarea { background:#333; color:#fff; border:1px solid #555; }

.gen-form label { display:block; font-weight:600; color:#000; margin-bottom:4px; }
body.dark-mode .gen-form label { color:#fff; }

.btn { padding:8px 12px; border-radius:6px; border:none; cursor:pointer; }
.btn-primary { background:#007bff; color:#fff; }
.btn-secondary { background:#ccc; color:#000; text-decoration:none; display:inline-block; line-height:24px; text-align:center; border-radius:6px; }
.flex-row { display:flex; gap:12px; flex-wrap:wrap; }
.flex-row > div { flex:1; min-width:150px; }
</style>
</head>
<body>
<div class="container">

    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Додати платіж</h2>

    <?php if (!empty($errors)): ?>
        <div style="color:#c00; margin-bottom:10px;">
            <ul><?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Ділянка:</label>
            <select name="plot" style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
                <option value="0">-- без ділянки --</option>
                <?php foreach($plots as $p): ?>
                    <option value="<?= $p['PlotID'] ?>" <?= (($_POST['plot']??0)==$p['PlotID'])?'selected':'' ?>><?= htmlspecialchars($p['PlotName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Фермер:</label>
            <select name="farmer" style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
                <option value="0">-- без фермера --</option>
                <?php foreach($farmers as $f): ?>
                    <option value="<?= $f['FarmerID'] ?>" <?= (($_POST['farmer']??0)==$f['FarmerID'])?'selected':'' ?>><?= htmlspecialchars($f['FullName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="flex-row" style="margin-bottom:10px;">
            <div>
                <label style="display:block;font-weight:600;color:#000;">Дата:</label>
                <input type="date" name="payment_date" value="<?= htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')) ?>" required style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
            </div>
            <div>
                <label style="display:block;font-weight:600;color:#000;">Сума:</label>
                <input type="number" step="0.01" name="amount" value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>" required style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
            </div>
        </div>

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Тип:</label>
            <input type="text" name="payment_type" value="<?= htmlspecialchars($_POST['payment_type'] ?? '') ?>" required style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Статус:</label>
            <select name="status" style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
                <option value="paid" <?= (($_POST['status']??'paid')=='paid')?'selected':'' ?>>Сплачено</option>
                <option value="unpaid" <?= (($_POST['status']??'paid')=='unpaid')?'selected':'' ?>>Не сплачено</option>
            </select>
        </div>

        <div style="margin-bottom:12px;">
            <label style="display:block;font-weight:600;color:#000;">Коментар:</label>
            <textarea name="comment" rows="3" style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;"><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Додати</button>
            <a href="payments_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">Скасувати</a>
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
            var dark = (localStorage.getItem('dark-mode') === 'enabled');
            btn.textContent = dark ? 'Світлий режим' : 'Темний режим';
        }

        if (localStorage.getItem('dark-mode') === 'enabled') {
            document.body.classList.add('dark-mode');
        }

        updateButtonText();

        btn.addEventListener('click', function(e){
            e.preventDefault();
            document.body.classList.toggle('dark-mode');

            if (document.body.classList.contains('dark-mode'))
                localStorage.setItem('dark-mode', 'enabled');
            else
                localStorage.setItem('dark-mode', 'disabled');

            updateButtonText();
        });
    });
})();
</script>
</body>
</html>
