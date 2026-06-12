<?php
// add_inventory.php
session_start();
require 'db_connect.php';

// Авторизація
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

// Завантаження постачальників
$suppliers = [];
$resS = $mysqli->query("SELECT SupplierID, Name, Date FROM Suppliers ORDER BY Name");
if ($resS) while ($r = $resS->fetch_assoc()) $suppliers[] = $r;

$error = '';
$name = $type = $unit = $quantity = $cost = $supplierId = $supplyDate = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $type = trim($_POST['type'] ?? 'інше');
    $unit = trim($_POST['unit'] ?? '');
    $quantity = $_POST['quantity'] ?? '';
    $cost = $_POST['cost'] ?? '';
    $supplierId = intval($_POST['supplier'] ?? 0);
    $supplyDate = $_POST['supply_date'] ?? '';

    if ($name === '') $error .= "Вкажіть назву матеріалу.<br>";
    if ($unit === '') $error .= "Вкажіть одиницю виміру.<br>";
    if ($quantity === '' || !is_numeric($quantity)) $error .= "Кількість має бути числом.<br>";
    if ($cost === '' || !is_numeric($cost)) $error .= "Ціна повинна бути числом.<br>";

    if ($supplyDate !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $supplyDate);
        if (!$dt || $dt->format('Y-m-d') !== $supplyDate) {
            $error .= "Дата постачання у форматі YYYY-MM-DD.<br>";
        }
    } else {
        if ($supplierId > 0) {
            $st = $mysqli->prepare("SELECT Date FROM Suppliers WHERE SupplierID = ?");
            $st->bind_param('i', $supplierId);
            $st->execute();
            $r = $st->get_result()->fetch_assoc();
            $supplyDate = $r['Date'] ?? '';
            $st->close();
        }
    }

    if ($error === '') {
        $qty = round((float)$quantity, 2);
        $costVal = round((float)$cost, 2);
        $dateVal = $supplyDate !== '' ? $supplyDate : null;

        if ($supplierId > 0) {
            $stmt = $mysqli->prepare("INSERT INTO Inventory (Name, Type, Unit, Quantity, CostPerUnit, SupplierID, SupplyDate, Date) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())");
            $stmt->bind_param('sssddis', $name, $type, $unit, $qty, $costVal, $supplierId, $dateVal);
        } else {
            $stmt = $mysqli->prepare("INSERT INTO Inventory (Name, Type, Unit, Quantity, CostPerUnit, SupplyDate, Date) 
                                      VALUES (?, ?, ?, ?, ?, ?, CURDATE())");
            $stmt->bind_param('sssdds', $name, $type, $unit, $qty, $costVal, $dateVal);
        }

        if ($stmt->execute()) {
            $stmt->close();
            header('Location: inventory_list.php');
            exit;
        } else {
            $error = "Помилка: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }
}

// Темний режим
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Додати матеріал</title>

<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">

<style>
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

.gen-form {
    display:block;
    padding:15px;
    background:#f8f9fa;
    border:1px solid #ddd;
    border-radius:6px;
    max-width:600px;
}

.gen-form label { 
    display:block;
    font-weight:600;
    color:#000; 
    margin-bottom:6px;
}

.gen-form input, .gen-form select, .gen-form textarea {
    width:100%;
    padding:8px;
    border-radius:8px;
    border:1px solid #ccc;
    margin-bottom:15px;
}
</style>
</head>

<body>
<div class="container">

    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn">Темний режим</button>
    </div>

    <h2>Додати матеріал</h2>

    <?php if (!empty($error)): ?>
    <div style="color:#c00;margin-bottom:10px;"><strong><?= $error ?></strong></div>
    <?php endif; ?>

    <form method="post" class="gen-form">

        <label>Назва матеріалу:</label>
        <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" required>

        <label>Тип:</label>
        <select name="type">
            <option value="насіння" <?= $type==='насіння'?'selected':'' ?>>Насіння</option>
            <option value="добриво" <?= $type==='добриво'?'selected':'' ?>>Добриво</option>
            <option value="паливо" <?= $type==='паливо'?'selected':'' ?>>Паливо</option>
            <option value="хімічні речовини" <?= $type==='хімічні речовини'?'selected':'' ?>>Хімічні речовини</option>
            <option value="інше" <?= $type==='інше'?'selected':'' ?>>Інше</option>
        </select>

        <label>Одиниця виміру:</label>
        <input type="text" name="unit" value="<?= htmlspecialchars($unit) ?>" required>

        <label>Кількість:</label>
        <input type="number" step="0.01" name="quantity" value="<?= htmlspecialchars($quantity) ?>" required>

        <label>Ціна за одиницю:</label>
        <input type="number" step="0.01" name="cost" value="<?= htmlspecialchars($cost) ?>" required>

        <label>Постачальник:</label>
        <select name="supplier" id="supplierSelect">
            <option value="0">-- без постачальника --</option>
            <?php foreach($suppliers as $s): ?>
            <option value="<?= $s['SupplierID'] ?>" <?= ($supplierId==$s['SupplierID'])?'selected':'' ?>>
                <?= htmlspecialchars($s['Name']) ?> <?= ($s['Date'] ? "(дата: ".$s['Date'].")" : "") ?>
            </option>
            <?php endforeach; ?>
        </select>

        <label>Дата постачання:</label>
        <input type="date" name="supply_date" id="supplyDate" value="<?= htmlspecialchars($supplyDate) ?>">

        <button type="submit" class="btn btn-primary">Додати</button>
        <a href="inventory_list.php" class="btn btn-secondary">Скасувати</a>

    </form>
</div>

<script>
// Темний режим
(function(){
    var btn = document.getElementById(<?= json_encode($darkToggleId) ?>);

    function update() {
        btn.textContent = document.body.classList.contains('dark-mode')
            ? 'Світлий режим'
            : 'Темний режим';
    }

    if (localStorage.getItem('dark-mode') === 'enabled')
        document.body.classList.add('dark-mode');

    update();

    btn.addEventListener('click', function(){
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('dark-mode',
            document.body.classList.contains('dark-mode') ? 'enabled':'disabled'
        );
        update();
    });
})();
</script>

<script>
// автопідтягування дати постачальника
document.getElementById('supplierSelect').addEventListener('change', function(){
    var sid = this.value;
    var d = document.getElementById('supplyDate');

    if (sid === "0") { d.value = ""; return; }

    fetch('get_supplier.php?supplier_id=' + sid)
    .then(r => r.json())
    .then(j => { if (j.ok) d.value = j.supply_date; });
});
</script>

</body>
</html>
