<?php
session_start();
?>
<?php

require 'db_connect.php';

/* === ЗАВАНТАЖЕННЯ НОВИН === */
$news = [];

$sql = "
    SELECT 
        Title,
        Image,
        TargetPage,
        SearchValue,
        CreatedAt,
        NewsDate
    FROM News
    ORDER BY CreatedAt DESC
    LIMIT 6
";

if ($res = $mysqli->query($sql)) {
    while ($row = $res->fetch_assoc()) {
        $news[] = $row;
    }
    $res->free();
}
?>

<?php if (empty($news)): ?>
    <p class="text-muted">Новин поки що немає</p>
<?php else: ?>
    <?php foreach ($news as $n): ?>
        
    <?php endforeach; ?>
<?php endif; ?>


<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Родюче поле — Адмін-панель</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Функція для підтвердження виходу
        function confirmLogout(e) {
            e.preventDefault();
            if (confirm('Ви дійсно хочете вийти з системи?')) {
                window.location.href = 'logout.php';
            }
        }

        // Функція для перемикання темного режиму
        function toggleDarkMode() {
            const body = document.body;
            body.classList.toggle('dark-mode');

            // Зберігаємо налаштування темного режиму у localStorage
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('dark-mode', 'enabled');
            } else {
                localStorage.setItem('dark-mode', 'disabled');
            }
        }

        // При завантаженні сторінки перевіряємо, чи активовано темний режим
        window.onload = function() {
            const darkModeStatus = localStorage.getItem('dark-mode');
            if (darkModeStatus === 'enabled') {
                document.body.classList.add('dark-mode');
            }
        };
    </script>

    <link rel="stylesheet" href="assets/news_style.css">

    <style>
        /* перемістив основні стилі з попереднього файлу + мінімальні правки для sticky footer */

        :root{
            --brand-1: #2e7d32;
            --brand-2: #4caf50;
            --brand-3: #81c784;
            --accent: #28a745;
            --muted: #f8f9fa;
            --text-dark: #222;
        }

        html, body {
            height: 100%;
            margin: 0;
        }

        /* NEW: сторінка як флекс-контейнер щоб футер був внизу */
        .page-wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* основний контент, який буде розтягуватися */
        main.site-main {
            flex: 1 0 auto;
            padding-bottom: 20px; /* невеликий відступ перед футером */
        }

        header {
            background: linear-gradient(90deg, var(--brand-1), var(--brand-2));
            color: white;
            padding: 15px 0;
            text-align: center;
            font-size: 28px;
            font-weight: bold;
            position: relative;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        header .logo {
            position: absolute;
            left: 25px;
            top: 10px;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        header .logo img { height: 50px; width: auto; background: transparent; border: none; }

        body.dark-mode { background-color: #333; color: #fff; }
        body.dark-mode header { background: linear-gradient(90deg, #4caf50, #81c784); }
        body.dark-mode .dropdown-menu { background-color: #444; }
        body.dark-mode .dropdown-menu a { color: #fff; }
        body.dark-mode .dropdown-menu a:hover { color: #4caf50; background-color: #555; }
        body.dark-mode .dropdown-toggle { color: #fff; background-color: #333; border: 1px solid #555; }
        body.dark-mode .dropdown-toggle:focus { box-shadow: none; }

        .top-right { position: absolute; top: 15px; right: 25px; }

        form { display: flex; gap: 10px; margin-bottom: 25px; }
        input.search-input { flex: 1; padding: 10px 15px; border-radius: 8px; border: 1px solid #ccc; font-size: 16px; transition: all 0.3s ease; }
        input.search-input:focus { border-color: #56ab2f; box-shadow: 0 0 10px rgba(86,171,47,0.4); outline: none; }

        button.search-btn {
            padding: 10px 20px; font-size: 16px;
            background: linear-gradient(135deg, var(--brand-1), var(--brand-2));
            color: white; border: none; border-radius: 8px; cursor: pointer; transition: all 0.3s ease;
        }
        button.search-btn:hover { background: linear-gradient(135deg, var(--brand-2), var(--brand-3)); transform: scale(1.03); }

        .menu a { transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .menu a:hover { transform: scale(1.03); box-shadow: 0 0 10px rgba(0,0,0,0.12); }
        .news-card { transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .news-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.12); }
        .news-card img { transition: transform 0.3s ease; }
        .news-card:hover img { transform: scale(1.03); }
        body.dark-mode .news-card { background-color: #444; }
        body.dark-mode .news-card .card-body { color: #fff; }

        .news-date { font-size: 14px; color: #777; margin-top: 10px; }

        /* Footer styles (kept) */
        footer{
            margin-top:30px;
            color: #fff;
            background: linear-gradient(180deg, var(--brand-2), var(--brand-1));
            padding: 26px 0;
            font-size: 14px;
            border-top: 3px solid rgba(0,0,0,0.05);
            flex-shrink: 0; /* important for sticky footer */
        }

        .footer-inner {
            max-width:1100px;
            margin:0 auto;
            padding:0 16px;
            display:flex;
            gap:16px;
            align-items:flex-start;
            justify-content:space-between;
            flex-wrap:wrap;
        }

        .footer-block { min-width:180px; flex: 1 1 220px; }
        .footer-brand { font-weight:700; font-size:16px; margin-bottom:6px; display:flex; align-items:center; gap:10px; }
        .footer-brand img { height:40px; }
        .footer-contact a { color: rgba(255,255,255,0.95); text-decoration: none; }
        .footer-contact a:hover { color: #e8f5e9; text-decoration: underline; }
        .footer-links { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
        .footer-links a { color: rgba(255,255,255,0.95); text-decoration:none; padding:6px 8px; border-radius:6px; }
        .footer-links a:hover { background: rgba(255,255,255,0.06); color:#fff; }
        .footer-social { display:flex; align-items:center; gap:10px; flex-wrap:nowrap; white-space:nowrap; }
        .footer-social a { color: #fff; text-decoration:none; font-weight:600; padding:6px 8px; border-radius:6px; display:inline-flex; align-items:center; gap:8px; }
        .footer-social a:hover { background: rgba(255,255,255,0.06); color:#fff; }

        @media (max-width: 768px) {
            header { font-size:24px; }
            .footer-inner { flex-direction:column; gap:12px; align-items:flex-start; }
            .footer-block { width:100%; }
        }
    </style>
</head>
<body>
<div class="page-wrapper"><!-- NEW: wrapper for sticky footer -->

<header>
    <a href="index.php" class="logo">
        <img src="assets/img/logo.png" alt="Логотип">
    </a>
    Фермерське господарство «Родюче поле»

    <div class="top-right">
        <div class="dropdown">
            <button class="btn btn-secondary dropdown-toggle"
                    type="button"
                    data-bs-toggle="dropdown">
                Меню
            </button>

            <ul class="dropdown-menu dropdown-menu-end">
    <?php if (!isset($_SESSION['user_id'])): ?>

        <li><a class="dropdown-item" href="login_form.php">🔑 Увійти</a></li>
        <li><a class="dropdown-item" href="register_form.php">📝 Реєстрація</a></li>

    <?php else: ?>

        <li><a class="dropdown-item" href="profile.php">👤 Профіль</a></li>
        <li><a class="dropdown-item" href="service_order_add.php">➕ Замовити послугу</a></li>
        <li><a class="dropdown-item text-danger" href="logout.php" onclick="return confirm('Ви дійсно хочете вийти?')">🚪 Вийти</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="#" onclick="toggleDarkMode();return false;">🌙 Темний режим</a></li>

        <?php if (isset($_SESSION['role']) && $_SESSION['role']==='admin'): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="register_form.php">👑 Реєстрація користувача</a></li>
        <?php endif; ?>

        <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin','editor'])): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="news_list.php">📰 Керування новинами</a></li>

            <li><a class="dropdown-item" href="news_add.php">➕ Додати новину</a></li>
            <li><a class="dropdown-item" href="contact_messages.php">📩 Повідомлення від користувачів</a></li>

        <?php endif; ?>

    <?php endif; ?>
</ul>

        </div>
    </div>
</header>

<main class="site-main"><!-- NEW: main grows -->
<div class="container">

    <h3>Обрати розділ:</h3>
    <ul class="menu list-unstyled d-flex flex-wrap gap-3">
        <li><a href="farmers_list.php" class="btn btn-primary">Фермери / Працівники</a></li>
        <li><a href="plots_list.php" class="btn btn-primary">Ділянки</a></li>
        <li><a href="accruals_list.php" class="btn btn-primary">Нарахування / Витрати</a></li>
        <li><a href="payments_list.php" class="btn btn-primary">Платежі / Витрати</a></li>
        <li><a href="requests_list.php" class="btn btn-primary">Заявки / Роботи</a></li>
        <li><a href="reports.php" class="btn btn-primary">Звіти</a></li>
        <li><a href="suppliers_list.php" class="btn btn-primary">Постачальники</a></li>
        <li><a href="inventory_list.php" class="btn btn-primary">Матеріали / Склад</a></li>
        <li><a href="equipment_list.php" class="btn btn-primary">Техніка</a></li>
        <li><a href="equipment_maintenance_list.php" class="btn btn-primary">ТО обладнання</a></li>
        <li><a href="harvests_list.php" class="btn btn-primary">Врожай</a></li>
        <li><a href="contracts_list.php" class="btn btn-primary">Договори</a></li>
        <li><a href="service_orders_list.php" class="btn btn-primary">Послуги</a> </li>
    </ul>

    <form method="get" action="search.php">
        <div class="input-group">
            <input class="form-control search-input" type="search" name="q" placeholder="Введіть пошуковий запит...">
            <button class="btn btn-success search-btn" type="submit">Шукати</button>
        </div>
    </form>

</div>




<div class="container news-section">
    <h3>Останні новини</h3>
    <div class="row g-3">

    <?php foreach ($news as $n): 
        $url = $n['TargetPage'] . '?search=' . rawurlencode($n['SearchValue']);
    ?>
        <div class="col-md-4">
            <div class="card news-card">
                <a href="<?= htmlspecialchars($url) ?>">
                    <img src="<?= htmlspecialchars($n['Image'] ?: 'assets/img/news_default.jpg') ?>"
                         class="card-img-top" alt="Новина">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($n['Title']) ?></h5>
                        <p class="news-date">
                            <?= date('d.m.Y', strtotime($n['NewsDate'])) ?>
                        </p>
                    </div>
                </a>
            </div>
        </div>
    <?php endforeach; ?>

    </div>
</div>


</main><!-- /site-main -->

<!-- Footer -->
<footer>
    <div class="footer-inner">
        <div class="footer-block">
            <div class="footer-brand">
                <img src="assets/img/logo.png" alt="Логотип Родюче поле">
                <div>
                    <div style="font-size:15px;">Фермерське господарство</div>
                    <div style="font-weight:900;">«Родюче поле»</div>
                </div>
            </div>
            <div class="footer-contact small">
                <div>Тел: <a>+380 50 123 45 67</a></div>
                <div>Email: <a>info@rodyuchepole.com</a></div>
                <div class="small mt-2">Адреса: Україна, Київська обл., с. Пшеничне, вул. Центральна, 25</div>
            </div>
        </div>

        <div class="footer-block">
            <div style="font-weight:700; margin-bottom:8px;">Корисна іфнормація</div>
            <div class="footer-links small">
                <a href="about.php">Про нас</a>
                <a href="services.php">Послуги</a>
                <a href="contact.php">Контакти</a>
                <a href="terms.php">Умови</a>
                <a href="privacy.php">Політика конфіденціальності</a>
            </div>
            <div style="margin-top:10px; font-size:13px; color:rgba(255,255,255,0.9);">Дата створення сайту: Листопад 2025</div>
        </div>

        <div class="footer-block" style="text-align:right;">
            <div style="font-weight:700; margin-bottom:8px;">Слідкуйте за нами</div>
            <div class="footer-social">
                <a href="https://www.facebook.com/rodyuchepole" target="_blank" rel="noopener noreferrer">Facebook</a>
                <a href="https://www.instagram.com/rodyuchepole" target="_blank" rel="noopener noreferrer">Instagram</a>
                <a href="https://www.linkedin.com/company/rodyuchepole" target="_blank" rel="noopener noreferrer">LinkedIn</a>
            </div>
            <div style="margin-top:10px; font-size:13px; color:rgba(255,255,255,0.9);">© 2025 «Родюче поле»</div>
        </div>
    </div>
</footer>

</div><!-- /page-wrapper -->

<script>
    // Ініціалізація темного режиму з localStorage (якщо ще не відбулося)
    (function(){
        try {
            if (localStorage.getItem('dark-mode') === 'enabled') {
                document.body.classList.add('dark-mode');
            }
        } catch(e){}
    })();
</script>

</body>
</html>
