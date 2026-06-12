<?php
// edit_plot.php
session_start();
require 'db_connect.php';

// Перевірки авторизації та прав
if (!isset($_SESSION['user_id'])) { header('Location: login_form.php'); exit; }
if (!in_array($_SESSION['role'] ?? '', ['admin','editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: plots_list.php'); exit; }

// Завантажити список фермерів для select
$farmers = [];
$resF = $mysqli->query("SELECT FarmerID, FullName FROM Farmers ORDER BY FullName");
if ($resF) while ($r = $resF->fetch_assoc()) $farmers[] = $r;

// Завантажити існуючу ділянку
$stmt = $mysqli->prepare("SELECT PlotID, PlotCode, PlotName, Area, Crop, Tariff, FarmerID, PlantingDate FROM Plots WHERE PlotID = ?");
if (!$stmt) { die("DB error: " . htmlspecialchars($mysqli->error)); }
$stmt->bind_param('i', $id);
$stmt->execute();
$plot = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$plot) { echo "Ділянка не знайдена."; exit; }

$errors = [];
// Обробка POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plotcode = trim($_POST['plotcode'] ?? '');
    $plotname = trim($_POST['plotname'] ?? '');
    $area = trim($_POST['area'] ?? '');
    $crop = trim($_POST['crop'] ?? '');
    $tariff = trim($_POST['tariff'] ?? '');
    $farmerId = isset($_POST['farmer']) ? intval($_POST['farmer']) : 0;
    $plantingDate = trim($_POST['planting_date'] ?? '');


    if ($plotcode === '') $errors[] = "Code (код) обов'язковий.";
    if ($plotname === '') $errors[] = "Назва ділянки обов'язкова.";
    if ($area === '' || !is_numeric($area)) $errors[] = "Площа має бути числом.";
    if ($tariff === '' || !is_numeric($tariff)) $errors[] = "Тариф має бути числом.";
    if ($plantingDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $plantingDate)) {
      $errors[] = "Дата посадки має бути у форматі YYYY-MM-DD.";
  }

    if (empty($errors)) {
        $areaVal = round((float)$area, 2);
        $tariffVal = round((float)$tariff, 2);

        // Оновлення (якщо фермер вибраний — ставимо farmerId, інакше NULL)
        if ($farmerId > 0) {
            $upd = $mysqli->prepare("UPDATE Plots SET PlotCode=?, PlotName=?, Area=?, Crop=?, Tariff=?, FarmerID=? WHERE PlotID=?");
            $upd->bind_param('ssdsdii', $plotcode, $plotname, $areaVal, $crop, $tariffVal, $farmerId, $id);
        } else {
            // встановити FarmerID NULL
            $upd = $mysqli->prepare("UPDATE Plots SET PlotCode=?, PlotName=?, Area=?, Crop=?, Tariff=?, FarmerID=NULL WHERE PlotID=?");
            // порядок типів: s s d s d i
            $upd->bind_param('ssdsdi', $plotcode, $plotname, $areaVal, $crop, $tariffVal, $id);
        }

        if ($farmerId > 0) {
          $upd = $mysqli->prepare("UPDATE Plots SET PlotCode=?, PlotName=?, Area=?, Crop=?, Tariff=?, FarmerID=?, PlantingDate=? WHERE PlotID=?");
          $upd->bind_param('ssdsdisi', $plotcode, $plotname, $areaVal, $crop, $tariffVal, $farmerId, $plantingDate, $id);
        } else {
          $upd = $mysqli->prepare("UPDATE Plots SET PlotCode=?, PlotName=?, Area=?, Crop=?, Tariff=?, FarmerID=NULL, PlantingDate=? WHERE PlotID=?");
          $upd->bind_param('ssdsssi', $plotcode, $plotname, $areaVal, $crop, $tariffVal, $plantingDate, $id);
        }

        if (!$upd) {
            $errors[] = "Помилка підготовки запиту: " . htmlspecialchars($mysqli->error);
        } else {
            if (!$upd->execute()) {
                $errors[] = "Помилка оновлення: " . htmlspecialchars($upd->error);
            } else {
                $upd->close();
                header('Location: plots_list.php');
                exit;
            }
            $upd->close();
        }
    }

    // Якщо є помилки — зберегти введені значення для повторного показу
    $plot['PlotCode'] = $plotcode;
    $plot['PlotName'] = $plotname;
    $plot['Area'] = $area;
    $plot['Crop'] = $crop;
    $plot['Tariff'] = $tariff;
    $plot['FarmerID'] = $farmerId;
}

