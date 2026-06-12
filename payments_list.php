<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']);

// Перевірка ролі користувача
$isViewer = (isset($_SESSION['role']) && $_SESSION['role'] === 'viewer');

// -------------------------
// Пошук (оновлено: підтримка кількох слів)
// -------------------------
$search = trim($_GET['search'] ?? '');
$search_sql = $mysqli->real_escape_string($search);

// Розбиваємо пошукову фразу на термини (слова) — пробіли/таб/новий рядок
$search_terms = [];
if ($search !== '') {
    // нормалізуємо пробіли, потім розбиваємо
    $parts = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY);
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p !== '') $search_terms[] = $mysqli->real_escape_string($p);
    }
}

// Допоміжна функція: будує WHERE частину, щоб **кожен** термін присутній у **принаймні одному** з полів
function build_multiword_where(array $terms, array $fields) {
    // $fields — масив SQL колонок, наприклад ['f.FullName','p.PlotName','pay.PaymentType','pay.Comment']
    // Результат: "( (f.FullName LIKE '%t1%' OR p.PlotName LIKE '%t1%' ...) AND ( ... для t2 ...) )"
    if (empty($terms)) return '1'; // без умови
    $parts = [];
    foreach ($terms as $t) {
        $subs = [];
        foreach ($fields as $fld) {
            // використовуємо LIKE з екранованим терміном — заповниться при формуванні рядка
            $subs[] = "$fld LIKE '%" . $t . "%'";
        }
        $parts[] = '(' . implode(' OR ', $subs) . ')';
    }
    return implode(' AND ', $parts);
}

// -------------------------
// Сортування
// -------------------------
$sort_field = $_GET['sort_field'] ?? 'PaymentDate';
$sort_order = ($_GET['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

// Дозволені поля для сортування
$allowed_fields = [
    'PaymentID'   => 'pay.PaymentID',
    'PlotName'    => 'pl.PlotName',
    'FarmerName'  => 'f.FullName',
    'PaymentDate' => 'pay.PaymentDate',
    'Amount'      => 'pay.Amount',
    'PaymentType' => 'pay.PaymentType',
    'Status'      => 'pay.Status',
    'Comment'     => 'pay.Comment'
];
$order_by_field = $allowed_fields[$sort_field] ?? 'pay.PaymentDate';
$sort_icon = $sort_order === 'asc' ? '▲' : '▼';

// -------------------------
// Побудова WHERE з урахуванням декількох слів
// -------------------------
// Поля, в яких шукатимемо (для payments)
$search_fields = [
    'f.FullName', 'pl.PlotName', 'pay.PaymentType', 'pay.Status', 'pay.Comment'
];

$where_clause = '1';
if (!empty($search_terms)) {
    $where_clause = build_multiword_where($search_terms, $search_fields);
}

// -------------------------
// SQL
// -------------------------
$sql = "
SELECT pay.PaymentID, pay.PlotID, pay.FarmerID, pay.PaymentDate, pay.Amount,
       pay.PaymentType, pay.Status, pay.Comment,
       pl.PlotName, pL.PlotCode, f.FullName AS FarmerName
FROM Payments pay
LEFT JOIN Plots pl ON pay.PlotID = pl.PlotID
LEFT JOIN Farmers f ON pay.FarmerID = f.FarmerID
WHERE $where_clause
ORDER BY $order_by_field $sort_order
LIMIT 1000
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
    <title>Платежі</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <style>
        th a { color: black; text-decoration: none; }
        .small { font-size: 0.9em; color: #555; }
        .btn { padding:6px 10px; border-radius:6px; text-decoration:none; display:inline-block; }
    </style>
</head>
<body>

<?= nav_html() ?>

<h2>Платежі / Витрати</h2>

<!-- 🔹 Кнопка "Додати платіж" тільки для адміністраторів та модераторів -->
<?php if ($logged_in && !$isViewer): ?>
<p><a href="add_payment.php" class="btn btn-success">Додати платіж</a></p>
<?php endif; ?>

<!-- ---- Пошук ---- -->
<form method="get" style="margin-bottom: 15px;">
    <input type="text" name="search"
           placeholder="Пошук: фермер, ділянка, тип, статус, коментар (можна кілька слів)..."
           value="<?= htmlspecialchars($search) ?>" style="width:380px; padding:6px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- 🔹 Таблиця платежів -->
<table class="table table-bordered table-striped">
  <thead>
    <tr>
        <th><a href="?sort_field=PaymentID&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">ID <?= ($sort_field==='PaymentID'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=PlotName&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Ділянка <?= ($sort_field==='PlotName'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=FarmerName&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Фермер <?= ($sort_field==='FarmerName'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=PaymentDate&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Дата <?= ($sort_field==='PaymentDate'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=Amount&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Сума <?= ($sort_field==='Amount'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=PaymentType&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Тип <?= ($sort_field==='PaymentType'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=Status&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Статус <?= ($sort_field==='Status'?$sort_icon:'') ?></a></th>
        <th><a href="?sort_field=Comment&sort_order=<?= ($sort_order==='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Коментар <?= ($sort_field==='Comment'?$sort_icon:'') ?></a></th>
        <th>Дії</th>
    </tr>
  </thead>
  <tbody>
    <?php while($p = $res->fetch_assoc()): ?>
    <tr>
        <td><?= $p['PaymentID'] ?></td>
        <td><?= htmlspecialchars($p['PlotName'] ?? '—') ?></td>
        <td><?= htmlspecialchars($p['FarmerName'] ?? '—') ?></td>
        <td><?= htmlspecialchars($p['PaymentDate']) ?></td>
        <td><?= htmlspecialchars($p['Amount']) ?></td>
        <td><?= htmlspecialchars($p['PaymentType']) ?></td>
        <td><?= htmlspecialchars($p['Status']) ?></td>
        <td><?= nl2br(htmlspecialchars($p['Comment'])) ?></td>
        <td>
            <!-- Кнопки редагування та видалення тільки для адміністраторів та модераторів -->
            <?php if ($logged_in && !$isViewer): ?>
                <a href="edit_payment.php?id=<?= $p['PaymentID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
                <a href="delete_payment.php?id=<?= $p['PaymentID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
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
