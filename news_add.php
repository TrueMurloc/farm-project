<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','editor'])) {
    http_response_code(403);
    die('Доступ заборонено');
}

$error = '';
$success = '';

$pages = [
    'farmers_list.php' => 'Фермери',
    'plots_list.php' => 'Ділянки',
    'harvests_list.php' => 'Врожай',
    'inventory_list.php' => 'Матеріали',
    'suppliers_list.php' => 'Постачальники',
    'equipment_list.php' => 'Техніка',
    'contracts_list.php' => 'Договори',
    'service_orders_list.php' => 'Замовлення послуг'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $image = trim($_POST['image']);
    $target = $_POST['target_page'] ?? '';
    $search = trim($_POST['search_value']);
    $newsDate = $_POST['news_date'] ?? date('Y-m-d'); // якщо не вибрано, сьогодні

    if ($title === '' || $target === '' || $search === '') {
        $error = 'Заповніть всі обовʼязкові поля';
    } else {
        $stmt = $mysqli->prepare(
            "INSERT INTO News (Title, Image, TargetPage, SearchValue, AuthorID, NewsDate)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "ssssis",
            $title,
            $image,
            $target,
            $search,
            $_SESSION['user_id'],
            $newsDate
        );
        $stmt->execute();
        $stmt->close();

        $success = 'Новину додано!';
    }
}
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Додати новину</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?= nav_html() ?>

<div class="container mt-4" style="max-width:600px">
<h2>➕ Додати новину</h2>

<?php if ($error): ?>
<div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?=htmlspecialchars($success)?></div>
<?php endif; ?>

<form method="post">
    <div class="mb-3">
        <label class="form-label">Заголовок *</label>
        <input name="title" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Зображення (шлях)</label>
        <input name="image" class="form-control" placeholder="assets/img/news1.jpg">
    </div>

    <div class="mb-3">
        <label class="form-label">Розділ *</label>
        <select name="target_page" class="form-select" required>
            <option value="">— оберіть —</option>
            <?php foreach ($pages as $file => $label): ?>
                <option value="<?= $file ?>"><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Значення для пошуку *</label>
        <input name="search_value" class="form-control" placeholder="наприклад: кукурудза" required>
        <div class="form-text">Буде підставлено у ?search=</div>
    </div>

    <div class="mb-3">
        <label class="form-label">Дата новини *</label>
        <input type="date" name="news_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
    </div>

    <button class="btn btn-success">Додати</button>
    <a href="index.php" class="btn btn-secondary">Назад</a>
</form>
</div>
</body>
</html>
