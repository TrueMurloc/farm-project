<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']); // користувач авторизований?

// Перевірка ролей
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$isEditor = (isset($_SESSION['role']) && $_SESSION['role'] === 'editor');

// ---------- Пошук (multi-word) ---------- 
$search = trim($_GET['search'] ?? '');

function get_terms_equip($s, $mysqli) {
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

function build_where_equip($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_equip($search, $mysqli);

// Додано поле для пошуку по ID
$fields = ['e.EquipmentID', 'e.Name', 'e.Model', 'e.Status', 'f.FullName'];
$where = build_where_equip($terms, $fields);

// ---------- Сортування ---------- 
$sort_field = $_GET['sort_field'] ?? 'Name';
$sort_order = ($_GET['sort_order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

// Дозволені поля сортування
$allowed_fields = [
    'EquipmentID' => 'e.EquipmentID',
    'Name' => 'e.Name',
    'Model' => 'e.Model',
    'Status' => 'e.Status',
    'AssignedTo' => 'f.FullName'
];
$order_by_field = $allowed_fields[$sort_field] ?? 'e.Name';
$order_by = " ORDER BY $order_by_field $sort_order ";

// Стрілочка для сортування
$sort_icon = $sort_order === 'asc' ? '▲' : '▼';

// ---------- SQL ---------- 
$sql = "
SELECT e.EquipmentID, e.Name, e.Model, e.Status, e.AssignedTo, f.FullName AS FarmerName
FROM Equipment e
LEFT JOIN Farmers f ON e.AssignedTo = f.FarmerID
WHERE $where
$order_by
";

$res = $mysqli->query($sql);
if (!$res) { die("SQL error: " . htmlspecialchars($mysqli->error)); }
?>

<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Техніка</title>
<link rel="stylesheet" href="assets/general_style.css">
<style>
/* (стилі не міняв) */
</style>
</head>
<body>

<?= nav_html() ?>

<h2>Техніка</h2>

<!-- 🔹 Кнопка "Додати" тільки для адміністраторів та редакторів -->
<?php if ($logged_in && ($isAdmin || $isEditor)): ?>
<p><a href="add_equipment.php" class="btn btn-success">Додати техніку</a></p>
<?php else: ?>
<p><span style="color:gray;">Додавання техніки — тільки для адміністраторів та редакторів.</span></p>
<?php endif; ?>

<!-- ---- Форма пошуку ---- -->
<form method="get" class="filter-form">
    <input type="text" name="search" placeholder="Пошук: ID, назва, модель, статус, відповідальний" 
           value="<?= htmlspecialchars($search) ?>" style="width:320px;padding:6px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- 🔹 Таблиця техніки -->
<table class="table table-bordered table-striped">
  <thead>
    <tr>
        <th>
            <a href="?sort_field=EquipmentID&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                ID <?= ($sort_field === 'EquipmentID' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Name&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Назва <?= ($sort_field === 'Name' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Model&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Модель <?= ($sort_field === 'Model' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Status&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Статус <?= ($sort_field === 'Status' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=AssignedTo&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Відповідальний <?= ($sort_field === 'AssignedTo' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>Дії</th>
    </tr>
  </thead>
  <tbody>
    <?php while($r = $res->fetch_assoc()): ?>
    <tr>
        <td><?= $r['EquipmentID'] ?></td>
        <td><?= htmlspecialchars($r['Name']) ?></td>
        <td><?= htmlspecialchars($r['Model']) ?></td>
        <td><?= htmlspecialchars($r['Status']) ?></td>
        <td><?= htmlspecialchars($r['FarmerName'] ?? '—') ?></td>
        <td>
            <!-- Дії доступні лише для авторизованих користувачів з роллю admin або editor -->
            <?php if ($logged_in && ($isAdmin || $isEditor)): ?>
                <a href="edit_equipment.php?id=<?= $r['EquipmentID'] ?>" class="btn btn-warning btn-sm">Редагувати</a>
                <a href="delete_equipment.php?id=<?= $r['EquipmentID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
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
