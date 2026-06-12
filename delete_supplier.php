<?php
// delete_supplier.php — robust: try ALTER to NULL, otherwise drop FK -> null refs -> delete -> recreate FK
session_start();
require 'db_connect.php';

// require admin
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Тільки адміністратор може видаляти записи.";
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: suppliers_list.php"); exit; }

// fetch supplier for UI
$stmt = $mysqli->prepare("SELECT SupplierID, Name, Phone, Email, ServiceType, Date FROM Suppliers WHERE SupplierID = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$supplier) { echo "Постачальника не знайдено."; exit; }

// helper: get FK name (if any) referencing suppliers.SupplierID from inventory.SupplierID
$fkName = null;
$fk_q = "
  SELECT CONSTRAINT_NAME
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'inventory'
    AND COLUMN_NAME = 'SupplierID'
    AND REFERENCED_TABLE_NAME = 'suppliers'
    AND REFERENCED_COLUMN_NAME = 'SupplierID'
  LIMIT 1
";
if ($r = $mysqli->query($fk_q)) {
    $row = $r->fetch_assoc();
    if ($row && !empty($row['CONSTRAINT_NAME'])) $fkName = $row['CONSTRAINT_NAME'];
    $r->free();
}

// helper: check if inventory.SupplierID is NULLABLE
$nullable = false;
$col_q = "
  SELECT IS_NULLABLE
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inventory' AND COLUMN_NAME = 'SupplierID'
";
if ($r = $mysqli->query($col_q)) {
    $row = $r->fetch_assoc();
    if ($row && isset($row['IS_NULLABLE']) && strtoupper($row['IS_NULLABLE']) === 'YES') $nullable = true;
    $r->free();
}

// Count dependent rows
$depCount = 0;
$cnt_stmt = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM inventory WHERE SupplierID = ?");
$cnt_stmt->bind_param('i', $id);
$cnt_stmt->execute();
$cnt_row = $cnt_stmt->get_result()->fetch_assoc();
$cnt_stmt->close();
if ($cnt_row) $depCount = intval($cnt_row['cnt']);

$error = '';
$note  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Start safe flow
    try {
        // Start transaction (InnoDB)
        $mysqli->begin_transaction();

        // If dependent rows exist:
        if ($depCount > 0) {

            // 1) Try to make column nullable if it's not
            if (!$nullable) {
                // Try ALTER TABLE ... MODIFY ... NULL
                $alter_sql = "ALTER TABLE `inventory` MODIFY `SupplierID` INT(11) NULL";
                if (!$mysqli->query($alter_sql)) {
                    // If ALTER failed, we will fallback to drop FK approach
                    // but log the error
                    $alterErr = $mysqli->error;
                    // try fallback
                } else {
                    // mark nullable
                    $nullable = true;
                }
            }

            // 2) If column is nullable now, simply UPDATE inventory -> NULL
            if ($nullable) {
                $upd = $mysqli->prepare("UPDATE inventory SET SupplierID = NULL WHERE SupplierID = ?");
                if (!$upd) throw new Exception("Prepare failed (UPDATE inventory): " . $mysqli->error);
                $upd->bind_param('i', $id);
                if (!$upd->execute()) {
                    $upd->close();
                    throw new Exception("Не вдалося обнулити SupplierID у inventory: " . $upd->error);
                }
                $upd->close();
            } else {
                // 3) Column still NOT NULL (ALTER failed or not permitted) -> try safe FK-drop strategy
                if ($fkName) {
                    // drop FK
                    if (!$mysqli->query("ALTER TABLE `inventory` DROP FOREIGN KEY `" . $mysqli->real_escape_string($fkName) . "`")) {
                        throw new Exception("Не вдалося видалити FK (`$fkName`): " . $mysqli->error);
                    }
                    // now set SupplierID NULLABLE (attempt)
                    if (!$mysqli->query("ALTER TABLE `inventory` MODIFY `SupplierID` INT(11) NULL")) {
                        // if this fails, set back FK to original state impossible; abort
                        throw new Exception("Після видалення FK не вдалося зробити стовпець nullable: " . $mysqli->error);
                    }
                    // set to NULL
                    $upd2 = $mysqli->prepare("UPDATE inventory SET SupplierID = NULL WHERE SupplierID = ?");
                    if (!$upd2) throw new Exception("Prepare failed (UPDATE inventory after drop FK): " . $mysqli->error);
                    $upd2->bind_param('i', $id);
                    if (!$upd2->execute()) {
                        $upd2->close();
                        throw new Exception("Не вдалося обнулити SupplierID після drop FK: " . $upd2->error);
                    }
                    $upd2->close();

                    // We will DELETE supplier and then recreate FK below.
                } else {
                    // No FK found but column still NOT NULL -> can't proceed safely
                    throw new Exception("Є залежні рядки в inventory, але немає знайденого FK або стовпець не nullable — потрібні права DBA для корекції схеми.");
                }
            }
        }

        // 4) Delete supplier
        $del = $mysqli->prepare("DELETE FROM Suppliers WHERE SupplierID = ?");
        if (!$del) throw new Exception("Prepare failed (DELETE Suppliers): " . $mysqli->error);
        $del->bind_param('i', $id);
        if (!$del->execute()) {
            $del->close();
            throw new Exception("Не вдалося видалити постачальника: " . $del->error);
        }
        $del->close();

        // 5) If we earlier dropped FK, try to re-create it (optional; recreate with same name if possible)
        if (!$nullable && $fkName) {
            // try to recreate FK with ON DELETE SET NULL ON UPDATE CASCADE
            // Note: if we made column nullable earlier, it's nullable now; recreate FK
            $add_fk_sql = "ALTER TABLE `inventory` 
                           ADD CONSTRAINT `" . $mysqli->real_escape_string($fkName) . "` 
                           FOREIGN KEY (`SupplierID`) REFERENCES `suppliers` (`SupplierID`) 
                           ON DELETE SET NULL ON UPDATE CASCADE";
            if (!$mysqli->query($add_fk_sql)) {
                // non-fatal: log it and continue (we already deleted supplier)
                $note = "Увага: не вдалося відновити FK після видалення: " . htmlspecialchars($mysqli->error);
            }
        }

        $mysqli->commit();
        header("Location: suppliers_list.php");
        exit;

    } catch (Exception $e) {
        $mysqli->rollback();
        $error = "Помилка при видаленні: " . htmlspecialchars($e->getMessage());
    }
}

