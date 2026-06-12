<?php
// equipment_maintenance_list.php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']); // Користувач авторизований?

// Перевірка ролі користувача
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$isEditor = (isset($_SESSION['role']) && $_SESSION['role'] === 'editor');

// ---- Пошук (multi-word) ----
$search = trim($_GET['search'] ?? '');
function get_terms_maint($s, $mysqli) {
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
function build_where_maint($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}
$terms = get_terms_maint($search, $mysqli);
$fields = ['e.Name','e.Model','m.Description','m.Date','m.Cost', 'm.MaintenanceID'];  // Додано MaintenanceID
$where = build_where_maint($terms, $fields);

// ---- Сортування ----
$sort_field = $_GET['sort_field'] ?? 'Date';
$sort_order = ($_GET['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

// Дозволені поля сортування
$allowed_fields = [
    'MaintenanceID' => 'm.MaintenanceID',
    'EquipName'     => 'e.Name',
    'EquipModel'    => 'e.Model',
    'Date'          => 'm.Date',
    'Cost'          => 'm.Cost'
];
$order_by_field = $allowed_fields[$sort_field] ?? 'm.Date';
$sort_icon = $sort_order === 'asc' ? '▲' : '▼';

// ---- SQL ----
$sql = "
SELECT m.MaintenanceID, m.EquipmentID, m.Date, m.Description, m.Cost, 
       e.Name AS EquipName, e.Model AS EquipModel
FROM EquipmentMaintenance m
LEFT JOIN Equipment e ON m.EquipmentID = e.EquipmentID
WHERE $where
ORDER BY $order_by_field $sort_order
";

$res = $mysqli->query($sql);
if (!$res) { die('SQL error: ' . htmlspecialchars($mysqli->error)); }
?>

<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>ТО обладнання</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .filter-form { margin-bottom: 15px; }
    </style>
</head>
<body>

<?= nav_html() ?>

<h2>Технічне обслуговування техніки</h2>

<!-- 🔹 Кнопка "Додати запис ТО" доступна лише для адміністраторів -->
<?php if ($logged_in && ($isAdmin || $isEditor)): ?>
<p><a href="add_maintenance.php" class="btn btn-success">Додати запис ТО</a></p>
<?php endif; ?>

<!-- форма пошуку -->
<form method="get" class="filter-form" style="margin-bottom:15px;">
    <input type="text" name="search" placeholder="Пошук: ID, техніка, модель, дата, опис..." value="<?= htmlspecialchars($search) ?>" style="width: 320px; padding:5px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>
                <a href="?sort_field=MaintenanceID&sort_order=<?= ($sort_field==='MaintenanceID' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                    ID <?= ($sort_field === 'MaintenanceID' ? $sort_icon : '') ?>
                </a>
            </th>
            <th>
                <a href="?sort_field=EquipName&sort_order=<?= ($sort_field==='EquipName' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                    Техніка <?= ($sort_field === 'EquipName' ? $sort_icon : '') ?>
                </a>
            </th>
            <th>
                <a href="?sort_field=EquipModel&sort_order=<?= ($sort_field==='EquipModel' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                    Модель <?= ($sort_field === 'EquipModel' ? $sort_icon : '') ?>
                </a>
            </th>
            <th>
                <a href="?sort_field=Date&sort_order=<?= ($sort_field==='Date' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                    Дата <?= ($sort_field === 'Date' ? $sort_icon : '') ?>
                </a>
            </th>
            <th>Опис</th>
            <th>
                <a href="?sort_field=Cost&sort_order=<?= ($sort_field==='Cost' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                    Вартість <?= ($sort_field === 'Cost' ? $sort_icon : '') ?>
                </a>
            </th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
        <?php while($r = $res->fetch_assoc()): ?>
        <tr>
            <td><?= $r['MaintenanceID'] ?></td>
            <td><?= htmlspecialchars($r['EquipName'] ?? '—') ?></td>
            <td><?= htmlspecialchars($r['EquipModel'] ?? '—') ?></td>
            <td><?= htmlspecialchars($r['Date']) ?></td>
            <td><?= nl2br(htmlspecialchars($r['Description'])) ?></td>
            <td><?= htmlspecialchars($r['Cost']) ?></td>
            <td>
                <?php if ($logged_in && ($isAdmin || $isEditor)): ?>
                    <a href="edit_maintenance.php?id=<?= $r['MaintenanceID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
                    <a href="delete_maintenance.php?id=<?= $r['MaintenanceID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
                <?php elseif ($logged_in): ?>
                    <span style="color:gray;">Недоступно (лише для admin/ editor)</span>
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
