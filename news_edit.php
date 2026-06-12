<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','editor'])) {
    http_response_code(403);
    die('Доступ заборонено');
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die('Невірний ID');

$stmt = $mysqli->prepare("
    SELECT Title, Image, TargetPage, SearchValue, NewsDate
    FROM News WHERE NewsID=?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$news = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$news) die('Новину не знайдено');

$error = '';
$success = '';

$pages = [
    'farmers_list.php'=>'Фермери',
    'plots_list.php'=>'Ділянки',
    'harvests_list.php'=>'Врожай',
    'inventory_list.php'=>'Матеріали',
    'suppliers_list.php'=>'Постачальники',
    'equipment_list.php'=>'Техніка',
    'contracts_list.php'=>'Договори',
    'service_orders_list.php'=>'Замовлення'
];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title = trim($_POST['title']);
    $image = trim($_POST['image']);
    $target = $_POST['target_page'];
    $search = trim($_POST['search_value']);
    $newsDate = $_POST['news_date'] ?? date('Y-m-d');

    if ($title==='' || $target==='' || $search==='' || $newsDate==='') {
        $error = 'Заповніть всі обовʼязкові поля';
    } else {
        $stmt = $mysqli->prepare("
            UPDATE News
            SET Title=?, Image=?, TargetPage=?, SearchValue=?, NewsDate=?
            WHERE NewsID=?
        ");
        $stmt->bind_param("sssssi", $title, $image, $target, $search, $newsDate, $id);
        $stmt->execute();
        $stmt->close();

        $success = 'Зміни збережено';
        $news['NewsDate'] = $newsDate; // щоб підставило у форму після збереження
    }
}
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Редагувати новину</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?= nav_html() ?>

<div class="container mt-4" style="max-width:600px">
<h2>✏️ Редагування новини</h2>

<?php if ($error): ?><div class="alert alert-danger"><?=$error?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?=$success?></div><?php endif; ?>

<form method="post">
    <div class="mb-3">
        <label class="form-label">Заголовок *</label>
        <input name="title" class="form-control" value="<?=htmlspecialchars($news['Title'])?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Зображення</label>
        <input name="image" class="form-control" value="<?=htmlspecialchars($news['Image'])?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Розділ *</label>
        <select name="target_page" class="form-select" required>
            <?php foreach ($pages as $file=>$label): ?>
                <option value="<?=$file?>" <?= $file==$news['TargetPage']?'selected':'' ?>>
                    <?=$label?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Пошук *</label>
        <input name="search_value" class="form-control" value="<?=htmlspecialchars($news['SearchValue'])?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Дата новини *</label>
        <input type="date" name="news_date" class="form-control" value="<?= htmlspecialchars($news['NewsDate'] ?? date('Y-m-d')) ?>" required>
    </div>

    <button class="btn btn-success">Зберегти</button>
    <a href="news_list.php" class="btn btn-secondary">Назад</a>
</form>
</div>

</body>
</html>