// Темний режим id
$darkToggleId = 'darkToggle_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <title>Редагувати ділянку</title>
  <link rel="stylesheet" href="assets/general_style.css">
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
    .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
    body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
  </style>
</head>
<body>
<div class="container">

  <div class="top-actions">
    <button id="<?= $darkToggleId ?>" class="dark-btn" type="button">Темний режим</button>
  </div>

  <h2>Редагувати ділянку</h2>

  <?php if (!empty($errors)): ?>
    <div style="color:#c00; margin-bottom:10px;"><strong>
      <?php foreach($errors as $e) echo htmlspecialchars($e) . "<br>"; ?>
    </strong></div>
  <?php endif; ?>

  <form method="post" class="gen-form">
    <div style="margin-bottom:10px;">
      <label style="display:block;font-weight:600;color:#000;">Code (код):</label>
      <input type="text" name="plotcode" required
             value="<?= htmlspecialchars($plot['PlotCode'] ?? '') ?>"
             style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
    </div>

    <div style="margin-bottom:10px;">
      <label style="display:block;font-weight:600;color:#000;">Назва:</label>
      <input type="text" name="plotname" required
             value="<?= htmlspecialchars($plot['PlotName'] ?? '') ?>"
             style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
    </div>

    <div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:10px;">
      <div style="flex:1; min-width:160px;">
        <label style="display:block;font-weight:600;color:#000;">Площа (га):</label>
        <input type="number" step="0.01" name="area" required
               value="<?= htmlspecialchars($plot['Area'] ?? '') ?>"
               style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
      </div>

      <div style="flex:1; min-width:160px;">
        <label style="display:block;font-weight:600;color:#000;">Тариф:</label>
        <input type="number" step="0.01" name="tariff" required
               value="<?= htmlspecialchars($plot['Tariff'] ?? '') ?>"
               style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
      </div>
    </div>

    <div style="margin-bottom:10px;">
      <label style="display:block;font-weight:600;color:#000;">Культура:</label>
      <input type="text" name="crop"
             value="<?= htmlspecialchars($plot['Crop'] ?? '') ?>"
             style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;">
    </div>

    <div style="margin-bottom:12px;">
      <label style="display:block;font-weight:600;color:#000;">Фермер:</label>
      <select name="farmer" style="width:100%; padding:8px; border-radius:8px; border:1px solid #ccc;">
        <option value="0">-- без фермера --</option>
        <?php foreach($farmers as $f): ?>
          <option value="<?= $f['FarmerID'] ?>" <?= (intval($plot['FarmerID']) === intval($f['FarmerID'])) ? 'selected' : '' ?>>
            <?= htmlspecialchars($f['FullName']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div style="margin-bottom:10px;">
      <label style="display:block;font-weight:600;color:#000;">Дата посадки:</label>
        <input type="date" name="planting_date"
         value="<?= htmlspecialchars($plot['PlantingDate'] ?? '') ?>"
         style="width:200px;padding:8px;border-radius:8px;border:1px solid #ccc;">
    </div>


    <div style="display:flex; gap:10px;">
      <button type="submit" class="btn btn-primary">Зберегти</button>
      <a href="plots_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;line-height:24px;">Скасувати</a>
    </div>
  </form>

</div>

<script>
(function(){
  var darkToggleId = <?= json_encode($darkToggleId) ?>;
  function $id(id){ return document.getElementById(id); }
  document.addEventListener('DOMContentLoaded', function(){
    var btn = $id(darkToggleId);
    if (!btn) return;
    function updateButtonText(){
      btn.textContent = (localStorage.getItem('dark-mode') === 'enabled') ? 'Світлий режим' : 'Темний режим';
    }
    if (localStorage.getItem('dark-mode') === 'enabled') document.body.classList.add('dark-mode');
    updateButtonText();
    btn.addEventListener('click', function(e){
      e.preventDefault();
      document.body.classList.toggle('dark-mode');
      if (document.body.classList.contains('dark-mode')) localStorage.setItem('dark-mode', 'enabled');
      else localStorage.setItem('dark-mode', 'disabled');
      updateButtonText();
    });
    new MutationObserver(updateButtonText).observe(document.body, { attributes:true, attributeFilter:['class'] });
  });
})();
</script>
</body>
</html>
