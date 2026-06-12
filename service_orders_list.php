<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}

$role = $_SESSION['role'] ?? 'viewer';
$isEditor = in_array($role, ['admin', 'editor']);
$isViewer = ($role === 'viewer');

/* Маскування телефону */function mask_phone($phone) {
    $len = mb_strlen($phone);

    if ($len <= 4) {
        return str_repeat('*', $len);
    }

    if ($len <= 6) {
        return mb_substr($phone, 0, 2)
            . str_repeat('*', $len - 2);
    }

    return mb_substr($phone, 0, 4)
        . str_repeat('*', $len - 6)
        . mb_substr($phone, -2);
}


/* ---- ПОШУК ---- */
$search = trim($_GET['search'] ?? '');

$whereParts = [];

if ($search !== '') {

    // розбиваємо по пробілах
    $words = preg_split('/\s+/', $search);

    foreach ($words as $word) {
        $word = $mysqli->real_escape_string($word);

        $whereParts[] = "(
            OrderID LIKE '%$word%' OR
            FullName LIKE '%$word%' OR
            Phone LIKE '%$word%' OR
            Email LIKE '%$word%' OR
            ServiceType LIKE '%$word%' OR
            Status LIKE '%$word%'
        )";
    }
}

$where = $whereParts ? implode(' AND ', $whereParts) : '1';



/* ---- СОРТУВАННЯ ---- */
$sort_field = $_GET['sort_field'] ?? 'CreatedAt';
$sort_order = ($_GET['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

$allowed_fields = [
    'OrderID','FullName','Phone','Email',
    'ServiceType','Status','CreatedAt'
];

if (!in_array($sort_field, $allowed_fields)) {
    $sort_field = 'CreatedAt';
}

$sort_icon = $sort_order === 'asc' ? '▲' : '▼';

/* ---- SQL ---- */
$sql = "
    SELECT OrderID, FullName, Phone, Email,
           ServiceType, Status, CreatedAt
    FROM service_orders
    WHERE $where
    ORDER BY $sort_field $sort_order
";

$res = $mysqli->query($sql);
if (!$res) {
    die('SQL error: ' . htmlspecialchars($mysqli->error));
}
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Замовлення послуг</title>
    <link rel="stylesheet" href="assets/general_style.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?= nav_html() ?>

<h2>Замовлення послуг</h2>

<!-- 🔍 Локальний пошук -->
<form method="get" style="margin-bottom:15px;">
    <input type="text" name="search"
           placeholder="Пошук по ID, ПІБ, телефону, послузі, статусу..."
           value="<?= htmlspecialchars($search) ?>"
           style="width:360px;padding:6px;">
    <button class="btn btn-primary">Шукати</button>
</form>

<table class="table table-bordered table-striped">
<thead>
<tr>
    <?php
    function th($label, $field, $sort_field, $sort_order, $search, $icon) {
        $next = ($sort_field === $field && $sort_order === 'asc') ? 'desc' : 'asc';
        $ico = ($sort_field === $field) ? $icon : '';
        return "<th>
            <a href=\"?sort_field=$field&sort_order=$next&search=".urlencode($search)."\">$label $ico</a>
        </th>";
    }
    ?>
    <?= th('ID','OrderID',$sort_field,$sort_order,$search,$sort_icon) ?>
    <?= th('ПІБ','FullName',$sort_field,$sort_order,$search,$sort_icon) ?>
    <?= th('Телефон','Phone',$sort_field,$sort_order,$search,$sort_icon) ?>
    <?= th('Email','Email',$sort_field,$sort_order,$search,$sort_icon) ?>
    <?= th('Послуга','ServiceType',$sort_field,$sort_order,$search,$sort_icon) ?>
    <?= th('Статус','Status',$sort_field,$sort_order,$search,$sort_icon) ?>
    <?= th('Дата','CreatedAt',$sort_field,$sort_order,$search,$sort_icon) ?>
    <th>Дії</th>
</tr>
</thead>
<tbody>

<?php while ($o = $res->fetch_assoc()): ?>
<tr>
    <td><?= $o['OrderID'] ?></td>
    <td><?= htmlspecialchars($o['FullName']) ?></td>
    <td>
        <?= $isViewer
            ? htmlspecialchars(mask_phone($o['Phone']))
            : htmlspecialchars($o['Phone'])
        ?>
    </td>
    <td><?= htmlspecialchars($o['Email']) ?></td>
    <td><?= htmlspecialchars($o['ServiceType']) ?></td>
    <td><?= htmlspecialchars($o['Status']) ?></td>
    <td><?= $o['CreatedAt'] ?></td>
    <td>
        <?php if ($isEditor): ?>
            <a href="edit_service_order.php?id=<?= $o['OrderID'] ?>"
               class="btn btn-warning btn-sm">Редагувати</a>
            <?php if ($role === 'admin'): ?>
                <a href="delete_service_order.php?id=<?= $o['OrderID'] ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Видалити замовлення?');">
                   Видалити
                </a>
            <?php endif; ?>
        <?php else: ?>
            <span style="color:gray;">Недоступно</span>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>

</tbody>
</table>

<p>
    <a href="index.php" class="btn btn-secondary">Повернутися</a>
</p>

</body>
</html>
