<?php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$logged_in = isset($_SESSION['user_id']);

function render_table($rows) {
    if (!$rows) { echo "<p>Немає результатів.</p>"; return; }
    echo '<table border="1" cellpadding="6">';
    $first = $rows[0];
    echo '<tr>'; foreach ($first as $col => $val) echo '<th>'.htmlspecialchars($col).'</th>'; echo '</tr>';
    foreach ($rows as $r) {
        echo '<tr>'; foreach ($r as $val) echo '<td>'.nl2br(htmlspecialchars((string)$val)).'</td>'; echo '</tr>';
    }
    echo '</table>';
}

// отримуємо список фермерів для select
$farmers = [];
$fres = $mysqli->query("SELECT FarmerID, FullName FROM Farmers ORDER BY FullName");
if ($fres) {
    while ($frow = $fres->fetch_assoc()) $farmers[] = $frow;
}

// Отримання параметрів (підтримуємо POST і GET для зручності)
$report = $_POST['report'] ?? ($_GET['report'] ?? '');
$date_from = $_POST['date_from'] ?? date('Y-01-01');
$date_to   = $_POST['date_to'] ?? date('Y-m-d');
$farmer_id = 0;
if (isset($_POST['farmer_id'])) $farmer_id = intval($_POST['farmer_id']);
elseif (isset($_GET['farmer_id'])) $farmer_id = intval($_GET['farmer_id']);

$errors = []; $results = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch($report) {
        case 'plots_avg_area':
            $sql = "SELECT COUNT(pl.PlotID) AS NumPlots, ROUND(AVG(pl.Area),2) AS AvgArea FROM Plots pl";
            $res = $mysqli->query($sql);
            if (!$res) $errors[] = $mysqli->error; else $results = $res->fetch_all(MYSQLI_ASSOC);
            break;

        case 'open_requests':
            $sql = "SELECT r.RequestID, pl.PlotCode AS PlotCode, pl.PlotName, f.FullName, r.Description, r.Status, r.RequestDate, r.Executor
                    FROM Requests r
                    JOIN Plots pl ON r.PlotID = pl.PlotID
                    LEFT JOIN Farmers f ON pl.FarmerID = f.FarmerID
                    WHERE r.Status != 'done'
                    ORDER BY r.RequestDate DESC";
            $res = $mysqli->query($sql);
            if (!$res) $errors[] = $mysqli->error; else $results = $res->fetch_all(MYSQLI_ASSOC);
            break;

        case 'monthly_accruals':
            // використовуємо pl.Tariff
            $sql = "SELECT pl.PlotID, pl.PlotCode AS PlotCode, pl.PlotName, pl.Area, pl.Tariff, ROUND(pl.Area * pl.Tariff,2) AS MonthlyCharge
                    FROM Plots pl
                    ORDER BY pl.PlotName";
            $res = $mysqli->query($sql);
            if (!$res) $errors[] = $mysqli->error; else $results = $res->fetch_all(MYSQLI_ASSOC);
            break;

        case 'accruals_by_type':
            $sql = "SELECT AccrualType, ROUND(SUM(Amount),2) AS TotalAmount FROM Accruals GROUP BY AccrualType ORDER BY TotalAmount DESC";
            $res = $mysqli->query($sql);
            if (!$res) $errors[] = $mysqli->error; else $results = $res->fetch_all(MYSQLI_ASSOC);
            break;

        case 'top_debtors':
            $sql = "SELECT COALESCE(f.FullName, '---') AS FarmerName, pl.PlotCode AS PlotCode, pl.PlotName,
                           ROUND(COALESCE(SUM(ac.Amount),0),2) AS TotalAccruals,
                           ROUND(COALESCE(SUM(p.Amount),0),2) AS TotalPayments,
                           ROUND(COALESCE(SUM(ac.Amount),0) - COALESCE(SUM(p.Amount),0),2) AS Debt
                    FROM Plots pl
                    LEFT JOIN Farmers f ON pl.FarmerID = f.FarmerID
                    LEFT JOIN Accruals ac ON pl.PlotID = ac.PlotID
                    LEFT JOIN Payments p ON pl.PlotID = p.PlotID
                    GROUP BY pl.PlotID
                    HAVING Debt > 0
                    ORDER BY Debt DESC
                    LIMIT 10";
            $res = $mysqli->query($sql);
            if (!$res) $errors[] = $mysqli->error; else $results = $res->fetch_all(MYSQLI_ASSOC);
            break;

        case 'farmer_report':
            if ($farmer_id <= 0) { $errors[] = "Вкажіть фермера зі списку."; break; }
            $sql = "SELECT pl.PlotCode AS PlotCode, pl.PlotName,
                           ac.DateAccrued, ac.AccrualType, ac.Amount AS AccrualAmount,
                           COALESCE(p.Amount,0) AS PaymentAmount,
                           ROUND(ac.Amount - COALESCE(p.Amount,0),2) AS Balance
                    FROM Plots pl
                    JOIN Farmers f ON pl.FarmerID = f.FarmerID
                    LEFT JOIN Accruals ac ON pl.PlotID = ac.PlotID
                    LEFT JOIN Payments p ON pl.PlotID = p.PlotID AND p.PaymentDate >= ac.DateAccrued
                    WHERE f.FarmerID = ?
                    ORDER BY pl.PlotCode, ac.DateAccrued";
            $stmt = $mysqli->prepare($sql);
            if (!$stmt) { $errors[] = $mysqli->error; break; }
            $stmt->bind_param('i', $farmer_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $results = $res->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            break;

        default:
            $errors[] = "Невідомий звіт або нічого не вибрано.";
            break;
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Звіти — Ферма</title><link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/general_style.css"></head>
<body>

<?= nav_html() ?>

<h2>Звіти — Ферма</h2>


<form method="post" action="reports.php">
  <label>Виберіть звіт:
    <select name="report">
      <option value="">-- вибрати --</option>
      <option value="plots_avg_area" <?= ($report=='plots_avg_area')?'selected':'' ?>>Середня площа ділянок</option>
      <option value="open_requests" <?= ($report=='open_requests')?'selected':'' ?>>Невиконані заявки</option>
      <option value="monthly_accruals" <?= ($report=='monthly_accruals')?'selected':'' ?>>Нарахування по ділянках (area * tariff)</option>
      <option value="accruals_by_type" <?= ($report=='accruals_by_type')?'selected':'' ?>>Сума нарахувань по типах</option>
      <option value="top_debtors" <?= ($report=='top_debtors')?'selected':'' ?>>ТОП-боржників (top 10)</option>
      <option value="farmer_report" <?= ($report=='farmer_report')?'selected':'' ?>>Звіт по фермеру (виберіть фермера)</option>
    </select>
  </label>

  <div style="margin-top:0px;">
    <label>Фермер:
      <select name="farmer_id">
        <option value="0">-- виберіть фермера --</option>
        <?php foreach ($farmers as $f): ?>
          <option value="<?= (int)$f['FarmerID'] ?>" <?= ((int)$f['FarmerID'] === $farmer_id) ? 'selected' : '' ?>>
            <?= htmlspecialchars($f['FullName']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <span class="small"> (використовуйте для звіту по фермеру)</span>
  </div>

  <div style="margin-top:0px;">
    <button type="submit">Виконати</button>
  </div>
</form>

<hr>
<?php
if (!empty($errors)) { echo '<div style="color:red;"><ul>'; foreach($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; echo '</ul></div>'; }
if ($results !== null) { echo "<h3>Результат</h3>"; render_table($results); }
?>
<p><a href="index.php">Повернутися</a></p>
</body></html>
