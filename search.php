<?php
// search.php — глобальний пошук по сайту (оновлений: джерело лінкує на відповідні списки)
session_start();
require 'db_connect.php';
require 'inc_nav.php';

$q = trim($_GET['q'] ?? '');
$q_sql = $mysqli->real_escape_string($q);

// Додаємо результат — тепер з name / description / view_value
function add_result(&$arr, $source, $id, $name, $description = '', $date = '', $view_value = '') {
    $arr[] = [
        'source' => $source,
        'id'     => $id,
        'name'   => $name,
        'description' => $description,
        'date'   => $date,
        'view'   => $view_value !== '' ? $view_value : $name
    ];
}

$results = [];

$foundFarmerID = null;

$sql = "SELECT FarmerID, FullName, Phone, Email
        FROM Farmers
        WHERE FullName LIKE '%$q_sql%'
        LIMIT 1"; // ❗ тільки один фермер

if ($res = $mysqli->query($sql)) {
    if ($r = $res->fetch_assoc()) {
        $foundFarmerID = (int)$r['FarmerID'];

        add_result(
            $results,
            'Фермери',
            $r['FarmerID'],
            $r['FullName'],
            'Телефон: ' . ($r['Phone'] ?? '—') . ' | Email: ' . ($r['Email'] ?? '—'),
            '',
            $r['FullName']
        );
    }
    $res->free();
}


// 2) Plots
$sql = "SELECT 
            PlotID,
            PlotCode,
            PlotName,
            Area,
            Crop,
            Tariff,
            FarmerID,
            PlantingDate
        FROM Plots
        WHERE PlotCode LIKE '%$q_sql%'
           OR PlotName LIKE '%$q_sql%'
           OR Crop LIKE '%$q_sql%'
        LIMIT 200";

