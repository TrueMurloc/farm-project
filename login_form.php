<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Авторизація</title>

    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/login_style.css">

    <style>
        .auth-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .auth-actions button,
        .auth-actions a {
            flex: 1;
            text-align: center;
            padding: 10px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 15px;
        }

        .back-btn {
            background: #6c757d;
            color: #fff;
        }

        .back-btn:hover {
            background: #5a6268;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="auth-wrapper">
    <h2>Авторизація</h2>

    <!-- Форма логіну -->
    <form method="post" action="login.php" class="auth-form">

        <label>
            Логін:
            <input type="text" name="username" required>
        </label>

        <label>
            Пароль:
            <input type="password" name="password" required>
        </label>

        <div class="auth-actions">
            <button type="submit">Увійти</button>
            <a href="index.php" class="back-btn">Повернутися</a>
        </div>

    </form>
</div>

</body>
</html>
