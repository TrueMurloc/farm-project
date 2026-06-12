<?php
session_start();
require 'inc_nav.php';
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <title>Дякуємо за звернення</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="assets/general_style.css">
  <link rel="stylesheet" href="assets/style.css">

  <style>
    .thank-box {
      max-width: 600px;
      margin: 60px auto;
      padding: 30px;
      background: #f9f9f9;
      border-radius: 12px;
      text-align: center;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    body.dark-mode .thank-box {
      background: #444;
      color: #fff;
    }

    .thank-box h1 {
      margin-bottom: 15px;
      color: #2e7d32;
    }

    body.dark-mode .thank-box h1 {
      color: #81c784;
    }

    .thank-box p {
      font-size: 16px;
      margin-bottom: 20px;
    }

    .thank-actions {
      display: flex;
      justify-content: center;
      gap: 15px;
      flex-wrap: wrap;
    }
  </style>
</head>
<body>

<?= nav_html() ?>


  <div class="thank-box">
    <h1>Дякуємо! 🌱</h1>

    <p>
      Ваше повідомлення успішно надіслано.<br>
      Ми зв’яжемося з вами найближчим часом.
    </p>

    <div class="thank-actions">
      <a href="index.php" class="btn btn-primary">На головну</a>
      <a href="contacts.php" class="btn btn-secondary">Повернутися до контактів</a>
    </div>
  </div>




</body>
</html>
