<?php
// delete_farmer.php
session_start();
require 'db_connect.php';

// Перевірка - авторизований та адмін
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
    header('Location: farmers_list.php');
    exit;
}

// Отримати дані фермера
$stmt = $mysqli->prepare("SELECT FarmerID, FullName, Phone, Email, Role, Notes FROM Farmers WHERE FarmerID = ?");
if (!$stmt) {
    die("DB error: " . htmlspecialchars($mysqli->error));
}
$stmt->bind_param('i', $id);
$stmt->execute();
$farmer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$farmer) {
    echo "Фермер не знайдений.";
    exit;
}

$err = '';
// Обробка підтвердження видалення
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $mysqli->prepare("DELETE FROM Farmers WHERE FarmerID = ?");
    if (!$del) {
        $err = "DB error: " . htmlspecialchars($mysqli->error);
    } else {
        $del->bind_param('i', $id);
        if (!$del->execute()) {
            $err = "Помилка видалення: " . htmlspecialchars($del->error);
        } else {
            $del->close();
            header('Location: farmers_list.php');
            exit;
        }
        $del->close();
    }
}

// --- Частина з inc_nav.php: темний режим (без навігації/пошуку) ---
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Підтвердження видалення фермера</title>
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

    <h2>Підтвердження видалення фермера</h2>

    <?php if (!empty($err)): ?>
        <div style="color:#c00;margin-bottom:10px;"><strong><?= htmlspecialchars($err) ?></strong></div>
    <?php endif; ?>

    <table class="confirm">
      <tr><th>ID</th><td><?= $farmer['FarmerID'] ?></td></tr>
      <tr><th>ПІБ</th><td><?= htmlspecialchars($farmer['FullName']) ?></td></tr>
      <tr><th>Телефон</th><td><?= htmlspecialchars($farmer['Phone']) ?></td></tr>
      <tr><th>Email</th><td><?= htmlspecialchars($farmer['Email']) ?></td></tr>
      <tr><th>Роль</th><td><?= htmlspecialchars($farmer['Role']) ?></td></tr>
      <tr><th>Notes</th><td><?= nl2br(htmlspecialchars($farmer['Notes'])) ?></td></tr>
    </table>

    <form method="post" style="display:flex;gap:12px;">
      <button type="submit" class="btn btn-danger" style="padding:8px 12px;">Видалити</button>
      <a href="farmers_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">Скасувати</a>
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
