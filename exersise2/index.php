<?php
require_once __DIR__ . '/db.php';

$pdo = getExercise2Pdo($exercise2DbConfig);
$quarters = ['Q1', 'Q2', 'Q3', 'Q4'];

$inventory = [
    'Notebooks' => ['Q1' => 250, 'Q2' => 180, 'Q3' => 220, 'Q4' => 200],
    'Pens'      => ['Q1' => 500, 'Q2' => 450, 'Q3' => 480],
    'Calculators' => ['Q1' => 80, 'Q2' => 65],
];

$inventory['Pencils'] = ['Q1' => 300, 'Q2' => 280, 'Q3' => 310, 'Q4' => 290];
$inventory['Pens']['Q4'] = 470;
$inventory['Calculators']['Q3'] = 75;
$inventory['Calculators']['Q4'] = 90;

foreach ($inventory as $supply => &$data) {
    foreach ($quarters as $q) {
        if (!isset($data[$q])) {
            $data[$q] = 0;
        }
    }
    ksort($data);
}
unset($data);

function quarterTotals(array $inventory, array $quarters): array
{
    $totals = array_fill_keys($quarters, 0);
    foreach ($inventory as $data) {
        foreach ($quarters as $q) {
            $totals[$q] += (int) ($data[$q] ?? 0);
        }
    }
    return $totals;
}

function supplyAverages(array $inventory, array $quarters): array
{
    $averages = [];
    foreach ($inventory as $supply => $data) {
        $sum = 0;
        foreach ($quarters as $q) {
            $sum += (int) ($data[$q] ?? 0);
        }
        $averages[$supply] = $sum / count($quarters);
    }
    return $averages;
}

function insertInventoryToDb(PDO $pdo, array $inventory, array $quarters): void
{
    $pdo->beginTransaction();
    $insertSupply = $pdo->prepare("INSERT INTO supplies (name) VALUES (:name) ON DUPLICATE KEY UPDATE name = name");
    $selectSupplyId = $pdo->prepare("SELECT id FROM supplies WHERE name = :name LIMIT 1");
    $insertInventory = $pdo->prepare(
        "INSERT INTO inventory (supply_id, quarter, quantity)
         VALUES (:supply_id, :quarter, :quantity)
         ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)"
    );

    foreach ($inventory as $supply => $data) {
        $insertSupply->execute([':name' => $supply]);
        $selectSupplyId->execute([':name' => $supply]);
        $supplyId = (int) $selectSupplyId->fetchColumn();

        foreach ($quarters as $q) {
            $qty = (int) ($data[$q] ?? 0);
            $insertInventory->execute([
                ':supply_id' => $supplyId,
                ':quarter'   => $q,
                ':quantity'  => $qty,
            ]);
        }
    }

    $pdo->commit();
}

function suppliesAllAbove(PDO $pdo, int $threshold, int $expectedQuarters): array
{
    $stmt = $pdo->prepare(
        "SELECT s.name,
                MIN(i.quantity) AS min_qty,
                COUNT(DISTINCT i.quarter) AS quarter_count
         FROM supplies s
         JOIN inventory i ON i.supply_id = s.id
         GROUP BY s.id, s.name
         HAVING MIN(i.quantity) >= :threshold AND COUNT(DISTINCT i.quarter) >= :expected"
    );
    $stmt->execute([
        ':threshold' => $threshold,
        ':expected'  => $expectedQuarters,
    ]);
    return $stmt->fetchAll();
}

$totalsByQuarter = quarterTotals($inventory, $quarters);
$maxQuarter = array_keys($totalsByQuarter, max($totalsByQuarter))[0];
$minQuarter = array_keys($totalsByQuarter, min($totalsByQuarter))[0];

$averagesBySupply = supplyAverages($inventory, $quarters);
arsort($averagesBySupply);
$topAverageSupply = array_key_first($averagesBySupply);

