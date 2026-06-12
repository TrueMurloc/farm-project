<?php
// edit_inventory.php
session_start();
require 'db_connect.php';

// Авторизація
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}
if (!in_array($_SESSION['role'] ?? '', ['admin', 'editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

// Отримання ID
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    die("Невірний ID.");
}

// Завантаження матеріалу
$stmt = $mysqli->prepare("SELECT * FROM Inventory WHERE ItemID = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    die("Матеріал не знайдено.");
}

// Завантаження постачальників
$suppliers = [];
$resS = $mysqli->query("SELECT SupplierID, Name, Date FROM Suppliers ORDER BY Name");
if ($resS) while ($r = $resS->fetch_assoc()) $suppliers[] = $r;

$error = '';
$name = $item['Name'];
$type = $item['Type'];
$unit = $item['Unit'];
$quantity = $item['Quantity'];
$cost = $item['CostPerUnit'];
$supplierId = $item['SupplierID'] ?? 0;
$supplyDate = $item['SupplyDate'] ?? '';


// Обробка POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $cost = trim($_POST['cost'] ?? '');
    $supplierId = intval($_POST['supplier'] ?? 0);
    $supplyDate = trim($_POST['supply_date'] ?? '');

    if ($name === '') $error .= "Назва не може бути порожньою.<br>";
    if ($unit === '') $error .= "Одиниця виміру не може бути порожньою.<br>";
    if ($quantity === '' || !is_numeric($quantity)) $error .= "Кількість повинна бути числом.<br>";
    if ($cost === '' || !is_numeric($cost)) $error .= "Ціна повинна бути числом.<br>";

    if ($error === '') {

        $stmt = $mysqli->prepare("
            UPDATE Inventory 
            SET Name=?, Type=?, Unit=?, Quantity=?, CostPerUnit=?, SupplierID=?, SupplyDate=? 
            WHERE ItemID=?
        ");
        $stmt->bind_param(
            "sssddisi",
            $name,
            $type,
            $unit,
            $quantity,
            $cost,
            $supplierId,
            $supplyDate,
            $id
        );

        if ($stmt->execute()) {
            header("Location: inventory_list.php");
            exit;
        } else {
            $error = "Помилка: " . htmlspecialchars($stmt->error);
        }
        $stmt->close();
    }
}

// Темний режим
$darkToggleId = "darkToggle_" . bin2hex(random_bytes(3));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Редагувати матеріал</title>

<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">

<style>
.top-actions { display:flex; justify-content:flex-end; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; background:#fff; border:1px solid #ccc; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#666; }

.gen-form {
    display:block;
    padding:15px;
    background:#f8f9fa;
    border:1px solid #ddd;
    border-radius:8px;
    max-width:600px;
}

.gen-form label {
    display:block;
    margin-bottom:6px;
    font-weight:600;
    color:#000;
}

.gen-form input, .gen-form select {
    width:100%;
    padding:8px;
    margin-bottom:15px;
    border-radius:8px;
    border:1px solid #ccc;
}
</style>
</head>

<body>
<div class="container">

    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn">Темний режим</button>
    </div>

    <h2>Редагувати матеріал</h2>

    <?php if ($error): ?>
        <div style="color:#c00;margin-bottom:10px;"><strong><?= $error ?></strong></div>
    <?php endif; ?>

    <form method="post" class="gen-form">

        <label>Назва матеріалу:</label>
        <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" required>

        <label>Тип:</label>
        <select name="type">
            <option value="насіння" <?= $type=='насіння'?'selected':'' ?>>Насіння</option>
            <option value="добриво" <?= $type=='добриво'?'selected':'' ?>>Добриво</option>
            <option value="паливо" <?= $type=='паливо'?'selected':'' ?>>Паливо</option>
            <option value="хімічні речовини" <?= $type=='хімічні речовини'?'selected':'' ?>>Хімічні речовини</option>
            <option value="інше" <?= $type=='інше'?'selected':'' ?>>Інше</option>
        </select>

        <label>Одиниця виміру:</label>
        <input type="text" name="unit" value="<?= htmlspecialchars($unit) ?>" required>

        <label>Кількість:</label>
        <input type="number" step="0.01" name="quantity" value="<?= htmlspecialchars($quantity) ?>" required>

        <label>Ціна за одиницю:</label>
        <input type="number" step="0.01" name="cost" value="<?= htmlspecialchars($cost) ?>" required>

        <label>Постачальник:</label>
        <select name="supplier">
            <option value="0">— без постачальника —</option>
            <?php foreach($suppliers as $s): ?>
            <option value="<?= $s['SupplierID'] ?>" <?= ($supplierId == $s['SupplierID'])?'selected':'' ?>>
                <?= htmlspecialchars($s['Name']) ?> <?= $s['Date'] ? "(дата: ".$s['Date'].")" : "" ?>
            </option>
            <?php endforeach; ?>
        </select>

        <label>Дата постачання:</label>
        <input type="date" name="supply_date" value="<?= htmlspecialchars($supplyDate) ?>">

        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="inventory_list.php" class="btn btn-secondary">Скасувати</a>

    </form>

</div>

<script>
// Темний режим
(function(){
    var btn = document.getElementById(<?= json_encode($darkToggleId) ?>);

    function upd(){
        btn.textContent = document.body.classList.contains('dark-mode')
            ? "Світлий режим"
            : "Темний режим";
    }

    if (localStorage.getItem("dark-mode") === "enabled")
        document.body.classList.add("dark-mode");

    upd();

    btn.addEventListener("click", function(){
        document.body.classList.toggle("dark-mode");
        localStorage.setItem("dark-mode",
            document.body.classList.contains("dark-mode") ? "enabled" : "disabled"
        );
        upd();
    });
})();
</script>

</body>
</html>
