<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']);
$role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'user';

// ---- Пошук (multi-word) ----
$search = trim($_GET['search'] ?? '');

function get_terms_accr($s, $mysqli) {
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

function build_where_accr($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_accr($search, $mysqli);

// Додано поле для пошуку по AccrualID
$fields = ['ac.AccrualID', 'pl.PlotName', 'f.FullName', 'ac.AccrualType', 'ac.DateAccrued', 'ac.Amount'];
$where = build_where_accr($terms, $fields);

// ---- Сортування ----
$sort_field = $_GET['sort_field'] ?? 'DateAccrued';
$sort_order = ($_GET['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

// Дозволені поля для сортування
$allowed_fields = [
    'AccrualID'   => 'ac.AccrualID',
    'PlotName'    => 'pl.PlotName',
    'FarmerName'  => 'f.FullName',
    'AccrualType' => 'ac.AccrualType',
    'Amount'      => 'ac.Amount',
    'DateAccrued' => 'ac.DateAccrued'
];

$order_by_field = $allowed_fields[$sort_field] ?? 'ac.DateAccrued';
$sort_icon = $sort_order === 'asc' ? '▲' : '▼';

// ---- SQL ----
$sql = "
SELECT ac.AccrualID, ac.PlotID, ac.AccrualType, ac.Amount, ac.DateAccrued,
       pl.PlotName, f.FullName AS FarmerName
FROM Accruals ac
LEFT JOIN Plots pl ON ac.PlotID = pl.PlotID
LEFT JOIN Farmers f ON pl.FarmerID = f.FarmerID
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
    <title>Нарахування</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <style>
        /* --- Форма генерації --- */
        .gen-form {
            display:flex; 
            gap:5px; 
            align-items:center; 
            margin-bottom:15px; 
            margin-left: 0;
            padding:10px; 
            background:#f8f9fa;
            border:1px solid #ddd;
            border-radius:6px;
        }
        .gen-form input[type="text"] { width: 120px; padding:4px; border:1px solid #ccc; border-radius:4px; }
        .gen-form input[type="number"] { width: 100px; padding:4px; border:1px solid #ccc; border-radius:4px; }
        .gen-form input[type="date"] { padding:4px; border:1px solid #ccc; border-radius:4px; }
        .gen-form button { padding:5px 10px; }

        table { width:100%; border-collapse:collapse; margin-bottom:15px; }
        table th, table td { border:1px solid #ccc; padding:6px 8px; text-align:left; }

        .btn { padding:6px 12px; border-radius:6px; text-decoration:none; display:inline-block; margin-bottom:5px; }
        .btn-success { background:#28a745; color:#fff; border:1px solid #28a745; }
        .btn-info { background:#17a2b8; color:#fff; border:1px solid #17a2b8; }
        .btn-warning { background:#ffc107; color:#000; border:1px solid #ffc107; }
        .btn-danger { background:#dc3545; color:#fff; border:1px solid #dc3545; }
        .btn-secondary { background:#6c757d; color:#fff; border:1px solid #6c757d; }
        .btn-sm { padding:3px 6px; font-size:0.85em; }
    </style>
</head>
<body>

<?= nav_html() ?>

<h2>Нарахування</h2>

<!-- 🔹 Кнопка "Додати нарахування" доступна тільки для адміністраторів та редакторів -->
<?php if ($logged_in && ($role === 'admin' || $role === 'editor')): ?>
<p>
    <a href="add_accrual.php" class="btn btn-success">Додати нарахування</a>
</p>

<!-- 🔹 Форма генерації доступна тільки для адміністраторів та редакторів -->
<?php if ($role === 'admin' || $role === 'editor'): ?>
<form class="gen-form" method="get" action="generate_accruals.php">
    <input type="text" name="type" placeholder="Тип нарахування" required>
    <input type="number" step="0.01" name="amount" placeholder="Сума" required>
    <input type="date" name="date" required>
    <button type="submit" class="btn btn-info">Згенерувати нарахування</button>
</form>
<?php endif; ?>
<?php endif; ?>

<!-- ---- Пошук ---- -->
<form method="get" style="margin-bottom: 15px;">
    <input type="text" name="search" 
           placeholder="Пошук по ID, фермеру, ділянці, типу, даті, сумі..." 
           value="<?= htmlspecialchars($search) ?>" 
           style="width: 320px; padding: 5px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- 🔹 Таблиця нарахувань -->
<table>
  <thead>
    <tr>
        <th><a href="?sort_field=AccrualID&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">ID <?= ($sort_field==='AccrualID'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=PlotName&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Ділянка <?= ($sort_field==='PlotName'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=FarmerName&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Фермер <?= ($sort_field==='FarmerName'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=AccrualType&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Тип <?= ($sort_field==='AccrualType'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=Amount&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Сума <?= ($sort_field==='Amount'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=DateAccrued&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Дата <?= ($sort_field==='DateAccrued'?$sort_icon:'') ?></a></th>
        <th>Дії</th>
    </tr>
  </thead>
  <tbody>
    <?php while($r = $res->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$r['AccrualID'] ?></td>
      <td><?= htmlspecialchars($r['PlotName'] ?? '—') ?></td>
      <td><?= htmlspecialchars($r['FarmerName'] ?? '—') ?></td>
      <td><?= htmlspecialchars($r['AccrualType']) ?></td>
      <td><?= htmlspecialchars($r['Amount']) ?></td>
      <td><?= htmlspecialchars($r['DateAccrued']) ?></td>
      <td>
          <?php if ($logged_in && ($role === 'admin' || $role === 'editor')): ?>
              <a href="edit_accrual.php?id=<?= (int)$r['AccrualID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
              <a href="delete_accrual.php?id=<?= (int)$r['AccrualID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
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
