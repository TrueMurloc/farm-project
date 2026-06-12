<?php
session_start();
require 'db_connect.php';




$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Заповніть усі поля.";
    } else {

        $sql = "SELECT UserID, Username, PasswordHash, Role 
                FROM Users 
                WHERE Username = ? 
                LIMIT 1";

        $stmt = $mysqli->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res->num_rows === 1) {
                $user = $res->fetch_assoc();

                if (password_verify($password, $user['PasswordHash'])) {
                    // ✅ Успішний логін
                    session_regenerate_id(true);

                    $_SESSION['user_id']  = (int)$user['UserID'];
                    $_SESSION['username'] = $user['Username'];
                    $_SESSION['role']     = strtolower($user['Role'] ?? 'user');

                    header("Location: index.php");
                    exit;
                }
            }
            $stmt->close();
        }

        // ❌ Загальна помилка (без розкриття деталей)
        $error = "Невірний логін або пароль.";
    }
}
?>

<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Помилка входу</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: linear-gradient(135deg, #2e7d32, #81c784);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-error-box {
    background: #ffffff;
    padding: 35px;
    border-radius: 15px;
    max-width: 420px;
    width: 100%;
    box-shadow: 0 15px 35px rgba(0,0,0,0.25);
    text-align: center;
}

.login-error-box h2 {
    color: #dc3545;
    margin-bottom: 15px;
}

.login-error-box p {
    font-size: 16px;
}

body.dark-mode {
    background: linear-gradient(135deg, #1f1f1f, #3a3a3a);
    color: #fff;
}

body.dark-mode .login-error-box {
    background: #2b2b2b;
    color: #fff;
}

body.dark-mode .btn-secondary {
    background-color: #555;
    border-color: #555;
}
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

<div class="login-error-box">
    <h2>❌ Помилка входу</h2>

    <p class="mb-3">
        <?= htmlspecialchars($error ?? 'Невідома помилка') ?>
    </p>

    <a href="login_form.php" class="btn btn-secondary w-100 mb-2">
        🔐 Повернутися до входу
    </a>

    <a href="register_form.php" class="btn btn-outline-success w-100">
        📝 Зареєструватися
    </a>
</div>

</body>
</html>
