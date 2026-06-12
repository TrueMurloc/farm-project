<?php
// delete_inventory.php
session_start();
require 'db_connect.php';

// Перевірка авторизації та ролі
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Тільки адміністратор може видаляти записи.";
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: inventory_list.php');
    exit;
}

// Отримати матеріал
$stmt = $mysqli->prepare("
    SELECT i.ItemID, i.Name, i.Type, i.Unit, i.Quantity, i.CostPerUnit, s.Name AS SupplierName
    FROM Inventory i
    LEFT JOIN Suppliers s ON i.SupplierID = s.SupplierID
    WHERE i.ItemID = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    echo "<p>Матеріал не знайдено.</p>";
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $mysqli->prepare("DELETE FROM Inventory WHERE ItemID = ?");
    if (!$del) {
        $err = "DB error: " . htmlspecialchars($mysqli->error);
    } else {
        $del->bind_param('i', $id);
        if (!$del->execute()) {
            $err = "Помилка видалення: " . htmlspecialchars($del->error);
        } else {
            $del->close();
            header('Location: inventory_list.php');
            exit;
        }
        $del->close();
    }
}

// Темний режим
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Підтвердження видалення матеріалу</title>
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

    <h2>Підтвердження видалення матеріалу</h2>

    <?php if (!empty($err)): ?>
        <div style="color:#c00;margin-bottom:10px;"><strong><?= htmlspecialchars($err) ?></strong></div>
    <?php endif; ?>

    <table class="confirm">
      <tr><th>ID</th><td><?= $item['ItemID'] ?></td></tr>
      <tr><th>Назва</th><td><?= htmlspecialchars($item['Name']) ?></td></tr>
      <tr><th>Тип</th><td><?= htmlspecialchars($item['Type']) ?></td></tr>
      <tr><th>Одиниця</th><td><?= htmlspecialchars($item['Unit']) ?></td></tr>
      <tr><th>Кількість</th><td><?= htmlspecialchars($item['Quantity']) ?></td></tr>
      <tr><th>Ціна/од.</th><td><?= number_format((float)$item['CostPerUnit'],2) ?></td></tr>
      <tr><th>Постачальник</th><td><?= htmlspecialchars($item['SupplierName'] ?? '—') ?></td></tr>
    </table>

    <form method="post" style="display:flex;gap:12px;">
      <button type="submit" class="btn btn-danger" style="padding:8px 12px;">Видалити</button>
      <a href="inventory_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">Скасувати</a>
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
        } else {
            document.body.classList.remove('dark-mode');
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
        observer.observe(document.body, { attributes: true, attributeFilter: ['class'] });
    });
})();
</script>
</body>
</html>
