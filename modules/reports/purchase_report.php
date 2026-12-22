
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

require_once '../../config/database.php';

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$paymentStatus = $_GET['payment_status'] ?? 'all';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Validate filters
if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) ||
    $startDate > $endDate
) {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
}

if (!in_array($paymentStatus, ['all', 'Paid', 'Pending', 'Partial'], true)) {
    $paymentStatus = 'all';
}

// Build purchase report query
$sql = "SELECT
            p.purchase_id,
            p.invoice_number,
            p.purchase_date,
            p.total_amount,
            p.payment_status,
            p.remarks,
            s.supplier_name,
            u.full_name AS purchased_by,
            COALESCE(details.item_count, 0) AS item_count,
            COALESCE(details.total_quantity, 0) AS total_quantity
        FROM purchases p
        LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
        LEFT JOIN users u ON p.purchased_by = u.user_id
        LEFT JOIN (
            SELECT
                purchase_id,
                COUNT(DISTINCT product_id) AS item_count,
                SUM(quantity) AS total_quantity
            FROM purchase_details
            GROUP BY purchase_id
        ) details ON p.purchase_id = details.purchase_id
        WHERE p.purchase_date BETWEEN ? AND ?";

if ($paymentStatus !== 'all') {
    $sql .= " AND p.payment_status = ?";
}

$sql .= " ORDER BY p.purchase_date DESC, p.purchase_id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to prepare purchase report query: " . e($conn->error));
}

if ($paymentStatus === 'all') {
    $stmt->bind_param("ss", $startDate, $endDate);
} else {
    $stmt->bind_param("sss", $startDate, $endDate, $paymentStatus);
}

$stmt->execute();
$result = $stmt->get_result();

$purchases = [];
$totalPurchases = 0;
$totalQuantity = 0;
$totalItems = 0;
$paidCount = 0;
$pendingCount = 0;
$partialCount = 0;

while ($row = $result->fetch_assoc()) {
    $purchases[] = $row;
    $totalPurchases += (float) $row['total_amount'];
    $totalQuantity += (int) $row['total_quantity'];
    $totalItems += (int) $row['item_count'];

    if ($row['payment_status'] === 'Paid') {
        $paidCount++;
    } elseif ($row['payment_status'] === 'Pending') {
        $pendingCount++;
    } elseif ($row['payment_status'] === 'Partial') {
        $partialCount++;
    }
}

$purchaseCount = count($purchases);
$stmt->close();

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "SmartIMS_Purchase_Report_" . $startDate . "_to_" . $endDate . ".csv";

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    // UTF-8 BOM helps Excel display text correctly.
    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'Invoice Number',
        'Supplier',
        'Purchase Date',
        'Distinct Products',
        'Total Quantity',
        'Total Amount',
        'Payment Status',
        'Purchased By',
        'Remarks'
    ]);

    foreach ($purchases as $purchase) {
        fputcsv($output, [
            $purchase['invoice_number'],
            $purchase['supplier_name'] ?? 'Unknown Supplier',
            $purchase['purchase_date'],
            $purchase['item_count'],
            $purchase['total_quantity'],
            number_format((float) $purchase['total_amount'], 2, '.', ''),
            $purchase['payment_status'],
            $purchase['purchased_by'] ?? '',
            $purchase['remarks'] ?? ''
        ]);
    }

    fputcsv($output, []);
    fputcsv($output, ['Purchase Transactions', $purchaseCount]);
    fputcsv($output, ['Total Quantity', $totalQuantity]);
    fputcsv($output, ['Total Purchase Expenditure', number_format($totalPurchases, 2, '.', '')]);

    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Report | SmartIMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="reports.css">

    <style>
        .summary-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px;
            height: 100%;
        }

        .summary-card p {
            color: #6b7280;
            margin-bottom: 8px;
        }

        .summary-card h4 {
            font-weight: 700;
            margin: 0;
        }

        .report-table th,
        .report-table td {
            white-space: nowrap;
            vertical-align: middle;
        }

        @media print {
            .no-print,
            .sidebar,
            .slidebar {
                display: none !important;
            }

            .main-content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            body {
                background: #fff !important;
            }
        }
    </style>
