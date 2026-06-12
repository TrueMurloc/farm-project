<?php
// delete_service_order.php
session_start();
require 'db_connect.php';

// Перевірка авторизації
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Тільки адміністратор може видаляти замовлення.";
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: service_orders_list.php');
    exit;
}

// Отримати дані замовлення
$stmt = $mysqli->prepare("
    SELECT OrderID, FullName, Phone, ServiceType, CreatedAt, Description
    FROM service_orders
    WHERE OrderID = ?
");
if (!$stmt) {
    die("DB error: " . htmlspecialchars($mysqli->error));
}
$stmt->bind_param('i', $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo "Замовлення не знайдено.";
    exit;
}

$err = '';
// Обробка підтвердження видалення
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $mysqli->prepare("DELETE FROM service_orders WHERE OrderID = ?");
    if (!$del) {
        $err = "DB error: " . htmlspecialchars($mysqli->error);
    } else {
        $del->bind_param('i', $id);
        if (!$del->execute()) {
            $err = "Помилка видалення: " . htmlspecialchars($del->error);
        } else {
            $del->close();
            header('Location: service_orders_list.php');
            exit;
        }
        $del->close();
    }
}

// --- Темний режим (як у delete_farmer.php) ---
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Підтвердження видалення замовлення</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
      .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
      .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
      body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
      table.confirm { width:100%; border-collapse:collapse; margin-bottom:12px; }
      table.confirm th { text-align:left; padding:8px; border-bottom:1px solid #eee; width:180px; }
      table.confirm td { padding:8px; }
    </style>
</head>
<body>
<div class="container">

    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
    </div>

    <h2>Підтвердження видалення замовлення</h2>

    <?php if (!empty($err)): ?>
        <div style="color:#c00;margin-bottom:10px;">
            <strong><?= htmlspecialchars($err) ?></strong>
        </div>
    <?php endif; ?>

    <table class="confirm">
        <tr><th>ID</th><td><?= $order['OrderID'] ?></td></tr>
        <tr><th>Клієнт</th><td><?= htmlspecialchars($order['FullName']) ?></td></tr>
        <tr><th>Телефон</th><td><?= htmlspecialchars($order['Phone']) ?></td></tr>
        <tr><th>Послуга</th><td><?= htmlspecialchars($order['ServiceType']) ?></td></tr>
        <tr><th>Дата</th><td><?= htmlspecialchars($order['CreatedAt']) ?></td></tr>
        <tr><th>Примітки</th><td><?= nl2br(htmlspecialchars($order['Description'])) ?></td></tr>
    </table>

    <form method="post" style="display:flex;gap:12px;">
        <button type="submit" class="btn btn-danger" style="padding:8px 12px;">
            Видалити
        </button>
        <a href="service_orders_list.php"
           class="btn btn-secondary"
           style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">
            Скасувати
        </a>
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
            localStorage.setItem(
                'dark-mode',
                document.body.classList.contains('dark-mode') ? 'enabled' : 'disabled'
            );
            updateButtonText();
        });
    });
})();
</script>

</body>
</html>
