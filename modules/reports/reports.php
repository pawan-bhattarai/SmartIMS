<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports | SmartIMS</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
        }

        /* SIDEBAR */

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background: #172b4d;
            color: white;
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
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }

        .sidebar-menu li {
            margin-bottom: 6px;
        }

        .sidebar-menu a,
        .sidebar-logout a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 13px 15px;
            color: #e2e8f0;
            text-decoration: none;
            border-radius: 8px;
            font-size: 16px;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #2563eb;
            color: white;
        }

        .sidebar-menu i,
        .sidebar-logout i {
            width: 22px;
            text-align: center;
            font-size: 18px;
        }

        .sidebar-logout {
            border-top: 1px solid #40516b;
            padding-top: 12px;
        }

        .sidebar-logout a:hover {
            background: #dc2626;
        }

        /* MAIN CONTENT */

        .reports-page {
            margin-left: 250px;
            padding: 35px;
            min-height: 100vh;
        }

        .reports-header {
            margin-bottom: 30px;
        }

        .reports-header h1 {
            font-size: 32px;
            color: #172b4d;
            margin-bottom: 10px;
        }

        .reports-header p {
            color: #64748b;
            font-size: 16px;
        }

        /* REPORT GRID */

        .reports-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        /* REPORT CARDS */

        .report-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            transition: transform 0.2s;
        }

        .report-card:hover {
            transform: translateY(-4px);
        }

        .report-icon {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #dbeafe;
            color: #2563eb;
            border-radius: 12px;
            font-size: 25px;
            margin-bottom: 18px;
        }

        .report-card h3 {
            font-size: 21px;
            color: #172b4d;
            margin-bottom: 12px;
        }

        .report-card p {
            color: #64748b;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .report-btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            text-decoration: none;
            padding: 11px 20px;
            border-radius: 7px;
            font-size: 14px;
            margin-top: auto;
        }

        .report-btn:hover {
            background: #1d4ed8;
        }

        /* RESPONSIVE DESIGN */

        @media (max-width: 1000px) {
            .reports-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .reports-page {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<?php include '../../includes/slidebar.php'; ?>

<main class="reports-page">

    <header class="reports-header">
        <h1>Reports</h1>
        <p>View and manage your SmartIMS business reports.</p>
    </header>

    <div class="reports-grid">

        <!-- Sales Report -->
        <div class="report-card">
            <div class="report-icon">
                <i class="fa-solid fa-chart-line"></i>
            </div>

            <h3>Sales Report</h3>

            <p>
                View sales transactions, discounts,
                VAT and total sales.
            </p>

            <a href="sales_report.php" class="report-btn">
                View Report
            </a>
        </div>

        <!-- Inventory Report -->
        <div class="report-card">
            <div class="report-icon">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>

            <h3>Inventory Report</h3>

            <p>
                Monitor stock quantities, low-stock
                products and inventory value.
            </p>

            <a href="inventory_report.php" class="report-btn">
                View Report
            </a>
        </div>

        <!-- Purchase Report -->
        <div class="report-card">
            <div class="report-icon">
                <i class="fa-solid fa-cart-shopping"></i>
            </div>

            <h3>Purchase Report</h3>

            <p>
                Review purchases, suppliers
                and payment statuses.
            </p>

            <a href="purchase_report.php" class="report-btn">
                View Report
            </a>
        </div>

        <!-- Financial Summary -->
        <div class="report-card">
            <div class="report-icon">
                <i class="fa-solid fa-wallet"></i>
            </div>

            <h3>Financial Summary Report</h3>

            <p>
                View summarized sales, purchases,
                discounts and VAT.
            </p>

            <a href="financial_summary.php" class="report-btn">
                View Report
            </a>
        </div>

    </div>

</main>

</body>
</html>