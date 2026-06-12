<?php
session_start();
require 'db_connect.php';

// ✔ правильна перевірка
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// --- підтвердження виходу ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit;
}

// --- дані з сесії ---
$userId   = (int)$_SESSION['user_id'];
$username = $_SESSION['username'] ?? '—';
$role     = $_SESSION['role'] ?? 'user';

// --- отримуємо імʼя та email з БД ---
$fullName = '—';
$email    = '—';

$stmt = $mysqli->prepare("SELECT FullName, Email FROM Users WHERE UserID = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        if (!empty($row['FullName'])) $fullName = $row['FullName'];
        if (!empty($row['Email']))    $email    = $row['Email'];
    }
    $stmt->close();
}

// Пароль — тільки зірочки
$maskedPassword = '********';

// --- темний режим ---
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Підтвердження виходу</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
.top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
.dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

.confirm-text {
    color: #000;
}
body.dark-mode .confirm-text {
    color: #000; /* залишаємо чорним навіть у темному режимі */
}

table.info { width:100%; border-collapse:collapse; margin:20px 0; }
table.info th { text-align:left; width:200px; padding:8px; border-bottom:1px solid #ddd; }
table.info td { padding:8px; border-bottom:1px solid #ddd; }
.actions { display:flex; gap:12px; margin-top:20px; }
</style>
</head>
<body>
<div class="container">

<!-- 🔹 Темний режим -->
<div class="top-actions">
    <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
</div>

<h2>Підтвердження виходу з акаунта</h2>
<p class="confirm-text">Ви впевнені, що хочете вийти?</p>


<table class="info">
<tr><th>Імʼя</th><td><?= htmlspecialchars($fullName) ?></td></tr>
<tr><th>Логін</th><td><?= htmlspecialchars($username) ?></td></tr>
<tr><th>Email</th><td><?= htmlspecialchars($email) ?></td></tr>
<tr><th>Роль</th><td><?= htmlspecialchars($role) ?></td></tr>
<tr><th>Пароль</th><td><?= $maskedPassword ?></td></tr>
</table>

<div class="actions">
<form method="post">
<button type="submit" name="confirm_logout" class="btn btn-danger">Вийти</button>
</form>
<a href="index.php" class="btn btn-secondary">Повернутися</a>
</div>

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

    if (localStorage.getItem('dark-mode') === 'enabled') {
      document.body.classList.add('dark-mode');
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

    new MutationObserver(updateButtonText)
      .observe(document.body, { attributes:true, attributeFilter:['class'] });
  });
})();
</script>
</body>
</html>
