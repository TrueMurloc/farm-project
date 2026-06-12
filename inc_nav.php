<?php
// inc_nav.php
// Функція nav_html() не стартує сесію — сесію повинна стартувати сторінка, яка підключає цей файл.

function nav_html() {
    // безпечний доступ до $_SESSION (сесія має бути стартована зовні)
    $isLogged = isset($_SESSION['user_id']);
    $isAdmin  = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    $isEditor = isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin','editor']);

    // унікальні id (щоб уникнути конфліктів на сторінці)
    $dropdownId = 'dropdownMenu_' . bin2hex(random_bytes(4));
    $darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));

    // повертаємо HTML + JS
    return '
    <!-- Навігація -->
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>

    <style>
        /* Стилі для header (зелений фон) */
        header {
            background: linear-gradient(90deg, #2e7d32, #4caf50); /* Зелений фон */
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

        /* Випадаючий список в правому верхньому куті */
        .top-right {
            position: absolute;
            top: 15px;
            right: 25px;
        }

        /* Стиль для навігаційних посилань */
        .main-nav a {
            display: inline-block;
            padding: 10px 15px;
            margin: 5px;
            text-decoration: none;
            color: white;
            background-color: #4caf50; /* зелений фон */
            border-radius: 5px;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        /* При наведенні на посилання */
        .main-nav a:hover {
            background-color: #388e3c; /* темніший зелений */
            transform: scale(1.05);
        }

        /* При натисканні на посилання */
        .main-nav a:active {
            background-color: #2c6c2e; /* ще темніший зелений */
        }

        /* Стиль для випадаючого меню */
        .dropdown-menu a {
            color: #2e7d32; /* зелений текст */
        }

        .dropdown-menu a:hover {
            background-color: #388e3c; /* темніший зелений */
            color: white;
        }

        /* Стиль кнопки темного режиму */
        #'. $darkToggleId . ' {
            color: #fff;
            background-color: #2e7d32;
        }

        #'. $darkToggleId . ':hover {
            background-color: #388e3c;
        }
    </style>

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

                '.(!$isLogged ? '
                    <li><a class="dropdown-item" href="login_form.php">🔑 Увійти</a></li>
                    <li><a class="dropdown-item" href="register_form.php">📝 Реєстрація</a></li>
                ' : '
                    <li><a class="dropdown-item" href="profile.php">👤 Профіль</a></li>
                    <li><a class="dropdown-item" href="service_order_add.php">➕ Замовити послугу</a></li>

                    <li>
                        <a class="dropdown-item text-danger"
                           href="logout.php"
                           onclick="return confirm(\'Ви дійсно хочете вийти?\')">
                            🚪 Вийти
                        </a>
                    </li>

                    <li><hr class="dropdown-divider"></li>

                    <li>
                        <a id="'. $darkToggleId .'" class="dropdown-item" href="#">
                           🌙 Темний режим
                        </a>
                    </li>




                    '.($isAdmin ? '
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="register_form.php">
                                👑 Реєстрація користувача
                            </a>
                        </li>
                    ' : '').'

                    '.($isEditor ? '
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="news_list.php">📰 Керування новинами</a></li>
                        <li><a class="dropdown-item" href="news_add.php">➕ Додати новину</a></li>
                    ' : '').'
                ').'

            </ul>
        </div>
    </div>
</header>

    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div class="main-nav">
            <a href="index.php"><b>Головна</b></a>
            <a href="farmers_list.php">Фермери</a>
            <a href="plots_list.php">Ділянки</a>
            <a href="accruals_list.php">Нарахування</a>
            <a href="payments_list.php">Платежі</a>
            <a href="requests_list.php">Заявки</a>
            <a href="reports.php">Звіти</a>
            <a href="suppliers_list.php">Постачальники</a>
            <a href="inventory_list.php">Матеріали / Склад</a>
            <a href="equipment_list.php">Техніка</a>
            <a href="equipment_maintenance_list.php">ТО обладнання</a>
            <a href="harvests_list.php">Врожай</a>
            <a href="contracts_list.php">Договори</a>
            <a href="farmer_profile.php">Вибірка</a>


            <a href="service_orders_list.php">Список послуг</a>

        </div>
    </div>

    <form action="search.php" method="get" class="search-form" style="margin-top: 15px;">
        <input type="search" name="q" placeholder="Пошук по сайту..." aria-label="Пошук по сайту">
        <button type="submit">Пошук</button>
    </form>

    <hr>

    <script>
    // Скрипт працює після завантаження DOM
    (function() {
        // id елементів (повинні відповідати тим, що згенеровані в PHP)
        var darkToggleId = "' . $darkToggleId . '";

        // helper: безпечне отримання елементу
        function $id(id) { try { return document.getElementById(id); } catch(e) { return null; } }

        // Установка початкового стану кнопки (після DOMContentLoaded)
        document.addEventListener("DOMContentLoaded", function() {
            var btn = $id(darkToggleId);
            // якщо елемент не знайдено — нічого не робимо
            if (!btn) return;

            // функція для оновлення тексту кнопки згідно стану
            function updateButtonText() {
                var dark = (localStorage.getItem("dark-mode") === "enabled");
                btn.textContent = dark ? "Світлий режим" : "Темний режим";
            }

            // встановити початковий клас теми для body згідно localStorage
            if (localStorage.getItem("dark-mode") === "enabled") {
                document.body.classList.add("dark-mode");
            } else {
                document.body.classList.remove("dark-mode");
            }

            // поставити первинний текст кнопки
            updateButtonText();

            // прив\'язати обробник на клік (без inline onclick)
            btn.addEventListener("click", function(e) {
                e.preventDefault();
                document.body.classList.toggle("dark-mode");
                if (document.body.classList.contains("dark-mode")) {
                    localStorage.setItem("dark-mode", "enabled");
                } else {
                    localStorage.setItem("dark-mode", "disabled");
                }
                updateButtonText();
            });

            // також відслідковуємо зміни класу body, якщо інший скрипт змінює тему
            // (в простому випадку цього не треба, але корисно)
            var observer = new MutationObserver(function() {
                updateButtonText();
            });
            observer.observe(document.body, { attributes: true, attributeFilter: ["class"] });
            
        });

        
    })();
    </script>
    ';
}
?>
