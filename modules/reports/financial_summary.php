
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

require_once '../../config/database.php';

// Default date range: current month
$startDate = date('Y-m-01');
$endDate = date('Y-m-d');

// Accept valid date filters
if (isset($_GET['start_date']) && $_GET['start_date'] !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $_GET['start_date']);

    if ($date && $date->format('Y-m-d') === $_GET['start_date']) {
        $startDate = $date->format('Y-m-d');
    }
}

if (isset($_GET['end_date']) && $_GET['end_date'] !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $_GET['end_date']);

    if ($date && $date->format('Y-m-d') === $_GET['end_date']) {
        $endDate = $date->format('Y-m-d');
    }
}

if ($startDate > $endDate) {
    $temp = $startDate;
    $startDate = $endDate;
    $endDate = $temp;
}

// Sales summary
$salesSql = "
    SELECT
        COUNT(*) AS total_transactions,
        COALESCE(SUM(grand_total), 0) AS total_sales,
        COALESCE(SUM(discount), 0) AS total_discount,
        COALESCE(SUM(vat), 0) AS total_vat
    FROM sales
    WHERE sale_date BETWEEN ? AND ?
";

$salesStmt = $conn->prepare($salesSql);
$salesStmt->bind_param("ss", $startDate, $endDate);
$salesStmt->execute();
$salesSummary = $salesStmt->get_result()->fetch_assoc();
$salesStmt->close();

// Purchase summary
$purchaseSql = "
    SELECT
        COUNT(*) AS total_purchases,
        COALESCE(SUM(total_amount), 0) AS total_purchase_amount,
        COALESCE(SUM(
            CASE WHEN payment_status = 'Paid'
            THEN total_amount ELSE 0 END
        ), 0) AS paid_amount,
        COALESCE(SUM(
            CASE WHEN payment_status = 'Pending'
            THEN total_amount ELSE 0 END
        ), 0) AS pending_amount,
        COALESCE(SUM(
            CASE WHEN payment_status = 'Partial'
            THEN total_amount ELSE 0 END
        ), 0) AS partial_amount
    FROM purchases
    WHERE purchase_date BETWEEN ? AND ?
";

$purchaseStmt = $conn->prepare($purchaseSql);
$purchaseStmt->bind_param("ss", $startDate, $endDate);
$purchaseStmt->execute();
$purchaseSummary = $purchaseStmt->get_result()->fetch_assoc();
$purchaseStmt->close();

