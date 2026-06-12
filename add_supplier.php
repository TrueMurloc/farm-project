<?php
// add_supplier.php
session_start();
require 'db_connect.php';

// Перевірка - авторизований користувач
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}

// Перевірка прав
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

$errors = [];
$name = $phone = $email = $stype = $date = "";

// Обробка POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $stype = trim($_POST['service_type'] ?? '');
    $date  = trim($_POST['date'] ?? '');

    if ($name === '') $errors[] = "Вкажіть назву постачальника.";

    if ($date === '') {
        $errors[] = "Вкажіть дату.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors[] = "Дата має бути у форматі YYYY-MM-DD.";
    }

    if (empty($errors)) {
        $stmt = $mysqli->prepare("INSERT INTO Suppliers (Name, Phone, Email, ServiceType, Date) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            $errors[] = $mysqli->error;
        } else {
            $stmt->bind_param('sssss', $name, $phone, $email, $stype, $date);
            if ($stmt->execute()) {
                $stmt->close();
                header('Location: suppliers_list.php');
                exit;
            } else {
                $errors[] = $stmt->error;
            }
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
<title>Додати постачальника</title>

<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">

<style>
    .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
    .dark-btn {
        padding:6px 10px; border-radius:8px;
        border:1px solid #ccc; background:#fff; cursor:pointer;
    }
    body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

    label { display:block; font-weight:600; color:#000; margin-bottom:6px; }
    input, textarea {
        width:100%; padding:8px; border-radius:8px;
        border:1px solid #ccc; margin-bottom:14px;
    }
</style>
</head>

<body>
<div class="container">

    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn">Темний режим</button>
    </div>

    <h2>Додати постачальника</h2>

    <?php if (!empty($errors)): ?>
        <div style="color:#c00;">
            <ul>
                <?php foreach($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">

        <div>
            <label>Назва:</label>
            <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" required>
        </div>

        <div>
            <label>Телефон:</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($phone) ?>">
        </div>

        <div>
            <label>Email:</label>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>">
        </div>

        <div>
            <label>Тип сервісу:</label>
            <input type="text" name="service_type" value="<?= htmlspecialchars($stype) ?>">
        </div>

        <div>
            <label>Дата (YYYY-MM-DD):</label>
            <input type="text" name="date" value="<?= htmlspecialchars($date) ?>" required>
        </div>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" class="btn btn-primary">Додати</button>
            <a href="suppliers_list.php" class="btn btn-secondary">Скасувати</a>
        </div>

    </form>
</div>

<script>
(function(){
    var id = <?= json_encode($darkToggleId) ?>;
    var btn = document.getElementById(id);

    function update() {
        btn.textContent =
            document.body.classList.contains("dark-mode")
            ? "Світлий режим"
            : "Темний режим";
    }

    if (localStorage.getItem("dark-mode") === "enabled")
        document.body.classList.add("dark-mode");

    update();

    btn.addEventListener("click", function(){
        document.body.classList.toggle("dark-mode");
        localStorage.setItem("dark-mode",
            document.body.classList.contains("dark-mode") ? "enabled" : "disabled"
        );
        update();
    });
})();
</script>

</body>
</html>
