<?php
// add_maintenance.php
session_start();
require 'db_connect.php';
require 'inc_nav.php';

// Перевірка - авторизований
if (!isset($_SESSION['user_id'])) {
    header('Location: login_form.php');
    exit;
}

// Перевірка прав
if (!in_array($_SESSION['role'] ?? '', ['admin', 'editor'])) {
    http_response_code(403);
    echo "Недостатньо прав.";
    exit;
}

// Список техніки
$equip = [];
$res = $mysqli->query("SELECT EquipmentID, Name, Model FROM Equipment ORDER BY Name");
if ($res) while ($row = $res->fetch_assoc()) $equip[] = $row;

$error = '';
$posted = [
    'equipment' => 0,
    'date' => date('Y-m-d'),
    'description' => '',
    'cost' => '0.00',
    'model' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipmentId = intval($_POST['equipment'] ?? 0);
    $date = $_POST['date'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $cost = trim($_POST['cost'] ?? '0');

    $posted['equipment'] = $equipmentId;
    $posted['date'] = $date;
    $posted['description'] = $description;
    $posted['cost'] = $cost;
    $posted['model'] = $_POST['model'] ?? '';

    if ($equipmentId <= 0) $error = "Виберіть техніку.";
    elseif ($date === '') $error = "Вкажіть дату.";
    elseif ($cost === '' || !is_numeric($cost)) $error = "Вартість повинна бути числом.";

    if ($error === '') {
        $costVal = round((float)$cost, 2);
        $stmt = $mysqli->prepare(
            "INSERT INTO EquipmentMaintenance (EquipmentID, Date, Description, Cost)
             VALUES (?, ?, ?, ?)"
        );
        if (!$stmt) {
            $error = "DB error: " . htmlspecialchars($mysqli->error);
        } else {
            $stmt->bind_param('issd', $equipmentId, $date, $description, $costVal);
            if (!$stmt->execute())
                $error = "Помилка запису: " . htmlspecialchars($stmt->error);
            else {
                $stmt->close();
                header('Location: equipment_maintenance_list.php');
                exit;
            }
            $stmt->close();
        }
    }
}

$darkToggleId = 'darkToggle_AddMaint_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Додати запис ТО</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
  .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
  .dark-btn { padding:6px 10px; border-radius:8px; border:1px solid #ccc; background:#fff; cursor:pointer; }
  body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }

  label { color:#000; }
</style>
</head>
<body>
<div class="container">

<div class="top-actions">
    <button id="<?= $darkToggleId ?>" class="dark-btn">Темний режим</button>
</div>

<h2>Додати запис технічного обслуговування</h2>



<?php if ($error): ?>
<div style="color:#c00;margin-bottom:10px;"><strong><?= htmlspecialchars($error) ?></strong></div>
<?php endif; ?>

<form method="post" class="gen-form">

    <div style="margin-bottom:12px;">
        <label style="display:block;font-weight:600;color:#000;">Техніка:</label>
        <select name="equipment" id="equipmentSelect" required
                style="padding:8px;border-radius:8px;border:1px solid #ccc;width:100%;">
            <option value="0">-- вибрати --</option>
            <?php foreach($equip as $e):
                $sel = intval($posted['equipment']) === intval($e['EquipmentID']) ? 'selected' : '';
                $model = htmlspecialchars($e['Model'] ?? '');
            ?>
            <option value="<?= $e['EquipmentID'] ?>" <?= $sel ?> data-model="<?= $model ?>">
                <?= htmlspecialchars($e['Name']) ?>
                <?= $e['Model'] ? ' — '.htmlspecialchars($e['Model']) : '' ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;">

        <div style="flex:1;min-width:220px;">
            <label style="display:block;font-weight:600;color:#000;">Модель</label>
            <input type="text" id="equipmentModel" name="model"
                   value="<?= htmlspecialchars($posted['model']) ?>" readonly
                   style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;background:#f5f5f5;">
        </div>

        <div style="min-width:180px;">
            <label style="display:block;font-weight:600;color:#000;">Дата</label>
            <input type="date" name="date" value="<?= htmlspecialchars($posted['date']) ?>"
                   required style="padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

        <div style="min-width:160px;">
            <label style="display:block;font-weight:600;color:#000;">Вартість</label>
            <input type="number" step="0.01" name="cost"
                   value="<?= htmlspecialchars($posted['cost']) ?>"
                   style="padding:8px;border-radius:8px;border:1px solid #ccc;">
        </div>

    </div>

    <div style="margin-bottom:12px;">
        <label style="display:block;font-weight:600;color:#000;">Опис</label>
        <textarea name="description" rows="5"
                  style="width:100%;padding:8px;border-radius:8px;border:1px solid #ccc;"><?= htmlspecialchars($posted['description']) ?></textarea>
    </div>

    <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary">Додати</button>
        <a href="equipment_maintenance_list.php" class="btn btn-secondary"
           style="padding:8px 12px;text-decoration:none;">Скасувати</a>
    </div>

</form>

</div>

<script>
(function(){
    // Вибір моделі
    var sel = document.getElementById('equipmentSelect');
    var modelInput = document.getElementById('equipmentModel');

    function updateModel(){
        var opt = sel.options[sel.selectedIndex];
        modelInput.value = opt ? opt.getAttribute('data-model') : '';
    }
    sel.addEventListener('change', updateModel);
    updateModel();

    // Темний режим
    var btn = document.getElementById(<?= json_encode($darkToggleId) ?>);

    function updateText(){
        btn.textContent = (localStorage.getItem('dark-mode') === 'enabled')
                          ? 'Світлий режим' : 'Темний режим';
    }

    if (localStorage.getItem('dark-mode') === 'enabled')
        document.body.classList.add('dark-mode');

    updateText();

    btn.addEventListener('click', function(){
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('dark-mode',
            document.body.classList.contains('dark-mode') ? 'enabled' : 'disabled'
        );
        updateText();
    });
})();
</script>

</body>
</html>