$overallSum = array_sum(array_map('array_sum', $inventory));
$overallAverage = $overallSum / (count($inventory) * count($quarters));

$sortedInventory = $inventory;
ksort($sortedInventory);

insertInventoryToDb($pdo, $inventory, $quarters);
$suppliesAbove200 = suppliesAllAbove($pdo, 200, count($quarters));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School Supplies Inventory Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #eef2ff, #f8fbff);
            min-height: 100vh;
        }
        .card-surface {
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.07);
            background: #fff;
        }
        .table thead {
            background: linear-gradient(120deg, #0d6efd, #20c997);
            color: #fff;
        }
        .avg-high {
            color: #198754;
            font-weight: 700;
        }
        .avg-mid {
            color: #d35400;
            font-weight: 700;
        }
        .badge-pill {
            border-radius: 999px;
            padding: 0.35rem 0.75rem;
            font-size: 0.85rem;
        }
    </style>
</head>
<body class="py-4">
<div class="container">
    <div class="mb-4">
        <h1 class="h3 text-primary mb-1">School Supplies Inventory Management</h1>
        <p class="text-muted mb-0">Array operations, analysis, sorting, averages, and DB sync.</p>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card card-surface p-3">
                <div class="text-muted small">Highest total quarter</div>
                <div class="h5 mb-1"><?php echo htmlspecialchars($maxQuarter, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="text-muted"><?php echo (int) $totalsByQuarter[$maxQuarter]; ?> units</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-surface p-3">
                <div class="text-muted small">Lowest total quarter</div>
                <div class="h5 mb-1"><?php echo htmlspecialchars($minQuarter, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="text-muted"><?php echo (int) $totalsByQuarter[$minQuarter]; ?> units</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-surface p-3">
                <div class="text-muted small">Supply with highest average</div>
                <div class="h5 mb-1"><?php echo htmlspecialchars($topAverageSupply, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="text-muted"><?php echo number_format($averagesBySupply[$topAverageSupply], 2); ?> units</div>
            </div>
        </div>
    </div>

    <div class="card card-surface mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0 text-primary">Inventory by Supply (alphabetical)</h2>
                <span class="badge bg-light text-secondary">Overall avg: <?php echo number_format($overallAverage, 2); ?></span>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Supply</th>
                            <?php foreach ($quarters as $q): ?>
                                <th class="text-center"><?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?></th>
                            <?php endforeach; ?>
                            <th class="text-center">Average</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($sortedInventory as $supply => $data): ?>
                        <?php
                        $avg = $averagesBySupply[$supply];
                        $avgClass = $avg >= 250 ? 'avg-high' : 'avg-mid';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($supply, ENT_QUOTES, 'UTF-8'); ?></td>
                            <?php foreach ($quarters as $q): ?>
                                <td class="text-center"><?php echo (int) $data[$q]; ?></td>
                            <?php endforeach; ?>
                            <td class="text-center <?php echo $avgClass; ?>"><?php echo number_format($avg, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card card-surface mb-4">
        <div class="card-body">
            <h2 class="h5 text-primary mb-3">Ranking by Average (desc)</h2>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Supply</th>
                            <th class="text-center">Average</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($averagesBySupply as $supply => $avg): ?>
                        <?php $avgClass = $avg >= 250 ? 'avg-high' : 'avg-mid'; ?>
                        <tr>
                            <td><?php echo htmlspecialchars($supply, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-center <?php echo $avgClass; ?>"><?php echo number_format($avg, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card card-surface">
        <div class="card-body">
            <h2 class="h5 text-primary mb-3">Supplies with all inventory ≥ 200 (DB query)</h2>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Supply</th>
                            <th class="text-center">Minimum inventory</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($suppliesAbove200)): ?>
                        <tr><td colspan="2" class="text-center text-muted">No supplies meet the threshold.</td></tr>
                    <?php else: ?>
                        <?php foreach ($suppliesAbove200 as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-center"><?php echo (int) $row['min_qty']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
