<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']);

// Перевірка ролі користувача
$isViewer = (isset($_SESSION['role']) && $_SESSION['role'] === 'viewer');

// Пошук
$search = trim($_GET['search'] ?? '');

function get_terms_plots($s, $mysqli) {
    $out = [];
    if ($s === '') return $out;
    $parts = preg_split('/\s+/u', $s, -1, PREG_SPLIT_NO_EMPTY);
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') continue;
        $out[] = $mysqli->real_escape_string($p);
    }
    return $out;
}

function build_where_plots($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_plots($search, $mysqli);

// Додаємо поля "Площа" та "Тариф" до пошуку
$fields = ['p.PlotCode', 'p.PlotName', 'p.Crop', 'f.FullName', 'p.Area', 'p.Tariff', 'p.PlantingDate'];
$where = build_where_plots($terms, $fields);

// Сортування
$sort_field = $_GET['sort_field'] ?? 'PlotName';
$sort_order = ($_GET['sort_order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

$allowed_fields = [
    'PlotID'     => 'p.PlotID',
    'PlotCode'   => 'p.PlotCode',
    'PlotName'   => 'p.PlotName',
    'Area'       => 'p.Area',
    'Crop'       => 'p.Crop',
    'Tariff'     => 'p.Tariff',
    'FarmerName' => 'f.FullName',
    'PlantingDate' => 'p.PlantingDate'
];

if (!isset($allowed_fields[$sort_field])) $sort_field = 'PlotName';

$icon = $sort_order === 'asc' ? '▲' : '▼';

$sql = "
SELECT p.PlotID, p.PlotCode, p.PlotName, p.Area, p.Crop, p.Tariff, p.PlantingDate,
       f.FullName AS FarmerName
FROM Plots p
LEFT JOIN Farmers f ON p.FarmerID = f.FarmerID
WHERE $where
ORDER BY {$allowed_fields[$sort_field]} $sort_order
";

$res = $mysqli->query($sql);
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Ділянки</title>
<link rel="stylesheet" href="assets/general_style.css">
</head>
<body>

<?= nav_html() ?>

<h2>Ділянки</h2>

<!-- Кнопка "Додати ділянку" тільки для адміністраторів та модераторів -->
<?php if ($logged_in && !$isViewer): ?>
<p><a href="add_plot.php" class="btn btn-success">Додати ділянку</a></p>
<?php endif; ?>

<!-- Форма пошуку -->
<form method="get" style="margin-bottom:15px;">
    <input type="text" name="search" placeholder="Пошук..." 
           value="<?= htmlspecialchars($search) ?>"
           style="padding:6px;width:320px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- Таблиця ділянок -->
<table class="table table-bordered table-striped">
<thead>
<tr>
    <th><a href="?sort_field=PlotID&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">ID <?= ($sort_field==='PlotID'?$icon:'') ?></a></th>
    <th><a href="?sort_field=PlotCode&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Code <?= ($sort_field==='PlotCode'?$icon:'') ?></a></th>
    <th><a href="?sort_field=PlotName&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Назва <?= ($sort_field==='PlotName'?$icon:'') ?></a></th>
    <th><a href="?sort_field=Area&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Площа <?= ($sort_field==='Area'?$icon:'') ?></a></th>
    <th><a href="?sort_field=Crop&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Культура <?= ($sort_field==='Crop'?$icon:'') ?></a></th>
    <th><a href="?sort_field=Tariff&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Тариф <?= ($sort_field==='Tariff'?$icon:'') ?></a></th>
    <th><a href="?sort_field=FarmerName&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Фермер <?= ($sort_field==='FarmerName'?$icon:'') ?></a></th>
    <th><a href="?sort_field=PlantingDate&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Дата посадки <?= ($sort_field==='PlantingDate'?$icon:'') ?></a></th>

    <th>Дії</th>
</tr>
</thead>
<tbody>
<?php while($p = $res->fetch_assoc()): ?>
<tr>
    <td><?= $p['PlotID'] ?></td>
    <td><?= htmlspecialchars($p['PlotCode']) ?></td>
    <td><?= htmlspecialchars($p['PlotName']) ?></td>
    <td><?= $p['Area'] ?></td>
    <td><?= htmlspecialchars($p['Crop']) ?></td>
    <td><?= $p['Tariff'] ?></td>
    <td><?= htmlspecialchars($p['FarmerName'] ?? '—') ?></td>
    <td><?= $p['PlantingDate'] ?? '—' ?></td>

    <td>
        <!-- Кнопки редагування та видалення тільки для адміністраторів та модераторів -->
        <?php if ($logged_in && !$isViewer): ?>
            <a href="edit_plot.php?id=<?= $p['PlotID'] ?>" class="btn btn-warning btn-sm">Редагувати</a>
            <a href="delete_plot.php?id=<?= $p['PlotID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
        <?php else: ?>
            <span style="color:gray;">Недоступно</span>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<p><a href="index.php" class="btn btn-secondary">Повернутися</a></p>

</body>
</html>
