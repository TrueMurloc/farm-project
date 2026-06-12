<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']); 

// Перевірка ролі користувача
$isViewer = (isset($_SESSION['role']) && $_SESSION['role'] === 'viewer');

// ---------- Пошук (multi-word) ----------
$search = trim($_GET['search'] ?? '');
function get_terms($s, $mysqli) {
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

function build_where($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms($search, $mysqli);
$fields = ['Name','Phone','Email','ServiceType'];
$where = build_where($terms, $fields);

// ---------- Сортування ----------
$sort_field = $_GET['sort_field'] ?? 'Name';
$sort_order = ($_GET['sort_order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

$allowed_fields = [
    'SupplierID' => 'SupplierID',
    'Name'       => 'Name',
    'Phone'      => 'Phone',
    'Email'      => 'Email',
    'ServiceType'=> 'ServiceType',
    'Date'       => 'Date'
];

$order_by_field = $allowed_fields[$sort_field] ?? 'Name';

// ---------- SQL ----------
$sql = "
SELECT SupplierID, Name, Phone, Email, ServiceType, Date
FROM Suppliers
WHERE $where
ORDER BY $order_by_field $sort_order
";

$res = $mysqli->query($sql);
if (!$res) {
    die('SQL error: ' . htmlspecialchars($mysqli->error));
}

$sort_icon = $sort_order === 'asc' ? '▲' : '▼';
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Постачальники</title>
<link rel="stylesheet" href="assets/general_style.css">
</head>
<body>

<?= nav_html() ?>

<h2>Постачальники</h2>

<!-- 🔹 Кнопка "Додати" тільки для адміністраторів -->
<?php if ($logged_in && !$isViewer): ?>
<p><a href="add_supplier.php" class="btn btn-success">Додати постачальника</a></p>
<?php endif; ?>

<!-- ---- Форма пошуку ---- -->
<form method="get" style="margin-bottom: 15px;">
    <input type="text" name="search"
           placeholder="Пошук по назві, телефону, email, сервісу..."
           value="<?= htmlspecialchars($search) ?>"
           style="width: 320px; padding: 5px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- 🔹 Таблиця постачальників -->
<table class="table table-bordered table-striped">
  <thead>
    <tr>
        <th>
            <a href="?sort_field=SupplierID&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                ID <?= ($sort_field==='SupplierID' ? $sort_icon : '') ?>
            </a>
        </th>

        <th>
            <a href="?sort_field=Name&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Назва <?= ($sort_field==='Name' ? $sort_icon : '') ?>
            </a>
        </th>

        <th>
            <a href="?sort_field=Phone&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Телефон <?= ($sort_field==='Phone' ? $sort_icon : '') ?>
            </a>
        </th>

        <th>
            <a href="?sort_field=Email&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Email <?= ($sort_field==='Email' ? $sort_icon : '') ?>
            </a>
        </th>

        <th>
            <a href="?sort_field=ServiceType&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Сервіс <?= ($sort_field==='ServiceType' ? $sort_icon : '') ?>
            </a>
        </th>

        <th>
            <a href="?sort_field=Date&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">
                Дата <?= ($sort_field==='Date' ? $sort_icon : '') ?>
            </a>
        </th>

        <th>Дії</th>
    </tr>
  </thead>

  <tbody>
  <?php while($r = $res->fetch_assoc()): ?>
    <tr>
      <td><?= $r['SupplierID'] ?></td>
      <td><?= htmlspecialchars($r['Name']) ?></td>
      <td><?= htmlspecialchars($r['Phone']) ?></td>
      <td><?= htmlspecialchars($r['Email']) ?></td>
      <td><?= htmlspecialchars($r['ServiceType']) ?></td>
      <td><?= htmlspecialchars($r['Date']) ?></td>

      <td>
          <?php if ($logged_in && !$isViewer): ?>
              <a href="edit_supplier.php?id=<?= $r['SupplierID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
              <a href="delete_supplier.php?id=<?= $r['SupplierID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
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