// Currency formatting
function formatMoney($amount)
{
    return 'Rs. ' . number_format((float) $amount, 2);
}

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="financial_summary.csv"');

    $output = fopen('php://output', 'w');

    // UTF-8 BOM for Excel compatibility
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, ['SmartIMS Financial Summary']);
    fputcsv($output, ['Start Date', $startDate]);
    fputcsv($output, ['End Date', $endDate]);
    fputcsv($output, []);

    fputcsv($output, ['Metric', 'Amount / Count']);
    fputcsv($output, ['Total Sales', $salesSummary['total_sales']]);
    fputcsv($output, [
        'Total Transactions',
        $salesSummary['total_transactions']
    ]);
    fputcsv($output, ['Sales Discounts', $salesSummary['total_discount']]);
    fputcsv($output, ['VAT Collected', $salesSummary['total_vat']]);
    fputcsv($output, [
        'Total Purchases',
        $purchaseSummary['total_purchase_amount']
    ]);
    fputcsv($output, [
        'Purchase Records',
        $purchaseSummary['total_purchases']
    ]);
    fputcsv($output, ['Paid Purchases', $purchaseSummary['paid_amount']]);
    fputcsv($output, [
        'Pending Purchases',
        $purchaseSummary['pending_amount']
    ]);
    fputcsv($output, [
        'Partial Payment Purchases',
        $purchaseSummary['partial_amount']
    ]);

    fclose($output);
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Summary - SmartIMS</title>

    <link rel="stylesheet" href="reports.css">

    <style>
        .financial-content {
            padding: 24px;
        }

        .financial-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 24px;
        }

        .financial-header h2 {
            margin: 0 0 6px;
        }

        .financial-filter {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px;
            margin-bottom: 24px;
            background: #fff;
            border-radius: 10px;
        }

        .financial-filter label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .financial-filter input {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .financial-btn {
            display: inline-block;
            padding: 10px 14px;
            border: none;
            border-radius: 5px;
            background: #1769aa;
            color: white;
            text-decoration: none;
            cursor: pointer;
        }

        .financial-btn:hover {
            opacity: 0.9;
        }

        .financial-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .financial-card {
            padding: 20px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .financial-card h4 {
            margin: 0 0 12px;
            color: #555;
            font-size: 14px;
        }

        .financial-card .amount {
            font-size: 23px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .financial-section {
            padding: 20px;
            margin-bottom: 22px;
            background: #fff;
            border-radius: 10px;
        }

        .financial-section h3 {
            margin-top: 0;
        }

        .financial-table {
            width: 100%;
            border-collapse: collapse;
        }

        .financial-table th,
        .financial-table td {
            padding: 12px;
            border-bottom: 1px solid #e5e5e5;
            text-align: left;
        }

        .financial-table th {
            background: #f5f7fa;
        }

        .financial-note {
            color: #666;
            font-size: 13px;
            line-height: 1.6;
        }

        @media print {
            .financial-filter,
            .financial-actions,
            .sidebar {
                display: none !important;
            }

            .financial-content {
                padding: 0;
            }

            .financial-card,
            .financial-section {
                box-shadow: none;
                border: 1px solid #ddd;
                break-inside: avoid;
            }
        }
    </style>
    <style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        background: #f1f5f9;
        color: #1e293b;
        font-family: Arial, sans-serif;
    }

    /* Sidebar */

    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 250px;
        height: 100vh;
        background: #172b4d;
        padding: 20px 15px;
        overflow-y: auto;
        z-index: 1000;
    }

    .sidebar-logo {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 5px 20px;
        border-bottom: 1px solid #40516b;
    }

    .sidebar-logo img {
        width: 50px;
        height: 50px;
        object-fit: contain;
        border-radius: 50%;
        background: white;
    }

    .sidebar-logo h2 {
        color: white;
        font-size: 24px;
        margin: 0;
    }

    .sidebar-menu {
        list-style: none;
        padding: 15px 0;
        margin: 0;
    }

    .sidebar-menu li {
        margin-bottom: 6px;
    }

    .sidebar-menu a,
    .sidebar-logout a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        color: #e2e8f0;
        text-decoration: none;
        border-radius: 8px;
        font-size: 15px;
    }

    .sidebar-menu a:hover,
    .sidebar-menu a.active {
        background: #2563eb;
        color: white;
    }

    .sidebar-logout {
        border-top: 1px solid #40516b;
        padding-top: 12px;
    }

    .sidebar-logout a:hover {
        background: #dc2626;
        color: white;
    }

    /* Main Report Content */

    .main-content {
        margin-left: 250px;
        padding: 30px;
        min-height: 100vh;
    }

    /* Tables */

    .main-content table {
        width: 100%;
        border-collapse: collapse;
        background: white;
        border-radius: 10px;
        overflow: hidden;
    }

    .main-content table th,
    .main-content table td {
        padding: 14px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }

    .main-content table th {
        background: #e2e8f0;
        color: #172b4d;
    }

    .main-content table tr:hover {
        background: #f8fafc;
    }

    /* Responsive */

    @media (max-width: 768px) {
        .sidebar {
            position: relative;
            width: 100%;
            height: auto;
        }

        .main-content {
            margin-left: 0;
            padding: 15px;
        }
    }

    @media print {
        .sidebar {
            display: none;
        }

        .main-content {
            margin-left: 0;
            padding: 0;
        }
    }
