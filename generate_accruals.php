<?php
// generate_accruals.php — виправлена версія (підтримка параметра date)
session_start();
require 'db_connect.php';

// --- Доступ тільки для авторизованих адміністрів ---
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo "Доступ заборонено: увійдіть в систему.";
    exit;
}
$role = $_SESSION['role'] ?? 'viewer';
if ($role !== 'admin') {
    http_response_code(403);
    echo "Доступ заборонено: потрібна роль admin.";
    exit;
}

// --- Вхідні параметри ---
// Підтримуються:
// - date (YYYY-MM-DD або YYYY-MM) — пріоритет
// - або year + month
// - type (string)
// - amount (фіксована сума, опціонально)
$rawDate   = trim($_REQUEST['date'] ?? '');
$yearRaw   = $_REQUEST['year']  ?? null;
$monthRaw  = $_REQUEST['month'] ?? null;
$type      = trim($_REQUEST['type'] ?? 'monthly_charge');
$amountRaw = isset($_REQUEST['amount']) ? trim($_REQUEST['amount']) : null;

$year = null;
$month = null;

// Якщо передано date — парсимо його (підтримуємо Y-m-d і Y-m)
if ($rawDate !== '') {
    // нормалізуємо: якщо користувач передав yyyy-mm (без дня) — додаємо -01 для парсингу
    $try = $rawDate;
    if (preg_match('/^\d{4}-\d{1,2}$/', $rawDate)) {
        $try = $rawDate . '-01';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $try);
    $errors_dt = DateTime::getLastErrors();
    if (!$dt || ($errors_dt['warning_count'] + $errors_dt['error_count'] > 0)) {
        echo "Некоректний параметр date. Використовуйте формат YYYY-MM-DD або YYYY-MM.";
        exit;
    }
    $year = intval($dt->format('Y'));
    $month = intval($dt->format('n'));
} else {
    // інакше беремо year/month (якщо їх немає — дефолт = поточні)
    $year  = $yearRaw !== null ? intval($yearRaw) : intval(date('Y'));
    $month = $monthRaw !== null ? intval($monthRaw) : intval(date('n'));
}

// Валідація
if ($month < 1 || $month > 12) { echo "Некоректний місяць."; exit; }
if ($year < 2000 || $year > 3000) { echo "Некоректний рік."; exit; }

// Обробка override amount (якщо задано)
// Підтримуємо кому або крапку
$useFixedAmount = false;
$fixedAmount = 0.0;
if ($amountRaw !== null && $amountRaw !== '') {
    $a = str_replace(',', '.', str_replace(' ', '', $amountRaw));
    if (is_numeric($a)) {
        $fixedAmount = round((float)$a, 2);
        $useFixedAmount = true;
    } else {
        echo "Некоректне значення amount: " . htmlspecialchars($amountRaw);
        exit;
    }
}

// Створюємо дату (перший день місяця)
$dateAccrued = sprintf('%04d-%02d-01', $year, $month);

// --- Перевірка дублювання ---
$sql_check = "SELECT COUNT(*) AS cnt FROM Accruals WHERE AccrualType = ? AND YEAR(DateAccrued) = ? AND MONTH(DateAccrued) = ?";
$stmt_check = $mysqli->prepare($sql_check);
if (!$stmt_check) {
    echo "Помилка (prepare check): " . htmlspecialchars($mysqli->error);
    exit;
}
$stmt_check->bind_param('sii', $type, $year, $month);
$stmt_check->execute();
$res_check = $stmt_check->get_result();
$row_check = $res_check->fetch_assoc();
$stmt_check->close();

if ((int)$row_check['cnt'] > 0) {
    printf(
        "Нарахування з типом '%s' за %s вже створені (%d записів). Щоб створити їх повторно — видаліть існуючі записи або змініть параметр type.",
        htmlspecialchars($type),
        sprintf('%04d-%02d', $year, $month),
        (int)$row_check['cnt']
    );
    exit;
}

// --- Отримання ділянок ---
$sql_plots = "SELECT PlotID, PlotCode, PlotName, Area, Tariff FROM Plots WHERE Area IS NOT NULL AND Tariff IS NOT NULL";
$res_plots = $mysqli->query($sql_plots);
if (!$res_plots) {
    echo "Помилка отримання ділянок: " . htmlspecialchars($mysqli->error);
    exit;
}

// Підготовка вставки
$insert_sql = "INSERT INTO Accruals (PlotID, AccrualType, Amount, DateAccrued) VALUES (?, ?, ?, ?)";
$insert_stmt = $mysqli->prepare($insert_sql);
if (!$insert_stmt) {
    echo "Помилка підготовки вставки: " . htmlspecialchars($mysqli->error);
    exit;
}

// Транзакція
$mysqli->begin_transaction();
$created = 0;
$errors = [];

try {
    while ($plot = $res_plots->fetch_assoc()) {
        $area = is_null($plot['Area']) ? 0.0 : (float)$plot['Area'];
        $tariff = is_null($plot['Tariff']) ? 0.0 : (float)$plot['Tariff'];

        if ($useFixedAmount) {
            $amount = $fixedAmount;
        } else {
            $amount = round($area * $tariff, 2);
        }

        if ($amount == 0.0) continue;

        $pid = intval($plot['PlotID']);
        if (!$insert_stmt->bind_param('isds', $pid, $type, $amount, $dateAccrued)) {
            throw new Exception("Bind failed for PlotID={$pid}: " . $insert_stmt->error);
        }
        if (!$insert_stmt->execute()) {
            throw new Exception("Insert failed for PlotID={$pid}: " . $insert_stmt->error);
        }
        $created++;
    }

    $mysqli->commit();
    $insert_stmt->close();

    // Переадресація з інформацією
    header('Location: accruals_list.php?generated=' . intval($created) . '&date=' . urlencode($dateAccrued));
    exit;

} catch (Exception $e) {
    $mysqli->rollback();
    $insert_stmt->close();
    $errors[] = $e->getMessage();
    echo "Помилка при створенні нарахувань. Транзакцію відкочено.<br>";
    foreach ($errors as $er) echo htmlspecialchars($er) . "<br>";
    exit;
}
