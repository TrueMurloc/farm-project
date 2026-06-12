<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

// Перевірка ролі
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'editor'])) {
    die('Доступ заборонено');
}

// Отримуємо ID повідомлення
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: contact_messages.php');
    exit;
}

// Обробка POST -> видалення
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $mysqli->prepare("DELETE FROM ContactMessages WHERE MessageID = ?");
    if (!$stmt) {
        $err = "Помилка БД: " . htmlspecialchars($mysqli->error);
    } else {
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $err = "Помилка видалення: " . htmlspecialchars($stmt->error);
        } else {
            $stmt->close();
            header('Location: contact_messages.php?msg=deleted');
            exit;
        }
        $stmt->close();
    }
}

// Отримати інформацію про повідомлення
$stmt = $mysqli->prepare("SELECT * FROM ContactMessages WHERE MessageID = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$message = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$message) {
    echo "Повідомлення не знайдено.";
    exit;
}

// Темний режим id
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Підтвердження видалення повідомлення</title>
<link rel="stylesheet" href="assets/general_style.css">
<style>
  .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
  .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
  body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
  table.confirm { width:100%; border-collapse:collapse; margin-bottom:12px; }
  table.confirm th { text-align:left; padding:8px; border-bottom:1px solid #eee; width:180px; vertical-align:top; }
  table.confirm td { padding:8px; }
</style>
</head>
<body>


<?= nav_html() ?>

<div class="top-actions">
    <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
</div>

<h2>Підтвердження видалення повідомлення</h2>

<?php if (!empty($err)): ?>
<div style="color:#c00;margin-bottom:10px;"><strong><?= htmlspecialchars($err) ?></strong></div>
<?php endif; ?>

<table class="confirm">
<tr><th>ID</th><td><?= (int)$message['MessageID'] ?></td></tr>
<tr><th>Ім'я</th><td><?= htmlspecialchars($message['Name']) ?></td></tr>
<tr><th>Email</th><td><?= htmlspecialchars($message['Email']) ?></td></tr>
<tr><th>Повідомлення</th><td><?= nl2br(htmlspecialchars($message['Message'])) ?></td></tr>
<tr><th>IP адреса</th><td><?= htmlspecialchars($message['IPAddress']) ?></td></tr>
<tr><th>Браузер</th><td><?= htmlspecialchars($message['UserAgent']) ?></td></tr>
<tr><th>Дата</th><td><?= $message['CreatedAt'] ?></td></tr>
<tr><th>Прочитано</th><td><?= $message['IsRead'] ? 'Так' : 'Ні' ?></td></tr>
</table>

<form method="post" style="display:flex; gap:12px;">
    <button type="submit" class="btn btn-danger" style="padding:8px 12px;">Видалити</button>
    <a href="contact_messages.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">Скасувати</a>
</form>

<!-- Кнопка для позначення прочитаного/непрочитаного -->
<?php if ($message['IsRead']): ?>
    <a href="mark_read.php?id=<?= $message['MessageID'] ?>&action=unread" class="btn btn-warning" style="margin-top:12px;">Позначити як непрочитане</a>
<?php else: ?>
    <a href="mark_read.php?id=<?= $message['MessageID'] ?>&action=read" class="btn btn-success" style="margin-top:12px;">Позначити як прочитане</a>
<?php endif; ?>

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
    if (localStorage.getItem('dark-mode') === 'enabled') document.body.classList.add('dark-mode');
    updateButtonText();
    btn.addEventListener('click', function(e){
      e.preventDefault();
      document.body.classList.toggle('dark-mode');
      if (document.body.classList.contains('dark-mode')) localStorage.setItem('dark-mode','enabled');
      else localStorage.setItem('dark-mode','disabled');
      updateButtonText();
    });
  });
})();
</script>
</body>
</html>
