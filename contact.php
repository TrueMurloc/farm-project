<?php
session_start();
require 'inc_nav.php';
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <title>Контакти — Родюче поле</title>
  <link rel="stylesheet" href="assets/general_style.css">
  <link rel="stylesheet" href="assets/style.css">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    /* Темний режим */
body.dark-mode {
    background-color: #333; /* Темний фон */
    color: #fff; /* Білий текст за замовчуванням */
}

body.dark-mode h1, 
body.dark-mode h2, 
body.dark-mode h3, 
body.dark-mode p, 
body.dark-mode li, 
body.dark-mode table {
    color: black; /* Чорний колір тексту у темному режимі */
}

body.dark-mode a {
    color: #4caf50; /* Колір посилань */
    text-decoration: none; /* Прибрати підкреслення */
}

body.dark-mode a:hover {
    color: #81c784; /* Колір посилання при наведенні */
}

body.dark-mode footer {
    background-color: #444; /* Темний фон футера */
    color: black; /* Чорний колір тексту у футері */
}

body.dark-mode footer .container {
    color: black; /* Чорний колір тексту всередині футера */
}

body.dark-mode .table {
    background-color: #555; /* Темніший фон для таблиці */
}

body.dark-mode .btn {
    background-color: #4caf50; /* Колір кнопок */
    color: white;
}

body.dark-mode .btn:hover {
    background-color: #81c784;
}

/* Прибираємо зелений фон навколо посилань у телефонах і email */
a {
    background-color: transparent; /* Задати прозорий фон */
    color: inherit; /* Використовувати колір тексту по замовчуванню */
    text-decoration: none; /* Прибрати підкреслення */
}

a:hover {
    color: #81c784; /* Можна змінити колір при наведенні, якщо треба */
}

/* Чорний колір для лейблів у темному режимі */
body.dark-mode label {
    color: black; /* Чорний колір для тексту лейблів */
}
  </style> 
</head>
<body>
  <?= nav_html() ?>

  <div class="container">
    <h1>Контакти</h1>

    <p>Телефон: <a href="tel:+380501234567">+380 50 123 45 67</a></p>
    <p>Email: <a href="mailto:info@rodyuchepole.com">info@rodyuchepole.com</a></p>

    <h3>Адреса</h3>
    <p>Україна, Київська обл., с. Пшеничне, вул. Центральна, 25</p>

    <h3>Форма зворотного зв'язку</h3>
    <form method="post" action="contact_send.php" style="max-width:640px;">
      <label>Ваше ім'я:<br><input type="text" name="name" required style="width:100%;padding:8px;margin-bottom:8px;"></label>
      <label>Email:<br><input type="email" name="email" required style="width:100%;padding:8px;margin-bottom:8px;"></label>
      <label>Повідомлення:<br><textarea name="message" rows="6" required style="width:300%;padding:8px;margin-bottom:8px;"></textarea></label>
      <button type="submit" class="btn btn-primary">Відправити</button>
    </form>
  </div>

  <footer>
    <div class="container">
      © <?= date('Y') ?> «Родюче поле»
    </div>
  </footer>
</body>
</html>