if ($res = $mysqli->query($sql)) {
    while ($r = $res->fetch_assoc()) {

        // Назва ділянки
        $name = $r['PlotName']
            ?: ($r['PlotCode']
                ?: 'Ділянка #' . $r['PlotID']);

        // Опис
        $description =
            (!empty($r['PlotCode']) ? 'Код: ' . $r['PlotCode'] . ' | ' : '') .
            'Площа: ' . ($r['Area'] ?? '—') . ' га | ' .
            'Культура: ' . ($r['Crop'] ?? '—') . ' | ' .
            'Тариф: ' . ($r['Tariff'] ?? '—');

        // Додаємо результат (PlantingDate йде у колонку "Дата")
        add_result(
            $results,
            'Ділянки',
            $r['PlotID'],
            $name,
            $description,
            $r['PlantingDate'] ?? '',
            $r['PlotName']
        );
    }
    $res->free();
}


    // 3) Accruals
    $sql = "SELECT a.`AccrualID`, a.`PlotID`, a.`AccrualType`, a.`Amount`, a.`DateAccrued`, p.`PlotName`, p.`PlotCode`
            FROM `Accruals` a
            LEFT JOIN `Plots` p ON a.`PlotID` = p.`PlotID`
            WHERE a.`AccrualType` LIKE '%$q_sql%' OR a.`Amount` LIKE '%$q_sql%' OR p.`PlotName` LIKE '%$q_sql%' OR p.`PlotCode` LIKE '%$q_sql%'
            ORDER BY a.`DateAccrued` DESC
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $name = $r['AccrualType'] ?: 'Нарахування #' . $r['AccrualID'];
            $description = 'Сума: ' . ($r['Amount'] ?? '0') . ' | Ділянка: ' . (!empty($r['PlotCode']) ? $r['PlotCode'].' / ' : '') . ($r['PlotName'] ?? $r['PlotID']);
            add_result($results, 'Нарахування', $r['AccrualID'], $name, $description, $r['DateAccrued'], $r['AccrualType']);
        }
        $res->free();
    }

    // 4) Payments
    $sql = "SELECT pay.`PaymentID`, pay.`PlotID`, pay.`FarmerID`, pay.`PaymentDate`, pay.`Amount`, pay.`PaymentType`, pay.`Comment`,
                   p.`PlotName`, p.`PlotCode`, f.`FullName` AS FarmerName
            FROM `Payments` pay
            LEFT JOIN `Plots` p ON pay.`PlotID` = p.`PlotID`
            LEFT JOIN `Farmers` f ON pay.`FarmerID` = f.`FarmerID`
            WHERE pay.`PaymentType` LIKE '%$q_sql%' OR pay.`Comment` LIKE '%$q_sql%' OR p.`PlotName` LIKE '%$q_sql%' OR p.`PlotCode` LIKE '%$q_sql%' OR f.`FullName` LIKE '%$q_sql%'
            ORDER BY pay.`PaymentDate` DESC
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $name = $r['PaymentType'] ?: 'Платіж #' . $r['PaymentID'];
            $description = 'Сума: ' . ($r['Amount'] ?? '0') . ' | Ділянка: ' . (!empty($r['PlotCode']) ? $r['PlotCode'].' / ' : '') . ($r['PlotName'] ?? '—') . ' | Фермер: ' . ($r['FarmerName'] ?? '—') . ' | Коментар: ' . ($r['Comment'] ?? '');
            add_result($results, 'Платежі', $r['PaymentID'], $name, $description, $r['PaymentDate'], $r['PaymentType']);
        }
        $res->free();
    }

    // 5) Requests
    $sql = "SELECT r.`RequestID`, r.`PlotID`, r.`Description`, r.`Status`, r.`RequestDate`, p.`PlotName`, p.`PlotCode`
            FROM `Requests` r
            LEFT JOIN `Plots` p ON r.`PlotID` = p.`PlotID`
            WHERE r.`Description` LIKE '%$q_sql%' OR r.`Status` LIKE '%$q_sql%' OR p.`PlotName` LIKE '%$q_sql%' OR p.`PlotCode` LIKE '%$q_sql%'
            ORDER BY r.`RequestDate` DESC
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $fullDesc = $r['Description'] ?? '';
            $name = mb_substr($fullDesc, 0, 80) . (mb_strlen($fullDesc) > 80 ? '…' : '');
            $description = 'Ділянка: ' . (!empty($r['PlotCode']) ? $r['PlotCode'].' / ' : '') . ($r['PlotName'] ?? '—') . ' | Статус: ' . ($r['Status'] ?? '—');
            add_result($results, 'Заявки', $r['RequestID'], $name, $description, $r['RequestDate'], $r['Description']);
        }
        $res->free();
    }

    // 6) Suppliers
    $sql = "SELECT `SupplierID`, `Name`, `Phone`, `Email`, `ServiceType`
            FROM `Suppliers`
            WHERE `Name` LIKE '%$q_sql%' OR `Phone` LIKE '%$q_sql%' OR `Email` LIKE '%$q_sql%' OR `ServiceType` LIKE '%$q_sql%'
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $name = $r['Name'];
            $description = 'Телефон: ' . ($r['Phone'] ?? '—') . ' | Email: ' . ($r['Email'] ?? '—') . ' | Послуги: ' . ($r['ServiceType'] ?? '—');
            add_result($results, 'Постачальники', $r['SupplierID'], $name, $description, '', $r['Name']);
        }
        $res->free();
    }

    // 7) Inventory
    $sql = "SELECT i.`ItemID`, i.`Name` AS ItemName, i.`Type`, i.`Unit`, i.`Quantity`, i.`CostPerUnit`, s.`Name` AS SupplierName, i.`SupplyDate`
            FROM `Inventory` i
            LEFT JOIN `Suppliers` s ON i.`SupplierID` = s.`SupplierID`
            WHERE i.`Name` LIKE '%$q_sql%' OR i.`Type` LIKE '%$q_sql%' OR s.`Name` LIKE '%$q_sql%'
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $name = $r['ItemName'];
            $description = 'Тип: ' . ($r['Type'] ?? '—') . ' | К-сть: ' . ($r['Quantity'] ?? '0') . ' | Од.: ' . ($r['Unit'] ?? '—') . ' | Постачальник: ' . ($r['SupplierName'] ?? '—') . ' | Ціна: ' . ($r['CostPerUnit'] ?? '—');
            add_result($results, 'Матеріали', $r['ItemID'], $name, $description, $r['SupplyDate'], $r['ItemName']);
        }
        $res->free();
    }

    // 8) Equipment
    $sql = "SELECT e.`EquipmentID`, e.`Name`, e.`Model`, e.`Status`, e.`AssignedTo`, f.`FullName` AS FarmerName
            FROM `Equipment` e
            LEFT JOIN `Farmers` f ON e.`AssignedTo` = f.`FarmerID`
            WHERE e.`Name` LIKE '%$q_sql%' OR e.`Model` LIKE '%$q_sql%' OR e.`Status` LIKE '%$q_sql%' OR f.`FullName` LIKE '%$q_sql%'
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $name = trim(($r['Name'] ?? '') . ' ' . ($r['Model'] ?? ''));
            $description = 'Статус: ' . ($r['Status'] ?? '—') . ' | Відповідальний: ' . ($r['FarmerName'] ?? '—');
            add_result($results, 'Техніка', $r['EquipmentID'], $name, $description, '', $r['Name']);
        }
        $res->free();
    }

    // 9) EquipmentMaintenance
    $sql = "SELECT m.`MaintenanceID`, m.`EquipmentID`, m.`Date`, m.`Description`, m.`Cost`, e.`Name` AS EquipName
            FROM `EquipmentMaintenance` m
            LEFT JOIN `Equipment` e ON m.`EquipmentID` = e.`EquipmentID`
            WHERE m.`Description` LIKE '%$q_sql%' OR e.`Name` LIKE '%$q_sql%'
            ORDER BY m.`Date` DESC
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $name = ($r['EquipName'] ?? 'Обладнання');
            $description = mb_substr($r['Description'] ?? '', 0, 120) . (mb_strlen($r['Description'] ?? '') > 120 ? '…' : '');
            add_result($results, 'ТО обладнання', $r['MaintenanceID'], $name, $description, $r['Date'], $r['EquipName']);
        }
        $res->free();
    }

    // 10) Harvests
    $sql = "SELECT h.`HarvestID`, h.`PlotID`, h.`Crop`, h.`Quantity`, h.`HarvestDate`, p.`PlotName`, p.`PlotCode`
            FROM `Harvests` h
            LEFT JOIN `Plots` p ON h.`PlotID` = p.`PlotID`
            WHERE h.`Crop` LIKE '%$q_sql%' OR p.`PlotName` LIKE '%$q_sql%' OR p.`PlotCode` LIKE '%$q_sql%'
            ORDER BY h.`HarvestDate` DESC
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            // Назва = Crop, Опис = кількість + ділянка
            $name = $r['Crop'] ?: 'Врожай #' . $r['HarvestID'];
            $description = 'К-сть: ' . ($r['Quantity'] ?? '—') . ' | Ділянка: ' . (!empty($r['PlotCode']) ? $r['PlotCode'].' / ' : '') . ($r['PlotName'] ?? $r['PlotID']);
            // при перегляді будемо шукати по назві культури (Crop)
            add_result($results, 'Врожай', $r['HarvestID'], $name, $description, $r['HarvestDate'], $r['Crop']);
        }
        $res->free();
    }

    // 11) Contracts
    $sql = "SELECT c.`ContractID`, c.`FarmerID`, c.`ContractType`, c.`StartDate`, c.`EndDate`, c.`Amount`, f.`FullName`
            FROM `Contracts` c
            LEFT JOIN `Farmers` f ON c.`FarmerID` = f.`FarmerID`
            WHERE c.`ContractType` LIKE '%$q_sql%' OR f.`FullName` LIKE '%$q_sql%'
            LIMIT 200";
    if ($res = $mysqli->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $name = $r['ContractType'] ?: 'Договір #' . $r['ContractID'];
            $description = 'Фермер: ' . ($r['FullName'] ?? $r['FarmerID']) . ' | Період: ' . ($r['StartDate'] ?? '—') . ' — ' . ($r['EndDate'] ?? '—') . ' | Сума: ' . ($r['Amount'] ?? '—');
            add_result($results, 'Договори', $r['ContractID'], $name, $description, '', $r['ContractType']);
        }
        $res->free();
    }


        // 12) Service Orders
        $sql = "SELECT 
        so.`OrderID`,
        so.`FullName`,
        so.`Phone`,
        so.`Email`,
        so.`ServiceType`,
        so.`Description`,
        so.`Status`,
        so.`CreatedAt`
    FROM `service_orders` so
    WHERE 
        so.`FullName` LIKE '%$q_sql%'
        OR so.`Phone` LIKE '%$q_sql%'
        OR so.`Email` LIKE '%$q_sql%'
        OR so.`ServiceType` LIKE '%$q_sql%'
        OR so.`Description` LIKE '%$q_sql%'
        OR so.`Status` LIKE '%$q_sql%'
    ORDER BY so.`CreatedAt` DESC
    LIMIT 200";

