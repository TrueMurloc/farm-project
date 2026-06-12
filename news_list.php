<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','editor'])) {
    http_response_code(403);
    die('Доступ заборонено');
}

$news = [];

$res = $mysqli->query("
    SELECT NewsID, Title, NewsDate
    FROM News
    ORDER BY NewsDate DESC
");

while ($row = $res->fetch_assoc()) {
    $news[] = $row;
}
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Керування новинами</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?= nav_html() ?>

<div class="container mt-4">
    <h2>📰 Керування новинами</h2>

    <a href="news_add.php" class="btn btn-success mb-3">➕ Додати новину</a>

    <table class="table table-bordered table-hover">
        <thead class="table-light">
            <tr>
                <th>Заголовок</th>
                <th>Дата</th>
                <th width="160">Дії</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($news as $n): ?>
            <tr>
                <td><?= htmlspecialchars($n['Title']) ?></td>
                <td><?= date('d.m.Y', strtotime($n['NewsDate'])) ?></td>
                <td>
                    <a href="news_edit.php?id=<?= $n['NewsID'] ?>" class="btn btn-sm btn-primary">✏️</a>

                    <form method="post" action="news_delete.php"
                          style="display:inline"
                          onsubmit="return confirm('Видалити новину?')">
                        <input type="hidden" name="id" value="<?= $n['NewsID'] ?>">
                        <button class="btn btn-sm btn-danger">🗑️</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>
