<?php
session_start();

// Якщо користувач авторизований та має роль admin, він може вказати роль новому користувачу.
// Якщо користувач не авторизований, форма дозволяє публічну реєстрацію з роллю viewer.

$isAdmin = (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin');
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Реєстрація нового користувача</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/login_style.css">

    <style>
        /* Стилі для кнопки назад */
        .back-button {
            display: inline-block;
            padding: 10px 20px;
            margin-top: 20px;
            text-decoration: none;
            background-color: #4caf50; /* зелений фон */
            color: white;
            border-radius: 5px;
            text-align: center;
            font-size: 16px;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        .back-button:hover {
            background-color: #388e3c; /* темніший зелений */
            transform: scale(1.05);
        }

        .back-button:active {
            background-color: #2c6c2e; /* ще темніший зелений */
        }
    </style>
</head>
<body>

<div class="auth-wrapper">
    <h2>Реєстрація нового користувача</h2>

    <!-- Форма реєстрації -->
    <form method="post" action="register.php" class="auth-form">
        <label>
            Логін:
            <input type="text" name="username" required>
        </label>

        <label>
            Пароль:
            <input type="password" name="password" required>
        </label>

        <?php if ($isAdmin): ?>
            <label>
                Роль (якщо адміністратор):
                <select name="role">
                    <option value="viewer">viewer (звичайний користувач)</option>
                    <option value="editor">editor (може редагувати)</option>
                    <option value="admin">admin (повні права)</option>
                </select>
            </label>
        <?php else: ?>
            <!-- Гості реєструються тільки як viewer (не показуємо селект) -->
            <input type="hidden" name="role" value="viewer">
            <p>Після реєстрації Ви отримаєте роль <strong>viewer</strong>.</p>
        <?php endif; ?>

        <button type="submit">Створити</button>
    </form>

    <!-- Кнопка назад -->
    <p><a href="index.php" class="back-button">⟵ Назад</a></p>
</div>

</body>
</html>
