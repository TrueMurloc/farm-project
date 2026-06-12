<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login_form.php'); exit; }
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) { http_response_code(403); echo "Недостатньо прав."; exit; }

require 'db_connect.php';

$paymentId = intval($_GET['id'] ?? 0);
if ($paymentId <= 0) { header('Location: payments_list.php'); exit; }

$stmt = $mysqli->prepare("SELECT * FROM Payments WHERE PaymentID = ?");
$stmt->bind_param('i', $paymentId);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$payment) { echo "Платіж не знайдено."; exit; }

// Ділянки та фермери для селектів
$plots = []; $resP = $mysqli->query("SELECT PlotID, PlotName FROM Plots ORDER BY PlotName");
if ($resP) while($r=$resP->fetch_assoc()) $plots[]=$r;

$farmers = []; $resF = $mysqli->query("SELECT FarmerID, FullName FROM Farmers ORDER BY FullName");
if ($resF) while($r=$resF->fetch_assoc()) $farmers[]=$r;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Отримуємо значення з POST
    $plotId = intval($_POST['plot'] ?? 0);
    $farmerId = intval($_POST['farmer'] ?? 0);
    $paymentDate = trim($_POST['payment_date'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $paymentType = trim($_POST['payment_type'] ?? '');
    // статус обов'язково з POST (select), але залишаємо дефолт
    $status = trim($_POST['status'] ?? 'paid');
    $comment = trim($_POST['comment'] ?? '');

    // Перевірка на помилки
    if ($paymentDate === '') $errors[] = "Вкажіть дату.";
    if ($amount === '' || !is_numeric($amount)) $errors[] = "Сума має бути числом.";
    if ($paymentType === '') $errors[] = "Вкажіть тип.";
    if (!in_array($status, ['paid', 'unpaid'])) $errors[] = "Некоректний статус.";

    // Якщо немає помилок, оновлюємо запис
    if (empty($errors)) {
        $amountVal = round((float)$amount, 2);

        // Якщо значення = 0 — вважаємо як NULL (як у твоєму попередньому коді)
        // Тут ми підготуємо змінні; mysqli.bind_param приймає null для встановлення SQL NULL.
        $pVal = $plotId > 0 ? $plotId : null;
        $fVal = $farmerId > 0 ? $farmerId : null;

        // ПРАВКА: правильна строка типів ('i' PlotID, 'i' FarmerID, 's' PaymentDate, 'd' Amount,
        // 's' PaymentType, 's' Status, 's' Comment, 'i' PaymentID)
        $stmt = $mysqli->prepare("UPDATE Payments SET PlotID=?, FarmerID=?, PaymentDate=?, Amount=?, PaymentType=?, Status=?, Comment=? WHERE PaymentID=?");
        if (!$stmt) {
            $errors[] = "Помилка підготовки запиту: " . htmlspecialchars($mysqli->error);
        } else {
            // bind_param вимагає, щоб всі параметри були змінними
            // створюємо змінні, які передамо за посиланням
            $bindPlot = $pVal;
            $bindFarmer = $fVal;
            $bindDate = $paymentDate;
            $bindAmount = $amountVal;
            $bindType = $paymentType;
            $bindStatus = $status;
            $bindComment = $comment;
            $bindId = $paymentId;

            // Важливо: тут саме та правильна послідовність типів:
            // i i s d s s s i
            if (!$stmt->bind_param('iisdsssi',
                                   $bindPlot,
                                   $bindFarmer,
                                   $bindDate,
                                   $bindAmount,
                                   $bindType,
                                   $bindStatus,
                                   $bindComment,
                                   $bindId)) {
                $errors[] = "Помилка при bind_param: " . htmlspecialchars($stmt->error);
            } else {
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: payments_list.php');
                    exit;
                } else {
                    $errors[] = "Помилка оновлення: ".htmlspecialchars($stmt->error);
                }
            }
            $stmt->close();
        }
    }
}

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Редагувати платіж</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

.gen-form input, .gen-form select, .gen-form textarea { width:100%; padding:8px; border-radius:8px; border:1px solid #ccc; background:#fff; color:#000; }
body.dark-mode .gen-form input, body.dark-mode .gen-form select, body.dark-mode .gen-form textarea { background:#333; color:#fff; border:1px solid #555; }

.gen-form label { display:block; font-weight:600; color:#000; margin-bottom:4px; }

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

    <h2>Редагувати платіж</h2>

    <?php if (!empty($errors)): ?>
        <div style="color:#c00; margin-bottom:10px;">
            <ul><?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">

        <div style="margin-bottom:10px;">
            <label>Ділянка:</label>
            <select name="plot">
                <option value="0">-- без ділянки --</option>
                <?php foreach($plots as $p): ?>
                    <option value="<?= $p['PlotID'] ?>" <?= ((int)($payment['PlotID'] ?? 0) === (int)$p['PlotID']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['PlotName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="margin-bottom:10px;">
            <label>Фермер:</label>
            <select name="farmer">
                <option value="0">-- без фермера --</option>
                <?php foreach($farmers as $f): ?>
                    <option value="<?= $f['FarmerID'] ?>" <?= ((int)($payment['FarmerID'] ?? 0) === (int)$f['FarmerID']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($f['FullName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="flex-row" style="margin-bottom:10px;">
            <div>
                <label>Дата:</label>
                <input type="date" name="payment_date" value="<?= htmlspecialchars($_POST['payment_date'] ?? $payment['PaymentDate']) ?>">
            </div>
            <div>
                <label>Сума:</label>
                <input type="number" step="0.01" name="amount" value="<?= htmlspecialchars($_POST['amount'] ?? $payment['Amount']) ?>">
            </div>
        </div>

        <div style="margin-bottom:10px;">
            <label>Тип:</label>
            <input type="text" name="payment_type" value="<?= htmlspecialchars($_POST['payment_type'] ?? $payment['PaymentType']) ?>">
        </div>

        <div style="margin-bottom:10px;">
            <label>Статус:</label>
            <select name="status">
                <option value="paid" <?= (($_POST['status'] ?? ($payment['Status'] ?? 'paid')) === 'paid') ? 'selected' : '' ?>>Сплачено</option>
                <option value="unpaid" <?= (($_POST['status'] ?? ($payment['Status'] ?? 'paid')) === 'unpaid') ? 'selected' : '' ?>>Не сплачено</option>
            </select>
        </div>

        <div style="margin-bottom:12px;">
            <label>Коментар:</label>
            <textarea name="comment" rows="3"><?= htmlspecialchars($_POST['comment'] ?? $payment['Comment']) ?></textarea>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Зберегти</button>
            <a href="payments_list.php" class="btn btn-secondary">Скасувати</a>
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
    });
})();
</script>

</body>
</html>
