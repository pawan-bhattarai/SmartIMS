<?php

session_start();

require_once "../../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../auth/login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| SALES SUMMARY
|--------------------------------------------------------------------------
*/

// Today's sales
$todaySales = 0;

$query = "
    SELECT COALESCE(SUM(grand_total), 0) AS total
    FROM sales
    WHERE sale_date = CURDATE()
";

$result = $conn->query($query);

if ($result) {
    $row = $result->fetch_assoc();
    $todaySales = $row["total"];
}


// Today's transactions
$todayTransactions = 0;

$query = "
    SELECT COUNT(*) AS total
    FROM sales
    WHERE sale_date = CURDATE()
";

$result = $conn->query($query);

if ($result) {
    $row = $result->fetch_assoc();
    $todayTransactions = $row["total"];
}


// Total sales
$totalSales = 0;

$query = "
    SELECT COUNT(*) AS total
    FROM sales
";

$result = $conn->query($query);

if ($result) {
    $row = $result->fetch_assoc();
    $totalSales = $row["total"];
}


// Total revenue
$totalRevenue = 0;

$query = "
    SELECT COALESCE(SUM(grand_total), 0) AS total
    FROM sales
";

$result = $conn->query($query);

if ($result) {
    $row = $result->fetch_assoc();
    $totalRevenue = $row["total"];
}


/*
|--------------------------------------------------------------------------
| SALES LIST
|--------------------------------------------------------------------------
*/

$query = "
    SELECT 
        s.sale_id,
        s.invoice_number,
        s.customer_name,
        s.sale_date,
        s.payment_method,
        s.discount,
        s.vat,
        s.grand_total,
        u.full_name AS created_by
    FROM sales s
    LEFT JOIN users u
        ON s.created_by = u.user_id
    ORDER BY s.sale_id DESC
";

$salesResult = $conn->query($query);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SmartIMS | Sales</title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- Dashboard CSS -->
    <link
        rel="stylesheet"
        href="../../assets/css/dashboard.css">

    <!-- Sales CSS -->
    <link
        rel="stylesheet"
        href="sales.css">

</head>

<body>

<div class="dashboard-wrapper">

    <?php require_once "../../includes/slidebar.php"; ?>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <!-- TOP HEADER -->

        <div class="sales-header">

            <div>

                <h2 class="sales-title">

                    <i class="fa-solid fa-cart-shopping"></i>

                    Sales Management

                </h2>

                <p class="sales-subtitle">

                    Manage sales transactions, payments and customer orders.

                </p>

            </div>


         <div class="d-flex gap-2">

    <a
        href="sales_return.php"
        class="btn btn-outline-danger">

        <i class="fa-solid fa-rotate-left"></i>

        Sales Return

    </a>

    <a
        href="sale_create.php"
        class="btn btn-primary">

        <i class="fa-solid fa-plus"></i>

        New Sale

    </a>

</div>

