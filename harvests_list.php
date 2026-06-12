<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']); // Користувач авторизований?

// Перевірка ролі
$isViewer = (isset($_SESSION['role']) && $_SESSION['role'] === 'viewer');
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$isEditor = (isset($_SESSION['role']) && $_SESSION['role'] === 'editor');

// ---------- Пошук (multi-word) ----------
$search = trim($_GET['search'] ?? '');

// Функція для обробки введеного пошукового запиту
function get_terms_harvest($s, $mysqli) {
    $out = [];
    if ($s === '') return $out;

    // Якщо введено лише число, шукаємо по HarvestID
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

function build_where_harvest($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_harvest($search, $mysqli);

// Додаємо всі поля до пошуку, включаючи HarvestID
$fields = ['h.HarvestID', 'p.PlotName', 'h.Crop', 'h.HarvestDate'];
$where = build_where_harvest($terms, $fields);

// ---------- Сортування ----------
$sort_field = $_GET['sort_field'] ?? 'HarvestDate';
$sort_order = ($_GET['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

// Дозволені поля для сортування
$allowed_fields = [
    'HarvestID' => 'h.HarvestID',
    'PlotName' => 'p.PlotName',
    'Crop' => 'h.Crop',
    'Quantity' => 'h.Quantity',
    'HarvestDate' => 'h.HarvestDate'
];
$order_by_field = $allowed_fields[$sort_field] ?? 'h.HarvestDate';
$order_by = " ORDER BY $order_by_field $sort_order ";

// Стрілочка для сортування
$sort_icon = $sort_order === 'asc' ? '▲' : '▼';

// ---------- SQL ----------
$sql = "
SELECT h.HarvestID, h.PlotID, h.Crop, h.Quantity, h.HarvestDate, p.PlotName
FROM Harvests h
LEFT JOIN Plots p ON h.PlotID = p.PlotID
WHERE $where
$order_by
";

$res = $mysqli->query($sql);
if (!$res) die("SQL error: " . htmlspecialchars($mysqli->error));

// Дані для графіку
$plotIdForChart = isset($_GET['plot_chart']) ? (int)$_GET['plot_chart'] : 0; // можна додати select для вибору ділянки
$chartLabels = [];
$chartData = [];

$sqlChart = "
    SELECT HarvestDate, SUM(Quantity) as TotalQuantity
    FROM Harvests
    " . ($plotIdForChart > 0 ? "WHERE PlotID = $plotIdForChart" : "") . "
    GROUP BY HarvestDate
    ORDER BY HarvestDate ASC
";
$resChart = $mysqli->query($sqlChart);
if ($resChart) {
    while($row = $resChart->fetch_assoc()){
        $chartLabels[] = $row['HarvestDate'];
        $chartData[] = (float)$row['TotalQuantity'];
    }
}

// JSON для JS
$chartLabelsJson = json_encode($chartLabels);
$chartDataJson = json_encode($chartData);


?>


<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Врожай</title>
<link rel="stylesheet" href="assets/general_style.css">
<style>
/* (стилі не міняв) */
</style>
</head>
<body>

<?= nav_html() ?>

<h2>Врожай</h2>



<!-- 🔹 Кнопка "Додати врожай" лише для адміністраторів та редакторів -->
<?php if ($logged_in && ($isAdmin || $isEditor)): ?>
<p><a href="add_harvest.php" class="btn btn-success">Додати врожай</a></p>
<?php endif; ?>

<!-- Форма пошуку -->
<form method="get" style="margin-bottom: 15px;">
    <input type="text" name="search" placeholder="Пошук: ID врожаю, ділянка, культура, дата..." 
           value="<?= htmlspecialchars($search) ?>" 
           style="width: 320px; padding: 5px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<table class="table table-bordered table-striped">
  <thead>
    <tr>
        <th>
            <a href="?sort_field=HarvestID&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                ID <?= ($sort_field === 'HarvestID' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=PlotName&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Ділянка <?= ($sort_field === 'PlotName' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Crop&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Культура <?= ($sort_field === 'Crop' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Quantity&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Кількість (у тоннах) <?= ($sort_field === 'Quantity' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=HarvestDate&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Дата <?= ($sort_field === 'HarvestDate' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>Дії</th>
    </tr>
  </thead>
  <tbody>
    <?php while($r = $res->fetch_assoc()): ?>
    <tr>
        <td><?= $r['HarvestID'] ?></td>
        <td><?= htmlspecialchars($r['PlotName'] ?? '—') ?></td>
        <td><?= htmlspecialchars($r['Crop']) ?></td>
        <td><?= $r['Quantity'] ?></td>
        <td><?= $r['HarvestDate'] ?></td>
        <td>
            <!-- Дії доступні лише для авторизованих користувачів з роллю admin або editor -->
            <?php if ($logged_in && ($isAdmin || $isEditor)): ?>
                <a href="edit_harvest.php?id=<?= $r['HarvestID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
                <a href="delete_harvest.php?id=<?= $r['HarvestID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
            <?php elseif ($logged_in && $isViewer): ?>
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

<h3>Графік врожаю</h3>
<canvas id="harvestChart" width="800" height="400"></canvas>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('harvestChart').getContext('2d');
const harvestChart = new Chart(ctx, {
    type: 'line', // можна 'bar'
    data: {
        labels: <?= $chartLabelsJson ?>,
        datasets: [{
            label: 'Кількість врожаю (у тоннах)',
            data: <?= $chartDataJson ?>,
            borderColor: 'rgba(75, 192, 192, 1)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        scales: {
            x: {
                title: { display: true, text: 'Дата' }
            },
            y: {
                title: { display: true, text: 'Врожай (тонни)' },
                beginAtZero: true
            }
        }
    }
});
</script>

</body>
</html>
