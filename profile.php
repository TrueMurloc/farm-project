<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login_form.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $mysqli->prepare(
    "SELECT Username, Email, FullName, Role FROM Users WHERE UserID = ? LIMIT 1"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();
?>
<!doctype html>
<html lang="uk">
<?= nav_html() ?>
<head>
<meta charset="utf-8">
<title>Ваш профіль</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">

<style>
body.dark-mode {
    background:#2b2b2b;
    color:#fff;
}
body.dark-mode .card,
body.dark-mode .container {
    background:#3a3a3a;
}
body.dark-mode .form-control {
    background:#444;
    color:#fff;
    border-color:#666;
}
body.dark-mode .form-control:disabled {
    background:#555;
    color:#ccc;
}
</style>

<script>
document.addEventListener('DOMContentLoaded',function(){
    if(localStorage.getItem('dark-mode')==='enabled'){
        document.body.classList.add('dark-mode');
    }
});
</script>
</head>

<body>
<div class="container mt-5">

<h2>Ваш профіль</h2>

<div class="mb-3">
    <label class="form-label"><strong>Логін</strong></label>
    <input class="form-control" value="<?=htmlspecialchars($user['Username'])?>" disabled>
</div>

<div class="mb-3">
    <label class="form-label"><strong>ПІБ</strong></label>
    <input class="form-control" value="<?=htmlspecialchars($user['FullName'])?>" disabled>
</div>

<div class="mb-3">
    <label class="form-label"><strong>Email</strong></label>
    <input class="form-control" value="<?=htmlspecialchars($user['Email'])?>" disabled>
</div>

<div class="mb-3">
    <label class="form-label"><strong>Роль</strong></label>
    <input class="form-control" value="<?=htmlspecialchars($user['Role'])?>" disabled>
</div>

<div class="d-flex gap-2">
    <a href="edit_profile.php" class="btn btn-primary">Редагувати</a>
    <a href="delete_profile.php" class="btn btn-danger">Видалити</a>
    <a href="index.php" class="btn btn-secondary">На головну</a>
</div>

</div>
</body>


</html>