</head>
<body>

<?php include '../../includes/slidebar.php'; ?>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2><i class="fa-solid fa-cart-shopping"></i> Purchase Report</h2>
            <p class="text-secondary mb-0">
                Review supplier purchases and purchasing expenditure.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="reports.php" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>

            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="fa-solid fa-print"></i> Print
            </button>

            <a href="?start_date=<?= e($startDate) ?>&end_date=<?= e($endDate) ?>&payment_status=<?= e($paymentStatus) ?>&export=csv"
               class="btn btn-success">
                <i class="fa-solid fa-file-excel"></i> Download Excel (CSV)
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" id="start_date" name="start_date"
                           class="form-control" value="<?= e($startDate) ?>" required>
                </div>

                <div class="col-md-4">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" id="end_date" name="end_date"
                           class="form-control" value="<?= e($endDate) ?>" required>
                </div>

                <div class="col-md-2">
                    <label for="payment_status" class="form-label">Payment Status</label>
                    <select id="payment_status" name="payment_status" class="form-select">
                        <option value="all" <?= $paymentStatus === 'all' ? 'selected' : '' ?>>All</option>
                        <option value="Paid" <?= $paymentStatus === 'Paid' ? 'selected' : '' ?>>Paid</option>
                        <option value="Pending" <?= $paymentStatus === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Partial" <?= $paymentStatus === 'Partial' ? 'selected' : '' ?>>Partial</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="purchase_report.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-receipt"></i> Transactions</p>
                <h4><?= number_format($purchaseCount) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-money-bill-wave"></i> Total Expenditure</p>
                <h4>Rs. <?= number_format($totalPurchases, 2) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-boxes-stacked"></i> Total Quantity</p>
                <h4><?= number_format($totalQuantity) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-check-circle"></i> Paid Purchases</p>
                <h4><?= number_format($paidCount) ?></h4>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <strong>Purchase Transactions</strong>
            <span class="text-secondary">
                (<?= e($startDate) ?> to <?= e($endDate) ?>)
            </span>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover report-table">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Invoice</th>
                            <th>Supplier</th>
                            <th>Date</th>
                            <th>Products</th>
                            <th>Quantity</th>
                            <th>Total Amount</th>
                            <th>Payment Status</th>
                            <th>Purchased By</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($purchaseCount > 0): ?>
                        <?php foreach ($purchases as $index => $purchase): ?>
                            <?php
                            $statusClass = match ($purchase['payment_status']) {
                                'Paid' => 'bg-success',
                                'Pending' => 'bg-danger',
                                'Partial' => 'bg-warning text-dark',
                                default => 'bg-secondary'
                            };
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= e($purchase['invoice_number']) ?></td>
                                <td><?= e($purchase['supplier_name'] ?? 'Unknown Supplier') ?></td>
                                <td><?= e($purchase['purchase_date']) ?></td>
                                <td><?= number_format((int) $purchase['item_count']) ?></td>
                                <td><?= number_format((int) $purchase['total_quantity']) ?></td>
                                <td><strong>Rs. <?= number_format((float) $purchase['total_amount'], 2) ?></strong></td>
                                <td><span class="badge <?= $statusClass ?>"><?= e($purchase['payment_status']) ?></span></td>
                                <td><?= e($purchase['purchased_by'] ?? 'Unknown') ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <tr class="table-light">
                            <td colspan="6"><strong>TOTAL EXPENDITURE</strong></td>
                            <td colspan="3"><strong>Rs. <?= number_format($totalPurchases, 2) ?></strong></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-secondary">
                                No purchase transactions found for the selected filters.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="text-secondary small mb-0">
                Total expenditure is calculated from the recorded purchase totals.
            </p>
        </div>
    </div>
</div>

</body>
</html>
