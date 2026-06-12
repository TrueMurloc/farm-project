<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login_form.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ⬇ Дістаємо роль
$stmt = $mysqli->prepare(
    "SELECT Username, Email, FullName, Role FROM Users WHERE UserID=?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);

    // ⬇ логін дозволено міняти ТІЛЬКИ viewer
    $newUsername = $user['Username'];
    if ($user['Role'] === 'viewer' && isset($_POST['username'])) {
        $newUsername = trim($_POST['username']);

        if ($newUsername === '') {
            $error = "Логін не може бути порожнім.";
        } else {
            // перевірка унікальності логіну
            $check = $mysqli->prepare(
                "SELECT UserID FROM Users WHERE Username=? AND UserID<>?"
            );
            $check->bind_param("si", $newUsername, $user_id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $error = "Такий логін вже існує.";
            }
            $check->close();
        }
    }

    if (!$error) {
        if ($user['Role'] === 'viewer') {
            $upd = $mysqli->prepare(
                "UPDATE Users SET Username=?, FullName=?, Email=? WHERE UserID=?"
            );
            $upd->bind_param("sssi", $newUsername, $fullname, $email, $user_id);
        } else {
            $upd = $mysqli->prepare(
                "UPDATE Users SET FullName=?, Email=? WHERE UserID=?"
            );
            $upd->bind_param("ssi", $fullname, $email, $user_id);
        }

        $upd->execute();
        $upd->close();

        // оновлюємо дані локально
        $user['Username'] = $newUsername;
        $user['FullName'] = $fullname;
        $user['Email']    = $email;

        $_SESSION['username'] = $newUsername;

        $msg = "Профіль успішно оновлено!";
    }
}
?>
<!doctype html>
<html lang="uk">
<?= nav_html() ?>
<head>
<meta charset="utf-8">
<title>Редагування профілю</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body.dark-mode{background:#2b2b2b;color:#fff;}
body.dark-mode .container{background:#3a3a3a;}
body.dark-mode .form-control{
    background:#444;color:#fff;border-color:#666;
}
</style>

<script>
document.addEventListener('DOMContentLoaded',()=>{
    if(localStorage.getItem('dark-mode')==='enabled'){
        document.body.classList.add('dark-mode');
    }
});
</script>
</head>

<body>
<div class="container mt-5 p-4 rounded">

<h2>Редагування профілю</h2>

<?php if($msg): ?>
<div class="alert alert-success"><?= $msg ?></div>
<?php endif; ?>

<?php if($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="post">

<?php if ($user['Role'] === 'viewer'): ?>
<div class="mb-3">
    <label class="form-label">Логін</label>
    <input name="username" class="form-control"
           value="<?= htmlspecialchars($user['Username']) ?>" required>
</div>
<?php endif; ?>

<div class="mb-3">
    <label class="form-label">ПІБ</label>
    <input name="fullname" class="form-control"
           value="<?= htmlspecialchars($user['FullName']) ?>" required>
</div>

<div class="mb-3">
    <label class="form-label">Email</label>
    <input name="email" class="form-control"
           value="<?= htmlspecialchars($user['Email']) ?>" required>
</div>

<p class="text-muted small">
Роль: <strong><?= htmlspecialchars($user['Role']) ?></strong>
</p>

<button class="btn btn-primary">Зберегти</button>
<a href="profile.php" class="btn btn-secondary">Назад</a>

</form>

</div>
</body>
</html>