</style>
</head>

<body>

<?php include '../../includes/slidebar.php'; ?>

<div class="main-content financial-content">

    <div class="financial-header">
        <div>
            <h2>Financial Summary Report</h2>
            <p>
                Financial overview from
                <?= htmlspecialchars($startDate) ?>
                to
                <?= htmlspecialchars($endDate) ?>
            </p>
        </div>

        <div class="financial-actions">
            <a
                class="financial-btn"
                href="?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&export=csv"
            >
                Export CSV
            </a>

            <button
                type="button"
                class="financial-btn"
                onclick="window.print()"
            >
                Print Report
            </button>
        </div>
    </div>

    <form method="GET" class="financial-filter">
        <div>
            <label for="start_date">Start Date</label>
            <input
                type="date"
                id="start_date"
                name="start_date"
                value="<?= htmlspecialchars($startDate) ?>"
                required
            >
        </div>

        <div>
            <label for="end_date">End Date</label>
            <input
                type="date"
                id="end_date"
                name="end_date"
                value="<?= htmlspecialchars($endDate) ?>"
                required
            >
        </div>

        <button type="submit" class="financial-btn">
            Apply Filter
        </button>
    </form>

    <div class="financial-cards">

        <div class="financial-card">
            <h4>Total Sales</h4>
            <div class="amount">
                <?= formatMoney($salesSummary['total_sales']) ?>
            </div>
        </div>

        <div class="financial-card">
            <h4>Total Purchases</h4>
            <div class="amount">
                <?= formatMoney($purchaseSummary['total_purchase_amount']) ?>
            </div>
        </div>

        <div class="financial-card">
            <h4>Total Transactions</h4>
            <div class="amount">
                <?= number_format((int) $salesSummary['total_transactions']) ?>
            </div>
        </div>

        <div class="financial-card">
            <h4>Purchase Records</h4>
            <div class="amount">
                <?= number_format((int) $purchaseSummary['total_purchases']) ?>
            </div>
        </div>

    </div>

    <div class="financial-section">
        <h3>Sales Breakdown</h3>

        <table class="financial-table">
            <tbody>
                <tr>
                    <th>Total Sales</th>
                    <td><?= formatMoney($salesSummary['total_sales']) ?></td>
                </tr>
                <tr>
                    <th>Discounts</th>
                    <td><?= formatMoney($salesSummary['total_discount']) ?></td>
                </tr>
                <tr>
                    <th>VAT Collected</th>
                    <td><?= formatMoney($salesSummary['total_vat']) ?></td>
                </tr>
                <tr>
                    <th>Number of Transactions</th>
                    <td><?= number_format((int) $salesSummary['total_transactions']) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="financial-section">
        <h3>Purchase Payment Breakdown</h3>

        <table class="financial-table">
            <tbody>
                <tr>
                    <th>Total Purchase Amount</th>
                    <td><?= formatMoney($purchaseSummary['total_purchase_amount']) ?></td>
                </tr>
                <tr>
                    <th>Paid Purchases</th>
                    <td><?= formatMoney($purchaseSummary['paid_amount']) ?></td>
                </tr>
                <tr>
                    <th>Pending Purchases</th>
                    <td><?= formatMoney($purchaseSummary['pending_amount']) ?></td>
                </tr>
                <tr>
                    <th>Partial Payment Purchases</th>
                    <td><?= formatMoney($purchaseSummary['partial_amount']) ?></td>
                </tr>
            </tbody>
        </table>

        <p class="financial-note">
            Paid, pending, and partial figures are grouped by each
            purchase record's payment status. They are not necessarily
            the exact cash paid or outstanding balance when a purchase
            has been partially paid.
        </p>
    </div>

    <p class="financial-note">
        This report summarizes recorded sales and purchases; it does not
        calculate net profit, operating expenses, or cash flow.
    </p>

</div>

</body>
</html>
