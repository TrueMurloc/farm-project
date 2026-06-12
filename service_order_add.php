<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$userFullName = '';
$userEmail = '';

if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];

    $stmt = $mysqli->prepare("
        SELECT FullName, Email
        FROM Users
        WHERE UserID = ?
        LIMIT 1
    ");
    if ($stmt) {
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $stmt->bind_result($userFullName, $userEmail);
        $stmt->fetch();
        $stmt->close();
    }
}


$success = '';
$error = '';

// Обробка POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $serviceType = trim($_POST['service_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $userId = $_SESSION['user_id'] ?? null;

    if ($fullName === '' || $phone === '') {
        $error = "ПІБ та телефон обовʼязкові.";
    } else {
        $stmt = $mysqli->prepare("
            INSERT INTO service_orders
            (UserID, FullName, Phone, Email, ServiceType, Description)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if (!$stmt) {
            $error = "DB error: " . htmlspecialchars($mysqli->error);
        } else {
            $stmt->bind_param(
                "isssss",
                $userId,
                $fullName,
                $phone,
                $email,
                $serviceType,
                $description
            );
            if ($stmt->execute()) {
                $success = "Замовлення успішно надіслано!";
            } else {
                $error = "Помилка збереження.";
            }
            $stmt->close();
        }
    }
}

// --- Темний режим ---
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Замовлення послуг</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
      .top-actions {
          display:flex;
          justify-content:flex-end;
          gap:10px;
          margin-bottom:10px;
      }
      .dark-btn {
          padding:6px 10px;
          border-radius:8px;
          border:1px solid #ccc;
          background:#fff;
          cursor:pointer;
      }
      body.dark-mode .dark-btn {
          background:#444;
          color:#fff;
          border-color:#555;
      }
    </style>
</head>
<body>


<div class="container">

    <div class="top-actions">
        <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">
            Темний режим
        </button>
    </div>

    <h2>Замовлення послуг</h2>

    <?php if ($success): ?>
        <div style="color:#0a7a28;margin-bottom:10px;">
            <strong><?= htmlspecialchars($success) ?></strong>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div style="color:#c00;margin-bottom:10px;">
            <strong><?= htmlspecialchars($error) ?></strong>
        </div>
    <?php endif; ?>

    <form method="post" class="gen-form">

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">ПІБ *</label>
            <input type="text" name="full_name" required
                   value="<?= htmlspecialchars($userFullName) ?>"
                   style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

        <div style="display:flex;gap:12px;margin-bottom:10px;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
                <label style="display:block;font-weight:600;color:#000;">Телефон *</label>
                <input type="text" name="phone" required
                       style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
            </div>
            <div style="flex:1;min-width:200px;">
                <label style="display:block;font-weight:600;color:#000;">Email</label>
                <input type="email" name="email"
                value="<?= htmlspecialchars($userEmail) ?>"
                       style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
            </div>
        </div>

        <div style="margin-bottom:10px;">
            <label style="display:block;font-weight:600;color:#000;">Тип послуги *</label>
            <select name="service_type" required
                    style="width:260px;padding:8px;border-radius:8px;border:1px solid #ccc;">
                <option value="Обробіток ґрунту">Обробіток ґрунту</option>
                <option value="Технічне обслуговування">Технічне обслуговування</option>
                <option value="Постачання матеріалів">Постачання матеріалів</option>
                <option value="Консультації">Консультації</option>
                <option value="Інше">Інше</option>
            </select>
        </div>

        <div style="margin-bottom:12px;">
            <label style="display:block;font-weight:600;color:#000;">Опис</label>
            <textarea name="description" rows="5"
                      style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;"></textarea>
        </div>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Надіслати</button>
            <a href="service_orders_list.php" class="btn btn-secondary"
               style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">
                Скасувати
            </a>
        </div>

    </form>
</div>

<script>
(function(){
    var darkToggleId = <?= json_encode($darkToggleId) ?>;

    document.addEventListener('DOMContentLoaded', function(){
        var btn = document.getElementById(darkToggleId);
        if (!btn) return;

        function updateText(){
            btn.textContent =
                document.body.classList.contains('dark-mode')
                ? 'Світлий режим'
                : 'Темний режим';
        }

        if (localStorage.getItem('dark-mode') === 'enabled') {
            document.body.classList.add('dark-mode');
        }

        updateText();

        btn.addEventListener('click', function(){
            document.body.classList.toggle('dark-mode');
            localStorage.setItem(
                'dark-mode',
                document.body.classList.contains('dark-mode')
                    ? 'enabled'
                    : 'disabled'
            );
            updateText();
        });
    });
})();
</script>

</body>
</html>