// UI: confirmation page
$darkToggleId = 'dark_' . bin2hex(random_bytes(4));
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title>Підтвердження видалення постачальника</title>
<link rel="stylesheet" href="assets/general_style.css">
<link rel="stylesheet" href="assets/style.css">
<style>
    .top-actions { display:flex; justify-content:flex-end; gap:10px; margin-bottom:10px; }
    .dark-btn { padding:6px 10px; border:1px solid #ccc; background:#fff; border-radius:8px; cursor:pointer; }
    body.dark-mode .dark-btn { background:#444; color:#fff; border-color:#555; }
    table.confirm { width:100%; border-collapse:collapse; margin-bottom:12px; }
    table.confirm th { text-align:left; padding:8px; border-bottom:1px solid #eee; width:200px; }
    table.confirm td { padding:8px; }
    .note { margin:10px 0; padding:10px; border-radius:6px; background:#fff3cd; border:1px solid #ffeeba; }
    .error { color:#c00; margin-bottom:10px; }
</style>
</head>
<body>
<div class="container">
  <div class="top-actions">
    <button id="<?= $darkToggleId ?>" class="dark-btn">Темний режим</button>
  </div>

  <h2>Підтвердження видалення постачальника</h2>

  <?php if ($error !== ''): ?>
    <div class="error"><?= $error ?></div>
  <?php endif; ?>

  <table class="confirm">
    <tr><th>ID</th><td><?= $supplier['SupplierID'] ?></td></tr>
    <tr><th>Назва</th><td><?= htmlspecialchars($supplier['Name']) ?></td></tr>
    <tr><th>Телефон</th><td><?= htmlspecialchars($supplier['Phone']) ?></td></tr>
    <tr><th>Email</th><td><?= htmlspecialchars($supplier['Email']) ?></td></tr>
    <tr><th>Сервіс</th><td><?= htmlspecialchars($supplier['ServiceType']) ?></td></tr>
    <tr><th>Дата</th><td><?= htmlspecialchars($supplier['Date']) ?></td></tr>
  </table>

  <?php if ($depCount > 0): ?>
    <div class="note">
      У таблиці <strong>inventory</strong> знайдено <strong><?= $depCount ?></strong> копій(рядків), що посилаються на цього постачальника.
      <?php if ($nullable): ?>
        Вони будуть обнулені (SupplierID → NULL), потім постачальник буде видалений.
      <?php else: ?>
        Якщо дозволи є — код спробує тимчасово видалити FK, обнулити посилання і відновити FK. Якщо у вас немає прав — операція може завершитись помилкою.
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($note): ?>
    <div class="note"><?= $note ?></div>
  <?php endif; ?>

  <form method="post" style="display:flex; gap:12px;">
    <button type="submit" class="btn btn-danger" style="padding:8px 12px;">Видалити</button>
    <a href="suppliers_list.php" class="btn btn-secondary" style="text-decoration:none;padding:8px 12px;display:inline-block;">Скасувати</a>
  </form>
</div>

<script>(function(){ var id = <?= json_encode($darkToggleId) ?>; var btn = document.getElementById(id); function u(){btn.textContent=document.body.classList.contains('dark-mode')?'Світлий режим':'Темний режим'} if(localStorage.getItem('dark-mode')==='enabled') document.body.classList.add('dark-mode'); u(); btn.addEventListener('click',function(e){e.preventDefault();document.body.classList.toggle('dark-mode'); localStorage.setItem('dark-mode', document.body.classList.contains('dark-mode')?'enabled':'disabled'); u();}); })();</script>

</body>
</html>
