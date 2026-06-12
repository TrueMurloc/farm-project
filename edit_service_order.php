<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}

if (!in_array($_SESSION['role'] ?? '', ['admin', 'editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: service_orders_list.php');
    exit;
}

$stmt = $mysqli->prepare("
    SELECT FullName, Phone, Email, ServiceType, Status, Description
    FROM service_orders WHERE OrderID=?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo "Замовлення не знайдено";
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'];
    $desc = trim($_POST['description']);

    $stmt = $mysqli->prepare("
        UPDATE service_orders
        SET Status=?, Description=?
        WHERE OrderID=?
    ");
    $stmt->bind_param('ssi', $status, $desc, $id);
    $stmt->execute();
    $stmt->close();

    header('Location: service_orders_list.php');
    exit;
}

$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Редагувати замовлення</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">

<button id="<?= $darkToggleId ?>" class="dark-btn">Темний режим</button>

<h2>Редагувати замовлення</h2>

<form method="post" class="gen-form">

<p><strong>ПІБ:</strong> <?= htmlspecialchars($order['FullName']) ?></p>
<p><strong>Телефон:</strong> <?= htmlspecialchars($order['Phone']) ?></p>

<label>Статус</label>
<select name="status">
<?php foreach (['Нове','В обробці','Виконано','Скасовано'] as $s): ?>
<option value="<?= $s ?>" <?= $order['Status']===$s?'selected':'' ?>>
<?= $s ?>
</option>
<?php endforeach; ?>
</select>

<label>Опис</label>
<textarea name="description" rows="5"><?= htmlspecialchars($order['Description']) ?></textarea>

<div style="margin-top:10px;">
<button class="btn btn-primary">Зберегти</button>
<a href="service_orders_list.php" class="btn btn-secondary">Повернутися</a>
</div>

</form>
</div>

<script>
(function(){
 const btn=document.getElementById(<?= json_encode($darkToggleId) ?>);
 if(localStorage.getItem('dark-mode')==='enabled') document.body.classList.add('dark-mode');
 btn.onclick=()=>{document.body.classList.toggle('dark-mode');
 localStorage.setItem('dark-mode',
 document.body.classList.contains('dark-mode')?'enabled':'disabled');};
})();
</script>
</body>
</html>
