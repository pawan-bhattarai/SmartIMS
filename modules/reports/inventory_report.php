
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

require_once '../../config/database.php';

$filter = $_GET['filter'] ?? 'all';

$allowedFilters = ['all', 'low', 'out'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

// Build query using known products and categories columns.
$sql = "SELECT
            p.product_id,
            p.product_name,
            p.brand,
            p.sku,
            p.stock_quantity,
            p.minimum_stock,
            p.purchase_price,
            p.selling_price,
            p.unit,
            c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id";

if ($filter === 'low') {
    $sql .= " WHERE p.stock_quantity > 0
              AND p.stock_quantity <= p.minimum_stock";
} elseif ($filter === 'out') {
    $sql .= " WHERE p.stock_quantity <= 0";
}

$sql .= " ORDER BY p.product_name ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to generate inventory report. Please check your database columns.");
}

$products = [];
$totalUnits = 0;
$totalStockValue = 0;
$lowStockCount = 0;
$outOfStockCount = 0;

while ($row = $result->fetch_assoc()) {
    $products[] = $row;

    $quantity = (int) $row['stock_quantity'];
    $purchasePrice = (float) $row['purchase_price'];

    $totalUnits += $quantity;
    $totalStockValue += $quantity * $purchasePrice;

    if ($quantity <= 0) {
        $outOfStockCount++;
    } elseif ($quantity <= (int) $row['minimum_stock']) {
        $lowStockCount++;
    }
}

$totalProducts = count($products);

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "SmartIMS_Inventory_Report_" . date('Y-m-d') . ".csv";

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    // UTF-8 BOM for better Excel compatibility.
    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'Product ID',
        'Product Name',
        'Brand',
        'SKU',
        'Category',
        'Stock Quantity',
        'Minimum Stock',
        'Unit',
        'Purchase Price',
        'Selling Price',
        'Stock Value'
    ]);

    foreach ($products as $product) {
        $quantity = (int) $product['stock_quantity'];
        $purchasePrice = (float) $product['purchase_price'];

        fputcsv($output, [
            $product['product_id'],
            $product['product_name'],
            $product['brand'],
            $product['sku'],
            $product['category_name'] ?? '',
            $quantity,
            $product['minimum_stock'],
            $product['unit'],
            number_format($purchasePrice, 2, '.', ''),
            number_format((float) $product['selling_price'], 2, '.', ''),
            number_format($quantity * $purchasePrice, 2, '.', '')
        ]);
    }

    fputcsv($output, []);
    fputcsv($output, ['Products in report', $totalProducts]);
    fputcsv($output, ['Total units in report', $totalUnits]);
    fputcsv($output, ['Low-stock products in report', $lowStockCount]);
    fputcsv($output, ['Out-of-stock products in report', $outOfStockCount]);
    fputcsv($output, ['Inventory value in report', number_format($totalStockValue, 2, '.', '')]);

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
    <title>Inventory Report | SmartIMS</title>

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
            <h2><i class="fa-solid fa-boxes-stacked"></i> Inventory Report</h2>
            <p class="text-secondary mb-0">
                Monitor product quantities, stock availability, and inventory value.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="reports.php" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>

            <button type="button" onclick="window.print()" class="btn btn-outline-primary">
                <i class="fa-solid fa-print"></i> Print
            </button>

            <a href="?filter=<?= e($filter) ?>&export=csv" class="btn btn-success">
                <i class="fa-solid fa-file-excel"></i> Download Excel (CSV)
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-box"></i> Products in Report</p>
                <h4><?= number_format($totalProducts) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-cubes"></i> Total Units</p>
                <h4><?= number_format($totalUnits) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-triangle-exclamation"></i> Low Stock</p>
                <h4><?= number_format($lowStockCount) ?></h4>
            </div>
        </div>

        <div class="col-md-3">
            <div class="summary-card">
                <p><i class="fa-solid fa-coins"></i> Stock Value</p>
                <h4>Rs. <?= number_format($totalStockValue, 2) ?></h4>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <strong>Product Stock Details</strong>

            <form method="GET" class="d-flex gap-2 no-print">
                <select name="filter" class="form-select" aria-label="Filter products">
                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>
                        All Products
                    </option>
                    <option value="low" <?= $filter === 'low' ? 'selected' : '' ?>>
                        Low Stock
                    </option>
                    <option value="out" <?= $filter === 'out' ? 'selected' : '' ?>>
                        Out of Stock
                    </option>
                </select>

                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover report-table">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Brand</th>
                            <th>SKU</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Minimum Stock</th>
                            <th>Purchase Price</th>
                            <th>Selling Price</th>
                            <th>Stock Value</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($totalProducts > 0): ?>
                        <?php foreach ($products as $index => $product): ?>
                            <?php
                            $quantity = (int) $product['stock_quantity'];
                            $minimum = (int) $product['minimum_stock'];

                            if ($quantity <= 0) {
                                $status = 'Out of Stock';
                                $badgeClass = 'bg-danger';
                            } elseif ($quantity <= $minimum) {
                                $status = 'Low Stock';
                                $badgeClass = 'bg-warning text-dark';
                            } else {
                                $status = 'In Stock';
                                $badgeClass = 'bg-success';
                            }
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= e($product['product_name']) ?></td>
                                <td><?= e($product['brand'] ?? '') ?></td>
                                <td><?= e($product['sku'] ?? '') ?></td>
                                <td><?= e($product['category_name'] ?? 'Uncategorized') ?></td>
                                <td>
                                    <?= number_format($quantity) ?>
                                    <?= e($product['unit'] ?? '') ?>
                                </td>
                                <td><?= number_format($minimum) ?></td>
                                <td>Rs. <?= number_format((float)$product['purchase_price'], 2) ?></td>
                                <td>Rs. <?= number_format((float)$product['selling_price'], 2) ?></td>
                                <td>
                                    Rs. <?= number_format(
                                        $quantity * (float)$product['purchase_price'],
                                        2
                                    ) ?>
                                </td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e($status) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="text-center py-4 text-secondary">
                                No products found for this filter.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="text-secondary small mb-0">
                Inventory value is estimated using current stock quantity multiplied by purchase price.
            </p>
        </div>
    </div>
</div>

</body>
</html>
