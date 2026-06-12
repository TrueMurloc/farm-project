<?php
require 'db_connect.php';

// Задайте тут логін/пароль, які хочете створити
$username = 'farm_user';
$password = 'qwerty123';
$fullName = 'Юзер';

// Перевірка чи існує вже
$stmt = $mysqli->prepare("SELECT UserID FROM Users WHERE Username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    echo "Користувач $username вже існує.\n";
    exit;
}
$stmt->close();

// Хешуємо пароль
$hash = password_hash($password, PASSWORD_DEFAULT);

// Вставляємо
$stmt2 = $mysqli->prepare("INSERT INTO Users (Username, PasswordHash, FullName) VALUES (?, ?, ?)");
if (!$stmt2) {
    echo "Помилка підготовки запиту: " . $mysqli->error;
    exit;
}
$stmt2->bind_param('sss', $username, $hash, $fullName);
if ($stmt2->execute()) {
    echo "Користувача $username успішно створено. Тепер можете увійти у формі логіну.\n";
} else {
    echo "Помилка вставки: " . $stmt2->error;
}
$stmt2->close();
$mysqli->close();