if ($res = $mysqli->query($sql)) {
while ($r = $res->fetch_assoc()) {

    $name = $r['ServiceType'] ?: 'Замовлення #' . $r['OrderID'];

    $description =
        'ПІБ: ' . ($r['FullName'] ?? '—') .
        ' | Телефон: ' . ($r['Phone'] ?? '—') .
        ' | Статус: ' . ($r['Status'] ?? '—');

    if (!empty($r['Description'])) {
        $description .= ' | Опис: ' .
            mb_substr($r['Description'], 0, 80) .
            (mb_strlen($r['Description']) > 80 ? '…' : '');
    }

    add_result(
        $results,
        'Замовлення послуг',
        $r['OrderID'],
        $name,
        $description,
        $r['CreatedAt'],
        $r['FullName']
    );
}
$res->free();
}


    


// Сортування результатів
usort($results, function($a, $b) {
    if (!empty($a['date']) && !empty($b['date'])) {
        return strcmp($b['date'], $a['date']);
    }
    if (!empty($a['date'])) return -1;
    if (!empty($b['date'])) return 1;
    return strcmp($a['source'], $b['source']);
});

// Відображення сторінки
?><!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Пошук по сайту: <?= htmlspecialchars($q) ?></title>
    <link rel="stylesheet" href="assets/accruals_style.css">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 6px; vertical-align: top; }
        .small { color: #666; font-size: 0.9em; }
        .view-link { font-size: 0.9em; display:block; margin-top:6px; }
        .source-link { font-weight:700; color:#0a58ca; text-decoration:none; }
        .source-link:hover { text-decoration:underline; }
    </style>
</head>
<body>
<h2>Пошук по сайту</h2>
<?= nav_html() ?>

<form method="get" action="search.php" style="margin-bottom:12px;">
    <input type="search" name="q" placeholder="Введіть пошуковий запит..." value="<?= htmlspecialchars($q) ?>" style="width:360px;padding:6px;">
    <button type="submit">Шукати</button>
</form>

<?php if ($q === ''): ?>
    <p>Введіть пошуковий запит у полі вище.</p>
<?php else: ?>

    <?php if (empty($results)): ?>
        <p><strong>Нічого не знайдено</strong> за запитом «<?= htmlspecialchars($q) ?>».</p>
    <?php else: ?>

        <p>Знайдено <?= count($results) ?> запис(ів) за запитом «<?= htmlspecialchars($q) ?>».</p>

        <table>
            <tr>
                <th>Джерело</th>
                <th>ID</th>
                <th>Назва</th>
                <th>Опис</th>
                <th>Дата</th>
            </tr>

            <?php
            // Мапа джерел -> сторінки, куди перенаправляти (параметр пошуку називається 'search' в більшості сторінок)
            $map = [
                'Фермери' => 'farmers_list.php',
                'Ділянки' => 'plots_list.php',
                'Нарахування' => 'accruals_list.php',
                'Платежі' => 'payments_list.php',
                'Заявки' => 'requests_list.php',
                'Постачальники' => 'suppliers_list.php',
                'Матеріали' => 'inventory_list.php',
                'Техніка' => 'equipment_list.php',
                'ТО обладнання' => 'equipment_maintenance_list.php',
                'Врожай' => 'harvests_list.php',
                'Договори' => 'contracts_list.php',
                'Замовлення послуг' => 'service_orders_list.php'
            ];
            foreach ($results as $r):
                // формуємо посилання на список (якщо в мапі) або на глобальний пошук (fallback)
                $source = $r['source'];
                $viewVal = $r['view'] ?? $r['name'];
                $encodedViewForList = rawurlencode($viewVal);
                if (isset($map[$source])) {
                    // багато списків у тебе приймають параметр `search` — використовуємо саме його
                    $targetUrl = $map[$source] . '?search=' . $encodedViewForList;
                } else {
                    // fallback: глобальний пошук
                    $targetUrl = 'search.php?q=' . rawurlencode($viewVal);
                }
            ?>
                <tr>
    <td>
        <a class="source-link" href="<?= htmlspecialchars($targetUrl) ?>">
            <?= htmlspecialchars($r['source']) ?>
        </a>
    </td>

    <td><?= (int)$r['id'] ?></td>

    <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>

    <td><?= nl2br(htmlspecialchars($r['description'])) ?></td>

    <td class="small"><?= $r['date'] ? htmlspecialchars($r['date']) : '—' ?></td>
</tr>

            <?php endforeach; ?>
        </table>

    <?php endif; ?>
<?php endif; ?>

</body>
</html>

<?php
$mysqli->close();
