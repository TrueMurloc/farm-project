<?php
session_start();
require 'db_connect.php';

// Авторизація
if (!isset($_SESSION['user_id'])) { header('Location: login_form.php'); exit; }
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) { http_response_code(403); echo "Недостатньо прав."; exit; }

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: accruals_list.php'); exit; }

// Отримати ділянки
$plots = [];
$res = $mysqli->query("SELECT PlotID, PlotName FROM Plots ORDER BY PlotName");
if ($res) while($row = $res->fetch_assoc()) $plots[] = $row;

// Отримати нарахування
$stmt = $mysqli->prepare("SELECT AccrualID, PlotID, AccrualType, Amount, DateAccrued FROM Accruals WHERE AccrualID=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$ac = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$ac) { echo "Нарахування не знайдено."; exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plotId = intval($_POST['plot'] ?? 0);
    $type = trim($_POST['type'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $dateAcc = trim($_POST['date_accrued'] ?? '');

    if ($plotId <= 0) $error = "Виберіть ділянку.";
    elseif ($type === '') $error = "Вкажіть тип нарахування.";
    elseif ($amount === '' || !is_numeric($amount)) $error = "Сума має бути числом.";
    elseif ($dateAcc === '') $error = "Вкажіть дату.";
    else {
        $stmt2 = $mysqli->prepare("UPDATE Accruals SET PlotID=?, AccrualType=?, Amount=?, DateAccrued=? WHERE AccrualID=?");
        if (!$stmt2) $error = "DB error: " . htmlspecialchars($mysqli->error);
        else {
            $valAmount = round((float)$amount,2);
            $stmt2->bind_param('isdsi', $plotId, $type, $valAmount, $dateAcc, $id);
            if (!$stmt2->execute()) $error = "Помилка оновлення: " . htmlspecialchars($stmt2->error);
            else {
                $stmt2->close();
                header('Location: accruals_list.php');
                exit;
            }
            $stmt2->close();
        }
    }

    // Оновлення форми після POST
    $ac['PlotID'] = $plotId;
    $ac['AccrualType'] = $type;
    $ac['Amount'] = $amount;
    $ac['DateAccrued'] = $dateAcc;
}

// Темний режим
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Редагувати нарахування</title>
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

<h2>Редагувати нарахування (ID <?= $ac['AccrualID'] ?>)</h2>

<?php if (!empty($error)): ?>
    <div style="color:#c00; margin-bottom:10px;"><strong><?= htmlspecialchars($error) ?></strong></div>
<?php endif; ?>

<form method="post" class="gen-form">

    <div style="margin-bottom:10px;">
        <label style="display:block;font-weight:600;color:#000;">Ділянка:</label>
        <select name="plot" required style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;color:#000;">
            <option value="0">-- вибрати --</option>
            <?php foreach($plots as $p): ?>
                <option value="<?= $p['PlotID'] ?>" <?= (intval($ac['PlotID'])==$p['PlotID'])?'selected':'' ?>>
                    <?= htmlspecialchars($p['PlotName']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div style="margin-bottom:10px;">
        <label style="display:block;font-weight:600;color:#000;">Тип нарахування:</label>
        <input type="text" name="type" value="<?= htmlspecialchars($ac['AccrualType']) ?>" required
               style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;color:#000;">
        <small style="display:block;color:#000;margin-top:6px;">Наприклад: ремонт, обробіток, інше</small>
    </div>

    <div style="margin-bottom:10px;">
        <label style="display:block;font-weight:600;color:#000;">Сума:</label>
        <input type="number" step="0.01" name="amount" value="<?= htmlspecialchars($ac['Amount']) ?>" required
               style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;color:#000;">
    </div>

    <div style="margin-bottom:10px;">
        <label style="display:block;font-weight:600;color:#000;">Дата:</label>
        <input type="date" name="date_accrued" value="<?= htmlspecialchars($ac['DateAccrued']) ?>" required
               style="width:200px;padding:8px;border-radius:8px;border:1px solid #ccc;color:#000;">
    </div>

    <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="accruals_list.php" class="btn btn-secondary"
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
            var dark = (localStorage.getItem('dark-mode') === 'enabled');
            btn.textContent = dark ? 'Світлий режим' : 'Темний режим';
        }

        if (localStorage.getItem('dark-mode') === 'enabled') document.body.classList.add('dark-mode');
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
