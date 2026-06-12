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

function get_terms_contracts($s, $mysqli) {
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

function build_where_contracts($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_contracts($search, $mysqli);

// Додано поле для пошуку по ContractID
$fields = ['c.ContractID', 'f.FullName', 'c.ContractType', 'c.StartDate', 'c.EndDate', 'c.Amount'];
$where = build_where_contracts($terms, $fields);

// ---------- Сортування ----------
$sort_field = $_GET['sort_field'] ?? 'StartDate';
$sort_order = ($_GET['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

// Дозволені поля для сортування
$allowed_fields = [
    'ContractID' => 'c.ContractID',
    'FullName' => 'f.FullName',
    'ContractType' => 'c.ContractType',
    'StartDate' => 'c.StartDate',
    'EndDate' => 'c.EndDate',
    'Amount' => 'c.Amount'
];
$order_by_field = $allowed_fields[$sort_field] ?? 'c.StartDate';
$order_by = " ORDER BY $order_by_field $sort_order ";

// ---------- SQL ----------
$sql = "
SELECT c.ContractID, c.FarmerID, f.FullName, c.ContractType, c.StartDate, c.EndDate, c.Amount
FROM Contracts c
LEFT JOIN Farmers f ON c.FarmerID = f.FarmerID
WHERE $where
$order_by
";

$res = $mysqli->query($sql);
if (!$res) die("SQL error: " . htmlspecialchars($mysqli->error));

$icon = $sort_order === 'asc' ? '▲' : '▼';
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Договори</title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/general_style.css">
</head>
<body>

<?= nav_html() ?>

<h2>Договори</h2>

<!-- Кнопка "Додати договір" доступна тільки для адміністраторів та редакторів -->
<?php if ($logged_in && ($isAdmin || $isEditor)): ?>
<p><a href="add_contract.php" class="btn btn-success">Додати договір</a></p>
<?php else: ?>
<p><span style="color:gray;">Додавання договорів — тільки для адміністраторів та редакторів.</span></p>
<?php endif; ?>

<!-- Форма пошуку -->
<form method="get" class="filter-form">
    <input type="text" name="search" placeholder="Пошук: ID, фермер, тип, дати..." 
           value="<?= htmlspecialchars($search) ?>" style="width:320px;padding:6px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- Таблиця договорів -->
<table>
<tr>
    <th>
        <a href="?sort_field=ContractID&sort_order=<?= ($sort_field==='ContractID' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
            ID <?= $sort_field==='ContractID'?$icon:'' ?>
        </a>
    </th>
    <th>
        <a href="?sort_field=FullName&sort_order=<?= ($sort_field==='FullName' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
            Фермер <?= $sort_field==='FullName'?$icon:'' ?>
        </a>
    </th>
    <th>
        <a href="?sort_field=ContractType&sort_order=<?= ($sort_field==='ContractType' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
            Тип <?= $sort_field==='ContractType'?$icon:'' ?>
        </a>
    </th>
    <th>
        <a href="?sort_field=StartDate&sort_order=<?= ($sort_field==='StartDate' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
            Початок <?= $sort_field==='StartDate'?$icon:'' ?>
        </a>
    </th>
    <th>
        <a href="?sort_field=EndDate&sort_order=<?= ($sort_field==='EndDate' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
            Кінець <?= $sort_field==='EndDate'?$icon:'' ?>
        </a>
    </th>
    <th>
        <a href="?sort_field=Amount&sort_order=<?= ($sort_field==='Amount' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
            Сума <?= $sort_field==='Amount'?$icon:'' ?>
        </a>
    </th>
    <th>Дії</th>
</tr>

<?php while($r = $res->fetch_assoc()): ?>
<tr>
    <td><?= $r['ContractID'] ?></td>
    <td><?= htmlspecialchars($r['FullName'] ?? '—') ?></td>
    <td><?= htmlspecialchars($r['ContractType']) ?></td>
    <td><?= $r['StartDate'] ?></td>
    <td><?= $r['EndDate'] ?></td>
    <td><?= htmlspecialchars($r['Amount']) ?></td>
    <td>
        <!-- Дії доступні тільки для авторизованих користувачів з роллю admin або editor -->
        <?php if ($logged_in && ($isAdmin || $isEditor)): ?>
            <a href="edit_contract.php?id=<?= $r['ContractID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
            <a href="delete_contract.php?id=<?= $r['ContractID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
        <?php else: ?>
            <span style="color:gray;">Недоступно</span>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
</table>

<p><a href="index.php" class="btn btn-secondary">Повернутися</a></p>

</body>
</html>
