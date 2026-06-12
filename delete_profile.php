<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login_form.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = null;

// ⬇ ДОДАЛИ Password
$stmt = $mysqli->prepare(
    "SELECT Username, Email, FullName, Role, PasswordHash FROM Users WHERE UserID=?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    // 🔐 перевірка паролю
    if (!password_verify($password, $user['PasswordHash'])) {
        $error = "❌ Неправильний пароль. Видалення скасовано.";
    } else {
        // ✅ пароль правильний → видаляємо
        $del = $mysqli->prepare("DELETE FROM Users WHERE UserID=?");
        $del->bind_param("i", $user_id);
        $del->execute();
        $del->close();

        session_destroy();
        header("Location: index.php");
        exit;
    }
}
?>
<!doctype html>
<html lang="uk">

<?= nav_html() ?>

<head>
<meta charset="utf-8">
<title>Видалення профілю</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body.dark-mode { background:#2b2b2b; color:#fff; }
body.dark-mode .container { background:#3a3a3a; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('dark-mode') === 'enabled') {
        document.body.classList.add('dark-mode');
    }
});
</script>
</head>

<body>
<div class="container mt-5 p-4 rounded">

<h2 class="text-danger">Видалення профілю</h2>

<p><strong>Логін:</strong> <?= htmlspecialchars($user['Username']) ?></p>
<p><strong>ПІБ:</strong> <?= htmlspecialchars($user['FullName']) ?></p>
<p><strong>Email:</strong> <?= htmlspecialchars($user['Email']) ?></p>
<p><strong>Роль:</strong> <?= htmlspecialchars($user['Role']) ?></p>

<p class="text-danger mt-3">
⚠ Цю дію неможливо скасувати. Для підтвердження введіть пароль.
</p>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="mt-3">
    <div class="mb-3">
        <label for="password" class="form-label"><strong>Пароль</strong></label>
        <input type="password" name="password" id="password"
               class="form-control" required autocomplete="current-password">
    </div>

    <button class="btn btn-danger">Підтвердити видалення</button>
    <a href="profile.php" class="btn btn-secondary">Скасувати</a>
</form>

</div>
</body>
</html>