</div>

        <!-- SUMMARY CARDS -->

        <div class="row g-4 mb-4">

            <!-- TODAY SALES -->

            <div class="col-xl-3 col-md-6">

                <div class="sales-stat-card">

                    <div class="stat-icon sales-icon">

                        <i class="fa-solid fa-money-bill-trend-up"></i>

                    </div>

                    <div>

                        <p>Today's Sales</p>

                        <h3>

                            Rs.
                            <?php echo number_format($todaySales, 2); ?>

                        </h3>

                    </div>

                </div>

            </div>


            <!-- TRANSACTIONS -->

            <div class="col-xl-3 col-md-6">

                <div class="sales-stat-card">

                    <div class="stat-icon transaction-icon">

                        <i class="fa-solid fa-receipt"></i>

                    </div>

                    <div>

                        <p>Today's Transactions</p>

                        <h3>

                            <?php echo $todayTransactions; ?>

                        </h3>

                    </div>

                </div>

            </div>


            <!-- TOTAL SALES -->

            <div class="col-xl-3 col-md-6">

                <div class="sales-stat-card">

                    <div class="stat-icon total-icon">

                        <i class="fa-solid fa-file-invoice"></i>

                    </div>

                    <div>

                        <p>Total Transactions</p>

                        <h3>

                            <?php echo $totalSales; ?>

                        </h3>

                    </div>

                </div>

            </div>


            <!-- TOTAL REVENUE -->

            <div class="col-xl-3 col-md-6">

                <div class="sales-stat-card">

                    <div class="stat-icon revenue-icon">

                        <i class="fa-solid fa-chart-line"></i>

                    </div>

                    <div>

                        <p>Total Revenue</p>

                        <h3>

                            Rs.
                            <?php echo number_format($totalRevenue, 2); ?>

                        </h3>

                    </div>

                </div>

            </div>

        </div>


        <!-- SALES TABLE CARD -->

        <div class="sales-table-card">


            <!-- TABLE HEADER -->

            <div class="sales-table-header">

                <div>

                    <h4>

                        Recent Sales

                    </h4>

                    <p>

                        View and manage all sales transactions.

                    </p>

                </div>


                <div class="sales-search">

                    <div class="input-group">

                        <span class="input-group-text">

                            <i class="fa-solid fa-magnifying-glass"></i>

                        </span>

                        <input
                            type="text"
                            id="salesSearch"
                            class="form-control"
                            placeholder="Search invoice or customer...">

                    </div>

                </div>

            </div>


            <!-- TABLE -->

            <div class="table-responsive">

                <table
                    class="table sales-table align-middle"
                    id="salesTable">

                    <thead>

                        <tr>

                            <th>#</th>

                            <th>Invoice</th>

                            <th>Customer</th>

                            <th>Date</th>

                            <th>Payment</th>

                            <th>Discount</th>

                            <th>VAT</th>

                            <th>Total</th>

                            <th>Created By</th>

                            <th class="text-center">
                                Action
                            </th>

                        </tr>

                    </thead>

                    

                    <tbody>

                    <?php

                    if ($salesResult && $salesResult->num_rows > 0):

                        $counter = 1;

                        while ($sale = $salesResult->fetch_assoc()):

                    ?>

                        <tr>

                            <td>

                                <?php echo $counter++; ?>

                            </td>


                            <td>

                                <span class="invoice-badge">

                                    <?php
                                    echo htmlspecialchars(
                                        $sale["invoice_number"] ?? "N/A"
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <strong>

                                    <?php

                                    echo htmlspecialchars(
                                        $sale["customer_name"]
                                        ?: "Walk-in Customer"
                                    );

                                    ?>

                                </strong>

                            </td>


                            <td>

                                <?php

                                echo date(
                                    "d M Y",
                                    strtotime($sale["sale_date"])
                                );

                                ?>

                            </td>


                            <td>

                                <?php

                                $payment =
                                    $sale["payment_method"]
                                    ?: "Not Set";

                                ?>

                                <span class="payment-badge">

                                    <?php
                                    echo htmlspecialchars($payment);
                                    ?>

                                </span>

                            </td>


                            <td>

                                Rs.
                                <?php

                                echo number_format(
                                    $sale["discount"] ?? 0,
                                    2
                                );

                                ?>

                            </td>


                            <td>

                                Rs.
                                <?php

                                echo number_format(
                                    $sale["vat"] ?? 0,
                                    2
                                );

                                ?>

                            </td>


                            <td>

                                <strong class="sale-total">

                                    Rs.
                                    <?php

                                    echo number_format(
                                        $sale["grand_total"] ?? 0,
                                        2
                                    );

                                    ?>

                                </strong>

                            </td>


                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $sale["created_by"]
                                    ?: "Unknown"
                                );

                                ?>

                            </td>


                            <td class="text-center">

                                <div class="sale-actions">

                                    <!-- VIEW -->

                                    <a
                                        href="sale_view.php?id=<?php echo $sale["sale_id"]; ?>"
                                        class="action-btn view-btn"
                                        title="View Sale">

                                        <i class="fa-solid fa-eye"></i>

                                    </a>


                                    <!-- EDIT -->

                                    <a
                                        href="sale_edit.php?id=<?php echo $sale["sale_id"]; ?>"
                                        class="action-btn edit-btn"
                                        title="Edit Sale">

                                        <i class="fa-solid fa-pen"></i>

                                    </a>


                                    <!-- RETURN -->

                                    <a
                                        href="sales_return.php?id=<?php echo $sale["sale_id"]; ?>"
                                        class="action-btn return-btn"
                                        title="Sales Return">

                                        <i class="fa-solid fa-rotate-left"></i>

                                    </a>


                                    <!-- DELETE -->

                                    <a
                                        href="sale_delete.php?id=<?php echo $sale["sale_id"]; ?>"
                                        class="action-btn delete-btn"
                                        title="Delete Sale"
                                        onclick="return confirm('Are you sure you want to delete this sale?');">

                                        <i class="fa-solid fa-trash"></i>

                                    </a>

                                </div>

                            </td>

                        </tr>


                    <?php

                        endwhile;

                    else:

                    ?>

                        <tr>

                            <td
                                colspan="10"
                                class="text-center py-5">

                                <div class="empty-sales">

                                    <i
                                        class="fa-solid fa-cart-shopping">
                                    </i>

                                    <h5>
                                        No Sales Found
                                    </h5>

                                    <p>
                                        Start by creating your first sale.
                                    </p>

                                    <a
                                        href="sale_create.php"
                                        class="btn btn-primary">

                                        <i class="fa-solid fa-plus"></i>

                                        Create Sale

                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>


<!-- SEARCH SCRIPT -->

<script>

document
    .getElementById("salesSearch")
    .addEventListener("keyup", function () {

        let searchValue =
            this.value.toLowerCase();

        let rows =
            document.querySelectorAll(
                "#salesTable tbody tr"
            );

        rows.forEach(function (row) {

            let rowText =
                row.textContent.toLowerCase();

            row.style.display =
                rowText.includes(searchValue)
                    ? ""
                    : "none";

        });

    });

</script>


<!-- Bootstrap JS -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
</script>

</body>

</html>