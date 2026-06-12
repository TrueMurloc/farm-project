<?php
// edit_contract.php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login_form.php'); exit; }
if (!in_array($_SESSION['role'], ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}
require 'db_connect.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: contracts_list.php'); exit; }

// список фермерів
$farmers = [];
$res = $mysqli->query("SELECT FarmerID, FullName FROM Farmers ORDER BY FullName");
if ($res) while($r = $res->fetch_assoc()) $farmers[] = $r;

// отримати договір
$stmt = $mysqli->prepare("SELECT ContractID, FarmerID, ContractType, StartDate, EndDate, Amount FROM Contracts WHERE ContractID = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$contract = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$contract) { echo "<p>Договір не знайдено.</p>"; exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farmerId = intval($_POST['farmer'] ?? 0);
    $ctype = trim($_POST['type'] ?? '');
    $start = trim($_POST['start'] ?? null);
    $end = trim($_POST['end'] ?? null);
    $amount = trim($_POST['amount'] ?? '0');

    if ($farmerId <= 0) $errors[] = "Виберіть фермера.";
    if ($ctype === '') $errors[] = "Вкажіть тип договору.";
    if ($amount === '' || !is_numeric($amount)) $errors[] = "Сума має бути числом.";

    if (empty($errors)) {
        $amt = round((float)$amount, 2);
        $stmt2 = $mysqli->prepare("UPDATE Contracts SET FarmerID = ?, ContractType = ?, StartDate = ?, EndDate = ?, Amount = ? WHERE ContractID = ?");
        $stmt2->bind_param('isssdi', $farmerId, $ctype, $start, $end, $amt, $id);
        if (!$stmt2->execute()) $errors[] = $stmt2->error;
        else { $stmt2->close(); header('Location: contracts_list.php'); exit; }
        $stmt2->close();
    }

    // оновити для відображення
    $contract['FarmerID'] = $farmerId;
    $contract['ContractType'] = $ctype;
    $contract['StartDate'] = $start;
    $contract['EndDate'] = $end;
    $contract['Amount'] = $amount;
}

// Темний режим
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Редагувати договір</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
      .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
      .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
      body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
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

    <h2>Редагувати договір (ID <?= htmlspecialchars($contract['ContractID']) ?>)</h2>

    <?php if (!empty($errors)): ?>
        <div style="color:red; margin-bottom:10px;">
            <ul>
                <?php foreach($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">
        <div style="margin-bottom:10px;">
            <label>Фермер:</label>
            <select name="farmer" required style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
                <option value="0">-- вибрати --</option>
                <?php foreach($farmers as $f): ?>
                    <option value="<?= $f['FarmerID'] ?>" <?= intval($contract['FarmerID']) === intval($f['FarmerID']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($f['FullName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="margin-bottom:10px;">
            <label>Тип договору:</label>
            <input type="text" name="type" value="<?= htmlspecialchars($contract['ContractType']) ?>" required
                   style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

        <div style="display:flex;gap:12px;margin-bottom:10px;">
            <div style="flex:1;min-width:200px;">
                <label>Початок:</label>
                <input type="date" name="start" value="<?= htmlspecialchars($contract['StartDate']) ?>"
                       style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
            </div>

            <div style="flex:1;min-width:200px;">
                <label>Кінець:</label>
                <input type="date" name="end" value="<?= htmlspecialchars($contract['EndDate']) ?>"
                       style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
            </div>
        </div>

        <div style="margin-bottom:10px;">
            <label>Сума:</label>
            <input type="number" name="amount" step="0.01" value="<?= htmlspecialchars($contract['Amount']) ?>"
                   style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Зберегти</button>
            <a href="contracts_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;">Скасувати</a>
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
            btn.textContent = (localStorage.getItem('dark-mode') === 'enabled') ? 'Світлий режим' : 'Темний режим';
        }

        if (localStorage.getItem('dark-mode') === 'enabled') {
            document.body.classList.add('dark-mode');
        }

        updateButtonText();

        btn.addEventListener('click', function(e){
            e.preventDefault();
            document.body.classList.toggle('dark-mode');

            if (document.body.classList.contains('dark-mode')) {
                localStorage.setItem('dark-mode', 'enabled');
            } else {
                localStorage.setItem('dark-mode', 'disabled');
            }

            updateButtonText();
        });

        var observer = new MutationObserver(function(){ updateButtonText(); });
        observer.observe(document.body, { attributes:true, attributeFilter:['class'] });
    });
})();
</script>

</body>
</html>
