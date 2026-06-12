<?php
// edit_supplier.php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) { header('Location: login_form.php'); exit; }
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: suppliers_list.php"); exit; }

$stmt = $mysqli->prepare("SELECT * FROM Suppliers WHERE SupplierID = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$supplier) { echo "Постачальника не знайдено."; exit; }

$errors = [];

// Обробка POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $stype = trim($_POST['service_type'] ?? '');
    $date  = trim($_POST['date'] ?? '');

    if ($name === '') $errors[] = "Назва обов'язкова.";

    if ($date === '') {
        $errors[] = "Дата обов'язкова.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors[] = "Дата має бути у форматі YYYY-MM-DD.";
    }

    if (empty($errors)) {
        $stmt = $mysqli->prepare("UPDATE Suppliers SET Name=?, Phone=?, Email=?, ServiceType=?, Date=? WHERE SupplierID=?");
        $stmt->bind_param('sssssi', $name, $phone, $email, $stype, $date, $id);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: suppliers_list.php");
            exit;
        } else {
            $errors[] = $stmt->error;
        }

        $stmt->close();
    }

    // Для повторного показу
    $supplier['Name'] = $name;
    $supplier['Phone'] = $phone;
    $supplier['Email'] = $email;
    $supplier['ServiceType'] = $stype;
    $supplier['Date'] = $date;
}

$darkToggleId = 'dark_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Редагувати постачальника</title>

<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">

<style>
    .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
    .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
    body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

    label { display:block; font-weight:600; color:#000; margin-bottom:6px; }
    input, textarea {
        width:100%; padding:8px; border:1px solid #ccc; border-radius:8px;
        margin-bottom:14px;
    }
</style>
</head>

<body>
<div class="container">

<div class="top-actions">
    <button id="<?= $darkToggleId ?>" class="dark-btn">Темний режим</button>
</div>

<h2>Редагувати постачальника</h2>

<?php if (!empty($errors)): ?>
    <div style="color:#c00; margin-bottom:10px;">
        <ul>
            <?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="gen-form">

    <label>Назва:</label>
    <input type="text" name="name" value="<?= htmlspecialchars($supplier['Name']) ?>" required>

    <label>Телефон:</label>
    <input type="text" name="phone" value="<?= htmlspecialchars($supplier['Phone']) ?>">

    <label>Email:</label>
    <input type="email" name="email" value="<?= htmlspecialchars($supplier['Email']) ?>">

    <label>Тип сервісу:</label>
    <input type="text" name="service_type" value="<?= htmlspecialchars($supplier['ServiceType']) ?>">

    <label>Дата (YYYY-MM-DD):</label>
    <input type="text" name="date" value="<?= htmlspecialchars($supplier['Date']) ?>" required>

    <div style="display:flex; gap:10px; margin-top:10px;">
        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="suppliers_list.php" class="btn btn-secondary">Скасувати</a>
    </div>

</form>
</div>

<script>
(function(){
    let id = <?= json_encode($darkToggleId) ?>;
    let btn = document.getElementById(id);

    function update() {
        btn.textContent = document.body.classList.contains('dark-mode')
            ? "Світлий режим"
            : "Темний режим";
    }

    if (localStorage.getItem('dark-mode') === 'enabled')
        document.body.classList.add('dark-mode');

    update();

    btn.addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('dark-mode',
            document.body.classList.contains('dark-mode') ? 'enabled' : 'disabled'
        );
        update();
    });
})();
</script>

</body>
</html>
