<?php
// edit_farmer.php
session_start();
require 'db_connect.php';

// Перевірка - авторизований користувач
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}

// Перевірка прав
if (!in_array($_SESSION['role'] ?? '', ['admin', 'editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: farmers_list.php');
    exit;
}

// Отримати існуючі дані фермера
$stmt = $mysqli->prepare("SELECT FullName, Phone, Email, Role, Notes FROM Farmers WHERE FarmerID = ?");
if (!$stmt) {
    die("DB error: " . htmlspecialchars($mysqli->error));
}
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$farmer = $res->fetch_assoc();
$stmt->close();

if (!$farmer) {
    echo "Фермер не знайдений.";
    exit;
}

$error = '';
// Обробка POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $roleVal = trim($_POST['role'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($fullname === '') {
        $error = "ПІБ обов'язкове.";
    } else {
        $stmt = $mysqli->prepare("UPDATE Farmers SET FullName = ?, Phone = ?, Email = ?, Role = ?, Notes = ? WHERE FarmerID = ?");
        if (!$stmt) {
            $error = "DB error: " . htmlspecialchars($mysqli->error);
        } else {
            $stmt->bind_param('sssssi', $fullname, $phone, $email, $roleVal, $notes, $id);
            if (!$stmt->execute()) {
                $error = "Помилка оновлення: " . htmlspecialchars($stmt->error);
            } else {
                $stmt->close();
                header('Location: farmers_list.php');
                exit;
            }
            $stmt->close();
        }
    }

    // Оновити дані в масиві для повторного показу при помилці
    $farmer['FullName'] = $fullname;
    $farmer['Phone']   = $phone;
    $farmer['Email']   = $email;
    $farmer['Role']    = $roleVal;
    $farmer['Notes']   = $notes;
}

// Темний режим
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Редагувати фермера</title>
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

    <h2>Редагувати фермера</h2>

    <?php if (!empty($error)): ?>
        <div style="color:#c00; margin-bottom:10px;"><strong><?= htmlspecialchars($error) ?></strong></div>
    <?php endif; ?>

    <form method="post" class="gen-form">

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">ПІБ:</label>
            <input type="text" name="fullname"
                   value="<?= htmlspecialchars($farmer['FullName'] ?? '') ?>"
                   required
                   style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

        <div style="display:flex;gap:12px;margin-bottom:10px;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
                <label style="display:block;font-weight:600;color:#000;">Телефон:</label>
                <input type="text" name="phone"
                       value="<?= htmlspecialchars($farmer['Phone'] ?? '') ?>"
                       style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
            </div>

            <div style="flex:1;min-width:200px;">
                <label style="display:block;font-weight:600;color:#000;">Email:</label>
                <input type="email" name="email"
                       value="<?= htmlspecialchars($farmer['Email'] ?? '') ?>"
                       style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
            </div>
        </div>

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Роль:</label>
            <input type="text" name="role"
                   value="<?= htmlspecialchars($farmer['Role'] ?? '') ?>"
                   style="width:260px;padding:8px;border-radius:8px;border:1px solid #ccc;">

            <small class="small" style="display:block;color:#000;margin-top:6px;">
                Наприклад: агроном, тракторист, працівник на полі
            </small>
        </div>

        <div style="margin-bottom:12px;">
            <label style="display:block;font-weight:600;color:#000;">Додаткова інформація (notes):</label>
            <textarea name="notes" rows="5"
                      style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;"><?= htmlspecialchars($farmer['Notes'] ?? '') ?></textarea>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Зберегти</button>
            <a href="farmers_list.php" class="btn btn-secondary"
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
            btn.textContent =
                (localStorage.getItem('dark-mode') === 'enabled')
                ? 'Світлий режим'
                : 'Темний режим';
        }

        // Початковий стан
        if (localStorage.getItem('dark-mode') === 'enabled') {
            document.body.classList.add('dark-mode');
        }

        updateButtonText();

        btn.addEventListener('click', function(e){
            e.preventDefault();
            document.body.classList.toggle('dark-mode');

            if (document.body.classList.contains('dark-mode'))
                localStorage.setItem('dark-mode', 'enabled');
            else
                localStorage.setItem('dark-mode', 'disabled');

            updateButtonText();
        });

        new MutationObserver(updateButtonText)
            .observe(document.body, { attributes:true, attributeFilter:['class'] });
    });
})();
</script>

</body>
</html>
