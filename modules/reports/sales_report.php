
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

require_once '../../config/database.php';

// Date filters
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate   = $_GET['end_date'] ?? date('Y-m-d');

// Validate dates
if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) ||
    $startDate > $endDate
) {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
}

// Fetch sales
$sql = "SELECT
            sale_id,
            invoice_number,
            customer_name,
            sale_date,
            payment_method,
            discount,
            vat,
            grand_total
        FROM sales
        WHERE sale_date BETWEEN ? AND ?
        ORDER BY sale_date DESC, sale_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();

$sales = [];
$totalSales = 0;
$totalDiscount = 0;
$totalVat = 0;

while ($row = $result->fetch_assoc()) {
    $sales[] = $row;
    $totalSales += (float) $row['grand_total'];
    $totalDiscount += (float) $row['discount'];
    $totalVat += (float) $row['vat'];
}

$transactionCount = count($sales);
$stmt->close();

// CSV download
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "SmartIMS_Sales_Report_" . $startDate . "_to_" . $endDate . ".csv";

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    // UTF-8 BOM helps Excel display text correctly.
    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'Invoice Number',
        'Customer',
        'Sale Date',
        'Payment Method',
        'Discount',
        'VAT',
        'Grand Total'
    ]);

    foreach ($sales as $sale) {
        fputcsv($output, [
            $sale['invoice_number'],
            $sale['customer_name'],
            $sale['sale_date'],
            $sale['payment_method'],
            $sale['discount'],
            $sale['vat'],
            $sale['grand_total']
        ]);
    }

    fputcsv($output, []);
    fputcsv($output, ['Transactions', $transactionCount]);
    fputcsv($output, ['Total Discount', number_format($totalDiscount, 2, '.', '')]);
    fputcsv($output, ['Total VAT', number_format($totalVat, 2, '.', '')]);
    fputcsv($output, ['Total Sales', number_format($totalSales, 2, '.', '')]);

    fclose($output);
    exit();
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report | SmartIMS</title>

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

        .report-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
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

            .summary-card,
            .table-responsive {
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

<?php include '../../includes/slidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2><i class="fa-solid fa-chart-line"></i> Sales Report</h2>
            <p class="text-secondary mb-0">
                Review sales performance for a selected period.
            </p>
        </div>

        <div class="report-actions no-print">
            <a href="reports.php" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>

            <button type="button" onclick="window.print()" class="btn btn-outline-primary">
                <i class="fa-solid fa-print"></i> Print
            </button>

            <a href="?start_date=<?= e($startDate) ?>&end_date=<?= e($endDate) ?>&export=csv"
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
                    <input type="date" class="form-control" id="start_date"
                           name="start_date" value="<?= e($startDate) ?>" required>
                </div>

                <div class="col-md-4">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date"
                           name="end_date" value="<?= e($endDate) ?>" required>
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-filter"></i> Generate Report
                    </button>

                    <a href="sales_report.php" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-money-bill-wave"></i> Total Sales</p>
                <h4>Rs. <?= number_format($totalSales, 2) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-receipt"></i> Transactions</p>
                <h4><?= number_format($transactionCount) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-percent"></i> Total Discount</p>
                <h4>Rs. <?= number_format($totalDiscount, 2) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-file-invoice-dollar"></i> Total VAT</p>
                <h4>Rs. <?= number_format($totalVat, 2) ?></h4>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <strong>Sales Transactions</strong>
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
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Payment</th>
                            <th>Discount</th>
                            <th>VAT</th>
                            <th>Grand Total</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($transactionCount > 0): ?>
                        <?php foreach ($sales as $index => $sale): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= e($sale['invoice_number']) ?></td>
                                <td><?= e($sale['customer_name'] ?: 'Walk-in Customer') ?></td>
                                <td><?= e($sale['sale_date']) ?></td>
                                <td><?= e($sale['payment_method']) ?></td>
                                <td>Rs. <?= number_format((float)$sale['discount'], 2) ?></td>
                                <td>Rs. <?= number_format((float)$sale['vat'], 2) ?></td>
                                <td>
                                    <strong>
                                        Rs. <?= number_format((float)$sale['grand_total'], 2) ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr class="table-light">
                            <td colspan="5"><strong>TOTAL</strong></td>
                            <td><strong>Rs. <?= number_format($totalDiscount, 2) ?></strong></td>
                            <td><strong>Rs. <?= number_format($totalVat, 2) ?></strong></td>
                            <td><strong>Rs. <?= number_format($totalSales, 2) ?></strong></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-secondary">
                                No sales transactions found for this date range.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="text-secondary small mb-0">
                Report generated on <?= date('Y-m-d H:i:s') ?>
            </p>
        </div>
    </div>
</div>

</body>
</html>
