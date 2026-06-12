<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']); // Користувач авторизований?

// Перевірка ролі
$isViewer = (isset($_SESSION['role']) && $_SESSION['role'] === 'viewer');

// ---- Пошук (multi-word) ----
$search = trim($_GET['search'] ?? '');

// Функція для обробки введеного пошукового запиту
function get_terms_farmers($s, $mysqli) {
    $out = [];
    if ($s === '') return $out;

    // Якщо введено число, шукаємо по FarmerID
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

function build_where_farmers($terms, $fields) {
    if (empty($terms)) return '1';
    $clauses = [];
    foreach ($terms as $t) {
        $sub = [];
        foreach ($fields as $f) $sub[] = "$f LIKE '%" . $t . "%'";
        $clauses[] = '(' . implode(' OR ', $sub) . ')';
    }
    return implode(' AND ', $clauses);
}

$terms = get_terms_farmers($search, $mysqli);

// Додаємо всі поля до пошуку, включаючи FarmerID
$fields = ['FarmerID', 'FullName', 'Phone', 'Email', 'Role'];
$where = build_where_farmers($terms, $fields);

// ---- Сортування ----
$sort_field = $_GET['sort_field'] ?? 'FullName';  // Поле для сортування
$sort_order = ($_GET['sort_order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

// Дозволені поля сортування
$allowed_fields = ['FarmerID', 'FullName', 'Phone', 'Email', 'Role'];

if (!in_array($sort_field, $allowed_fields)) {
    $sort_field = 'FullName';
}

// Стрілочка
$sort_icon = $sort_order === 'asc' ? '▲' : '▼';

// ---- SQL ----
$sql = "
    SELECT FarmerID, FullName, Phone, Email, Role, Notes 
    FROM Farmers 
    WHERE $where
    ORDER BY $sort_field $sort_order
";

$res = $mysqli->query($sql);
if (!$res) { 
    die('SQL error: ' . htmlspecialchars($mysqli->error)); 
}

function mask_phone($phone) {
    if ($phone === '' || $phone === null) return '—';

    // Залишаємо останні 4 цифри
    $len = mb_strlen($phone);
    if ($len <= 4) return '****';

    return str_repeat('*', $len - 4) . mb_substr($phone, -4);
}


?>



<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Фермери</title>

    <link rel="stylesheet" href="assets/general_style.css">
</head>
<body>

<?= nav_html() ?>

<h2>Фермери / Працівники</h2>

<!-- 🔹 Кнопка "Додати" тільки для адміністраторів -->
<?php if ($logged_in && !($isViewer)): ?>
<p><a href="add_farmer.php" class="btn btn-success">Додати фермера</a></p>
<?php endif; ?>

<!-- ---- Форма пошуку ---- -->
<form method="get" style="margin-bottom: 15px;">
    <input type="text" name="search" 
           placeholder="Пошук по ID, ПІБ, телефону, email, ролі..." 
           value="<?= htmlspecialchars($search) ?>" 
           style="width: 320px; padding: 5px;">
    <button type="submit" class="btn btn-primary">Шукати</button>
</form>

<!-- 🔹 Таблиця фермерів -->
<table class="table table-bordered table-striped">
  <thead>
    <tr>
        <th>
            <a href="?sort_field=FarmerID&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                ID <?= ($sort_field === 'FarmerID' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=FullName&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                ПІБ <?= ($sort_field === 'FullName' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Phone&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Телефон <?= ($sort_field === 'Phone' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Email&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Email <?= ($sort_field === 'Email' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>
            <a href="?sort_field=Role&sort_order=<?= ($sort_order === 'asc' ? 'desc' : 'asc') ?>&search=<?= urlencode($search) ?>">
                Роль <?= ($sort_field === 'Role' ? $sort_icon : '') ?>
            </a>
        </th>
        <th>Дії</th>
    </tr>
  </thead>
  <tbody>
    <?php while($f = $res->fetch_assoc()): ?>
    <tr>
      <td><?= $f['FarmerID'] ?></td>
      <td><?= htmlspecialchars($f['FullName']) ?></td>
      <td>
      <?php
        if ($isViewer) {
            echo htmlspecialchars(mask_phone($f['Phone']));
        } else {
            echo htmlspecialchars($f['Phone']);
        }
         ?>
       </td>

      <td><?= htmlspecialchars($f['Email']) ?></td>
      <td><?= htmlspecialchars($f['Role']) ?></td>
      <td>
          <?php if ($logged_in && !$isViewer): ?>
              <a href="edit_farmer.php?id=<?= $f['FarmerID'] ?>" class="btn btn-warning btn-sm">Редагувати</a> |
              <a href="delete_farmer.php?id=<?= $f['FarmerID'] ?>" class="btn btn-danger btn-sm">Видалити</a>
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
