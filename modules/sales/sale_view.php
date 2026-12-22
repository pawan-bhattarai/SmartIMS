<?php

session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../auth/login.php");
    exit();
}

$sale_id = intval($_GET["id"] ?? 0);

if ($sale_id <= 0) {
    header("Location: sales.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| Get Sale Information
|--------------------------------------------------------------------------
*/

$saleStmt = $conn->prepare("
    SELECT
        s.*,
        u.full_name AS created_by_name
    FROM sales s
    LEFT JOIN users u
        ON s.created_by = u.user_id
    WHERE s.sale_id = ?
");

$saleStmt->bind_param("i", $sale_id);
$saleStmt->execute();

$saleResult = $saleStmt->get_result();
$sale = $saleResult->fetch_assoc();

$saleStmt->close();


if (!$sale) {
    header("Location: sales.php?error=Sale not found");
    exit();
}


/*
|--------------------------------------------------------------------------
| Get Sale Details
|--------------------------------------------------------------------------
*/

$detailStmt = $conn->prepare("
    SELECT
        sd.*,
        p.product_name,
        p.brand,
        p.unit
    FROM sale_details sd
    INNER JOIN products p
        ON sd.product_id = p.product_id
    WHERE sd.sale_id = ?
    ORDER BY sd.sale_detail_id ASC
");

$detailStmt->bind_param("i", $sale_id);
$detailStmt->execute();

$detailResult = $detailStmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        SmartIMS | Invoice <?php echo htmlspecialchars($sale["invoice_number"]); ?>
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link
        rel="stylesheet"
        href="../../assets/css/dashboard.css">

    <link
        rel="stylesheet"
        href="sales.css">

</head>


<body>


<div class="dashboard-wrapper">


    <?php require_once "../../includes/slidebar.php"; ?>


    <main class="main-content">


        <!-- ACTION BAR -->

        <div class="invoice-action-bar no-print">

            <a
                href="sales.php"
                class="back-sales-btn">

                <i class="fa-solid fa-arrow-left"></i>

                Back to Sales

            </a>


            <div class="invoice-actions">

                <a
                    href="sale_edit.php?id=<?php echo $sale_id; ?>"
                    class="btn btn-outline-primary">

                    <i class="fa-solid fa-pen"></i>

                    Edit

                </a>


                <button
                    type="button"
                    onclick="window.print()"
                    class="btn btn-primary">

                    <i class="fa-solid fa-print"></i>

                    Print Invoice

                </button>

            </div>

        </div>


        <!-- INVOICE -->

        <div class="invoice-container">


            <!-- HEADER -->

            <div class="invoice-header">


                <div class="invoice-brand">


                    <div class="invoice-logo">

                        <i class="fa-solid fa-boxes-stacked"></i>

                    </div>


                    <div>

                        <h2>
                            SmartIMS
                        </h2>

                        <p>
                            Inventory & Sales Management System
                        </p>

                    </div>


                </div>


                <div class="invoice-title">

                    <h3>
                        SALES INVOICE
                    </h3>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $sale["invoice_number"]
                        );
                        ?>

                    </strong>

                </div>


            </div>


            <hr>


            <!-- CUSTOMER INFORMATION -->

            <div class="invoice-info-row">


                <div>

                    <span>
                        Customer
                    </span>

                    <strong>

                        <?php

                        echo htmlspecialchars(
                            $sale["customer_name"]
                            ?: "Walk-in Customer"
                        );

                        ?>

                    </strong>

                </div>


                <div>

                    <span>
                        Sale Date
                    </span>

                    <strong>

                        <?php

                        echo date(
                            "d M Y",
                            strtotime($sale["sale_date"])
                        );

                        ?>

                    </strong>

                </div>


                <div>

                    <span>
                        Payment Method
                    </span>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $sale["payment_method"]
                            ?: "N/A"
                        );
                        ?>

                    </strong>

                </div>


            </div>


            <!-- PRODUCT TABLE -->

            <div class="table-responsive mt-4">

                <table class="table invoice-table">

                    <thead>

                        <tr>

                            <th>#</th>

                            <th>Product</th>

                            <th>Unit</th>

                            <th class="text-center">
                                Quantity
                            </th>

                            <th class="text-end">
                                Price
                            </th>

                            <th class="text-end">
                                Subtotal
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php

                    $counter = 1;

                    while ($detail = $detailResult->fetch_assoc()):

                    ?>


                        <tr>

                            <td>
                                <?php echo $counter++; ?>
                            </td>


                            <td>

                                <strong>

                                    <?php
                                    echo htmlspecialchars(
                                        $detail["product_name"]
                                    );
                                    ?>

                                </strong>


                                <?php if (!empty($detail["brand"])): ?>

                                    <small>

                                        <?php
                                        echo htmlspecialchars(
                                            $detail["brand"]
                                        );
                                        ?>

                                    </small>

                                <?php endif; ?>

                            </td>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $detail["unit"] ?: "pcs"
                                );
                                ?>

                            </td>


                            <td class="text-center">

                                <?php
                                echo intval(
                                    $detail["quantity"]
                                );
                                ?>

                            </td>


                            <td class="text-end">

                                Rs.

                                <?php
                                echo number_format(
                                    $detail["selling_price"],
                                    2
                                );
                                ?>

                            </td>


                            <td class="text-end">

                                <strong>

                                    Rs.

                                    <?php
                                    echo number_format(
                                        $detail["subtotal"],
                                        2
                                    );
                                    ?>

                                </strong>

                            </td>

                        </tr>


                    <?php endwhile; ?>


                    </tbody>

                </table>

            </div>


            <!-- TOTALS -->

            <div class="invoice-bottom">


                <div class="invoice-note">

                    <strong>
                        Thank you for your purchase!
                    </strong>

                    <p>
                        Please keep this invoice for your records.
                    </p>

                </div>


                <div class="invoice-total-box">


                    <div>

                        <span>
                            Subtotal
                        </span>

                        <strong>

                            Rs.

                            <?php

                            $subtotal =
                                floatval($sale["grand_total"])
                                + floatval($sale["discount"])
                                - floatval($sale["vat"]);

                            echo number_format(
                                $subtotal,
                                2
                            );

                            ?>

                        </strong>

                    </div>


                    <div>

                        <span>
                            Discount
                        </span>

                        <strong>

                            Rs.

                            <?php
                            echo number_format(
                                $sale["discount"] ?? 0,
                                2
                            );
                            ?>

                        </strong>

                    </div>


                    <div>

                        <span>
                            VAT
                        </span>

                        <strong>

                            Rs.

                            <?php
                            echo number_format(
                                $sale["vat"] ?? 0,
                                2
                            );
                            ?>

                        </strong>

                    </div>


                    <hr>


                    <div class="invoice-grand-total">

                        <span>
                            Grand Total
                        </span>

                        <strong>

                            Rs.

                            <?php
                            echo number_format(
                                $sale["grand_total"],
                                2
                            );
                            ?>

                        </strong>

                    </div>


                </div>


            </div>


            <!-- FOOTER -->

            <div class="invoice-footer">

                <span>

                    Generated by
                    <?php
                    echo htmlspecialchars(
                        $sale["created_by_name"]
                        ?: "SmartIMS User"
                    );
                    ?>

                </span>

                <span>
                    SmartIMS
                </span>

            </div>


        </div>


    </main>

</div>


</body>

</html>