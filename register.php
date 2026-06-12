<?php
session_start();
require 'db_connect.php';

// Якщо POST не надходить — перенаправити на форму
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register_form.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$requestedRole = trim($_POST['role'] ?? 'viewer');

// Базова валідація
if ($username === '' || $password === '') {
    die("Помилка: заповніть усі поля!");
}

// Перевірка унікальності імені
$sql = "SELECT UserID FROM Users WHERE Username = ?";
$stmt = $mysqli->prepare($sql);
if (!$stmt) { die("DB error: " . htmlspecialchars($mysqli->error)); }
$stmt->bind_param("s", $username);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    $stmt->close();
    ?>
    <!doctype html>
    <html lang="uk">
    <head>
        <meta charset="utf-8">
        <title>Помилка реєстрації</title>

        <link rel="stylesheet" href="assets/style.css">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

        <style>
            body {
                background: #f4f6f8;
            }
            .error-box {
                max-width: 520px;
                margin: 80px auto;
                padding: 30px;
                background: #fff;
                border-radius: 12px;
                box-shadow: 0 10px 25px rgba(0,0,0,.1);
                text-align: center;
            }
        </style>
    </head>
    <body>

    <div class="error-box">
        <h2 class="text-danger">❌ Помилка реєстрації</h2>

        <p class="mt-3">
            Логін <strong><?= htmlspecialchars($username) ?></strong> вже існує.
        </p>

        <p class="text-muted">
            Будь ласка, оберіть інший логін.
        </p>

        <div class="d-flex justify-content-center gap-3 mt-4">
            <a href="register_form.php" class="btn btn-primary">
                🔄 Спробувати ще
            </a>
            <a href="index.php" class="btn btn-secondary">
                🏠 На головну
            </a>
        </div>
    </div>

    </body>
    </html>
    <?php
    exit;
}

$stmt->close();

// Хешування пароля
$hash = password_hash($password, PASSWORD_DEFAULT);

// Роль: якщо викликає адміністратор — дозволяємо значення з форми (перевіряємо допустимі ролі).
// Якщо ж реєстрація публічна (гостьовий користувач), то роль примусово 'viewer'.
$allowed_roles = ['viewer','editor','admin'];

if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
    // адміністратор може вказати роль, але лише допустимі
    $role = in_array($requestedRole, $allowed_roles, true) ? $requestedRole : 'viewer';
} else {
    // публічна реєстрація — завжди viewer
    $role = 'viewer';
}

// Вставка
$sql = "INSERT INTO Users (Username, PasswordHash, Role) VALUES (?, ?, ?)";
$stmt = $mysqli->prepare($sql);
if (!$stmt) { die("DB error: " . htmlspecialchars($mysqli->error)); }
$stmt->bind_param("sss", $username, $hash, $role);
$ok = $stmt->execute();
if (!$ok) {
    $stmt->close();
    die("Помилка запису: " . htmlspecialchars($stmt->error));
}
$stmt->close();
?>
<!doctype html>
<html lang="uk">
<head><meta charset="utf-8"><title>Реєстрація — результат</title><link rel="stylesheet" href="assets/style.css"></head>
<body>
  <h2>Користувача <b><?= htmlspecialchars($username) ?></b> успішно створено!</h2>
  <p>Роль користувача: <b><?= htmlspecialchars($role) ?></b></p>

  <p>
    <a href="register_form.php">Створити ще</a> |
    <a href="index.php">Повернутися на головну</a>
  </p>
</body>
</html>
