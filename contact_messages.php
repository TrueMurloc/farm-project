<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']);
$isViewer = (isset($_SESSION['role']) && $_SESSION['role'] === 'viewer');

// Перевірка ролі
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'editor'])) {
    die('Доступ заборонено');
}

// Пошук
$search = trim($_GET['search'] ?? '');

function get_terms_messages($s, $mysqli) {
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

function build_where_messages($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%$t%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_messages($search, $mysqli);
$fields = ['Name', 'Email', 'Message', 'IPAddress', 'UserAgent'];
$where = build_where_messages($terms, $fields);

// Сортування
$sort_field = $_GET['sort_field'] ?? 'CreatedAt';
$sort_order = ($_GET['sort_order'] ?? 'desc') === 'desc' ? 'desc' : 'asc';

$allowed_fields = [
    'MessageID' => 'MessageID',
    'Name' => 'Name',
    'Email' => 'Email',
    'Message' => 'Message',
    'IPAddress' => 'IPAddress',
    'UserAgent' => 'UserAgent',
    'CreatedAt' => 'CreatedAt',
    'IsRead' => 'IsRead'
];

if (!isset($allowed_fields[$sort_field])) $sort_field = 'CreatedAt';
$icon = $sort_order === 'asc' ? '▲' : '▼';

$sql = "SELECT * FROM ContactMessages WHERE $where ORDER BY {$allowed_fields[$sort_field]} $sort_order";
$res = $mysqli->query($sql);
?>

<?= nav_html() ?>

<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Повідомлення контактів</title>
<link rel="stylesheet" href="assets/general_style.css">
</head>
<body>


    <h2>Повідомлення з форми контакту</h2>

    <!-- Пошук -->
    <form method="get" style="margin-bottom:15px;">
        <input type="text" name="search" placeholder="Пошук..." 
               value="<?= htmlspecialchars($search) ?>" style="padding:6px;width:320px;">
        <button type="submit" class="btn btn-primary">Шукати</button>
    </form>

    <table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th><a href="?sort_field=MessageID&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">ID <?= ($sort_field==='MessageID'?$icon:'') ?></a></th>
            <th><a href="?sort_field=Name&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Ім'я <?= ($sort_field==='Name'?$icon:'') ?></a></th>
            <th><a href="?sort_field=Email&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Email <?= ($sort_field==='Email'?$icon:'') ?></a></th>
            <th><a href="?sort_field=Message&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Повідомлення <?= ($sort_field==='Message'?$icon:'') ?></a></th>
            <th><a href="?sort_field=IPAddress&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">IP <?= ($sort_field==='IPAddress'?$icon:'') ?></a></th>
            <th><a href="?sort_field=UserAgent&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Браузер <?= ($sort_field==='UserAgent'?$icon:'') ?></a></th>
            <th><a href="?sort_field=CreatedAt&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Дата <?= ($sort_field==='CreatedAt'?$icon:'') ?></a></th>
            <th><a href="?sort_field=IsRead&sort_order=<?= ($sort_order=='asc'?'desc':'asc') ?>&search=<?= urlencode($search) ?>">Прочитано <?= ($sort_field==='IsRead'?$icon:'') ?></a></th>
            <?php if ($logged_in && !$isViewer): ?><th>Дії</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php while($m = $res->fetch_assoc()): ?>
        <tr>
            <td><?= $m['MessageID'] ?></td>
            <td><?= htmlspecialchars($m['Name']) ?></td>
            <td><?= htmlspecialchars($m['Email']) ?></td>
            <td><?= nl2br(htmlspecialchars($m['Message'])) ?></td>
            <td><?= htmlspecialchars($m['IPAddress']) ?></td>
            <td><?= htmlspecialchars($m['UserAgent']) ?></td>
            <td><?= $m['CreatedAt'] ?></td>
            <td><?= $m['IsRead'] ? 'Так' : 'Ні' ?></td>
            <?php if ($logged_in && !$isViewer): ?>
            <td>
            <?php if ($m['IsRead'] == 0): ?>
             <a href="mark_read.php?id=<?= $m['MessageID'] ?>&action=read" class="btn btn-sm btn-success">
             Позначити як прочитане
             </a>
            <?php else: ?>
            <a href="mark_read.php?id=<?= $m['MessageID'] ?>&action=unread" class="btn btn-sm btn-warning">
            Позначити як непрочитане
            </a>
            <?php endif; ?>
             <a href="delete_message.php?id=<?= $m['MessageID'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Ви дійсно хочете видалити це повідомлення?')">
             Видалити
             </a>
            </td>


            <?php endif; ?>
        </tr>
        <?php endwhile; ?>
    </tbody>
    </table>

    <p><a href="index.php" class="btn btn-secondary">Повернутися</a></p>
</div>

</body>
</html>
