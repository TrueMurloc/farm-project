<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$is_logged = isset($_SESSION['user_id']); // чи увійшов користувач

// Перевірка ролі користувача
$isViewer = (isset($_SESSION['role']) && $_SESSION['role'] === 'viewer');

// ---------- Пошук (multi-word) ----------
$search = trim($_GET['search'] ?? '');
function get_terms_req($s, $mysqli) {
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

function build_where_req($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_req($search, $mysqli);
$fields = ['pl.PlotName','f.FullName','r.Status','r.Description','r.Executor'];
$where = build_where_req($terms, $fields);

// ---------- Сортування ----------
$sort_field = $_GET['sort_field'] ?? 'RequestDate';
$sort_order = ($_GET['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

$allowed_fields = [
    'RequestID'  => 'r.RequestID',
    'PlotName'   => 'pl.PlotName',
    'FarmerName' => 'f.FullName',
    'RequestDate'=> 'r.RequestDate',
    'Description'=> 'r.Description',
    'Executor'   => 'r.Executor',
    'Status'     => 'r.Status'
];

$order_by_field = $allowed_fields[$sort_field] ?? 'r.RequestDate';
$sort_icon = $sort_order === 'asc' ? '▲' : '▼';
$order_by = " ORDER BY $order_by_field $sort_order ";

// ---------- SQL ----------
$sql = "
SELECT r.RequestID, r.PlotID, r.Description, r.Status, r.RequestDate, r.Executor,
       pl.PlotName, f.FullName AS FarmerName
FROM Requests r
JOIN Plots pl ON r.PlotID = pl.PlotID
LEFT JOIN Farmers f ON pl.FarmerID = f.FarmerID
WHERE $where
$order_by
";

$res = $mysqli->query($sql);
if (!$res) {
    die("SQL error: " . htmlspecialchars($mysqli->error));
}
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Заявки на роботи</title>
<link rel="stylesheet" href="assets/general_style.css">
</head>
<body>

<?= nav_html() ?>

<h2>Заявки на роботи</h2>

<!-- Кнопка "Створити заявку" тільки для адміністраторів або модераторів -->
<?php if ($is_logged && !$isViewer): ?>
<p><a href="add_request.php" class="btn btn-success">Створити заявку</a></p>
<?php endif; ?>

<!-- ---- Форма пошуку ---- -->
<form method="get" style="margin-bottom: 15px;">
    <input type="text" name="search" 
           placeholder="Пошук по ділянці, фермеру, статусу..." 
           value="<?= htmlspecialchars($search) ?>" 
           style="width: 320px; padding: 5px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- ---- Таблиця заявок ---- -->
<table class="table table-bordered table-striped">
  <thead>
    <tr>
        <th>
            <a href="?sort_field=RequestID&sort_order=<?= ($sort_field==='RequestID' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                ID <?= $sort_field==='RequestID'?$sort_icon:'' ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=PlotName&sort_order=<?= ($sort_field==='PlotName' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                Ділянка <?= $sort_field==='PlotName'?$sort_icon:'' ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=FarmerName&sort_order=<?= ($sort_field==='FarmerName' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                Фермер <?= $sort_field==='FarmerName'?$sort_icon:'' ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=RequestDate&sort_order=<?= ($sort_field==='RequestDate' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                Дата <?= $sort_field==='RequestDate'?$sort_icon:'' ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Description&sort_order=<?= ($sort_field==='Description' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                Опис <?= $sort_field==='Description'?$sort_icon:'' ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Executor&sort_order=<?= ($sort_field==='Executor' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                Виконавець <?= $sort_field==='Executor'?$sort_icon:'' ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Status&sort_order=<?= ($sort_field==='Status' && $sort_order==='asc')?'desc':'asc' ?>&search=<?= urlencode($search) ?>">
                Статус <?= $sort_field==='Status'?$sort_icon:'' ?>
            </a>
        </th>
        <th>Дії</th>
    </tr>
  </thead>
  <tbody>
    <?php while($r = $res->fetch_assoc()): ?>
    <tr>
      <td><?= $r['RequestID'] ?></td>
      <td><?= htmlspecialchars($r['PlotName']) ?></td>
      <td><?= htmlspecialchars($r['FarmerName'] ?? '—') ?></td>
      <td><?= htmlspecialchars($r['RequestDate']) ?></td>
      <td><?= nl2br(htmlspecialchars($r['Description'])) ?></td>
      <td><?= htmlspecialchars($r['Executor'] ?? '') ?></td>
      <td><?= htmlspecialchars($r['Status']) ?></td>
      <td>
          <?php if ($is_logged && !$isViewer): ?>
              <a href="edit_request.php?id=<?= $r['RequestID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
              <a href="delete_request.php?id=<?= $r['RequestID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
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
