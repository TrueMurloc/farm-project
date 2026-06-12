<?php
// inventory_list.php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']); // Користувач авторизований?

// Перевірка ролі
$isViewer = (isset($_SESSION['role']) && $_SESSION['role'] === 'viewer');

// ---- Пошук (multi-word) ----
$search = trim($_GET['search'] ?? '');

// Функція для обробки введеного пошукового запиту
function get_terms_inv($s, $mysqli) {
    $out = [];
    if ($s === '') return $out;

    // Якщо введено число, шукаємо по ItemID
    if (is_numeric($s)) {
        $out[] = (int)$s;
    } else {
        // Розділяємо текст за пробілами для пошуку по кількох словах
        $parts = preg_split('/\s+/u', $s, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p === '') continue;
            $out[] = $mysqli->real_escape_string($p);
        }
    }
    return $out;
}

function build_where_inv($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_inv($search, $mysqli);

// Додаємо всі поля до пошуку, включаючи ItemID
$fields = ['i.ItemID', 'i.Name', 'i.Type', 'i.Unit', 's.Name', 'i.Quantity', 'i.CostPerUnit', 'i.SupplyDate'];
$where = build_where_inv($terms, $fields);

// ---- Сортування ----
$sort_field = $_GET['sort_field'] ?? 'Name';  // Поле для сортування
$sort_order = ($_GET['sort_order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

// Дозволені поля сортування
$allowed_fields = [
    'ItemID' => 'i.ItemID',
    'Name' => 'i.Name',
    'Type' => 'i.Type',
    'Unit' => 'i.Unit',
    'Quantity' => 'i.Quantity',
    'CostPerUnit' => 'i.CostPerUnit',
    'SupplierName' => 's.Name',
    'SupplyDate' => 'i.SupplyDate'
];

$order_by_field = $allowed_fields[$sort_field] ?? 'i.Name';
$order_by = " ORDER BY $order_by_field $sort_order ";

$sql = "
SELECT i.ItemID, i.Name AS ItemName, i.Type, i.Unit, i.Quantity, i.CostPerUnit,
       i.SupplierID, s.Name AS SupplierName, i.SupplyDate
FROM Inventory i
LEFT JOIN Suppliers s ON i.SupplierID = s.SupplierID
WHERE $where
$order_by
";

$res = $mysqli->query($sql);
if (!$res) { die("SQL error: " . htmlspecialchars($mysqli->error)); }

// Мапа типів матеріалів
$type_names = [
    'насіння' => 'Насіння',
    'добриво' => 'Добриво',
    'паливо' => 'Паливо',
    'хімічні речовини' => 'Хімічні речовини',
    'інше' => 'Інше'
];

$sort_icon = $sort_order === 'asc' ? '▲' : '▼';
?>

<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Матеріали / Склад</title>
    <link rel="stylesheet" href="assets/general_style.css">
</head>
<body>

<?= nav_html() ?>

<h2>Матеріали / Склад</h2>

<!-- 🔹 Кнопка "Додати" лише для авторизованих користувачів (не для ролі viewer) -->
<?php if ($logged_in && !$isViewer): ?>
<p><a href="add_inventory.php" class="btn btn-success">Додати матеріал</a></p>
<?php else: ?>
<p><span style="color:gray;">Додавання матеріалів — лише для авторизованих користувачів</span></p>
<?php endif; ?>

<!-- ---- Форма пошуку ---- -->
<form method="get" style="margin-bottom: 15px;">
    <input type="text" name="search" 
           placeholder="Пошук: ID, назва, тип, одиниця, постачальник..." 
           value="<?= htmlspecialchars($search) ?>" 
           style="width: 320px; padding: 5px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- 🔹 Таблиця матеріалів -->
<table class="table table-bordered table-striped">
  <thead>
    <tr>
        <th>
            <a href="?sort_field=ItemID&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                ID <?= ($sort_field === 'ItemID' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Name&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Назва <?= ($sort_field === 'Name' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Type&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Тип <?= ($sort_field === 'Type' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Unit&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Одиниця <?= ($sort_field === 'Unit' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Quantity&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Кількість <?= ($sort_field === 'Quantity' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=CostPerUnit&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Ціна/од. <?= ($sort_field === 'CostPerUnit' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=SupplierName&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Постачальник <?= ($sort_field === 'SupplierName' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=SupplyDate&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Дата постачання <?= ($sort_field === 'SupplyDate' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>Дії</th>
    </tr>
  </thead>
  <tbody>
    <?php while($r = $res->fetch_assoc()): ?>
    <tr>
      <td><?= $r['ItemID'] ?></td>
      <td><?= htmlspecialchars($r['ItemName']) ?></td>
      <td><?= htmlspecialchars($type_names[$r['Type']] ?? $r['Type'] ?? 'Інше') ?></td>
      <td><?= htmlspecialchars($r['Unit']) ?></td>
      <td><?= (float)$r['Quantity'] ?></td>
      <td><?= number_format((float)$r['CostPerUnit'], 2) ?></td>
      <td><?= htmlspecialchars($r['SupplierName'] ?? '—') ?></td>
      <td><?= htmlspecialchars($r['SupplyDate'] ?? '—') ?></td>
      <td>
          <?php if ($logged_in && !$isViewer): ?>
              <a href="edit_inventory.php?id=<?= $r['ItemID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
              <a href="delete_inventory.php?id=<?= $r['ItemID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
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
