<?php
session_start();
require 'inc_nav.php';
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <title>Політика конфіденційності — Родюче поле</title>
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

  </style> 
</head>
<body>
  <?= nav_html() ?>

  <div class="container" style="padding:20px 0;">
    <h1>Політика конфіденційності</h1>

    <p>Ми поважаємо вашу приватність. Ця сторінка описує які дані ми збираємо та як їх використовуємо.</p>

    <h3>Збір даних</h3>
    <p>Ми можемо зберігати: ім'я, email, телефон (якщо ви їх надали при реєстрації або у формі зворотного зв'язку).</p>

    <h3>Контакт</h3>
    <p>Якщо маєш питання щодо конфіденційності — напиши на info@rodyuchepole.com</p>
  </div>

  <footer style="margin-top:30px;">
    <div class="container" style="padding:16px 0;color:#666;border-top:1px solid #eee;">
      © <?= date('Y') ?> «Родюче поле»
    </div>
  </footer>
</body>
</html>
