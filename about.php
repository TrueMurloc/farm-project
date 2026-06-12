<?php
session_start();
require 'inc_nav.php';
// Додати/зняти клас для темного режиму
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <title>Про нас — Родюче поле</title>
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

  <div class="container">
    <h1>Про нас</h1>
    <p>
      Фермерське господарство «Родюче поле» — сімейне господарство, що спеціалізується на
      вирощуванні зернових та технічних культур, впроваджує сучасні агротехнології та
      підтримує місцеву громаду.
    </p>

    <h3>Наша місія</h3>
    <p>Забезпечити стабільне та екологічне виробництво продовольства, впроваджуючи передові практики землеробства.</p>

    <h3>Контакти</h3>
    <p>Телефон: <a href="tel:+380501234567">+380 50 123 45 67</a><br>
       Email: <a href="mailto:info@agroplus.com">info@agroplus.com</a></p>
  </div>

  <footer>
    <div class="container">
      © <?= date('Y') ?> «Родюче поле»
    </div>
  </footer>

  
</body>
</html>
