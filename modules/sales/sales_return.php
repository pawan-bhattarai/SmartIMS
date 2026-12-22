<?php

session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../auth/login.php");
    exit();
}


$sale = null;
$details = [];

$invoice_search =
    trim($_GET["invoice"] ?? "");


/*
|--------------------------------------------------------------------------
| Search Invoice
|--------------------------------------------------------------------------
*/

if ($invoice_search !== "") {

    $stmt = $conn->prepare("
        SELECT *
        FROM sales
        WHERE invoice_number = ?
    ");

    $stmt->bind_param(
        "s",
        $invoice_search
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $sale =
        $result->fetch_assoc();

    $stmt->close();


    if ($sale) {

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
        ");

        $detailStmt->bind_param(
            "i",
            $sale["sale_id"]
        );

        $detailStmt->execute();

        $detailResult =
            $detailStmt->get_result();


        while (
            $row =
            $detailResult->fetch_assoc()
        ) {

            $details[] = $row;

        }

        $detailStmt->close();
    }
}


/*
|--------------------------------------------------------------------------
| Process Return
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $sale_id =
        intval($_POST["sale_id"] ?? 0);

    $return_quantities =
        $_POST["return_quantity"] ?? [];


    if ($sale_id <= 0) {

        header(
            "Location: sales_return.php?error=Invalid sale."
        );

        exit();
    }


    $conn->begin_transaction();


    try {


        /*
        |--------------------------------------------------------------------------
        | Lock Sale
        |--------------------------------------------------------------------------
        */

        $saleStmt = $conn->prepare("
            SELECT *
            FROM sales
            WHERE sale_id = ?
            FOR UPDATE
        ");

        $saleStmt->bind_param(
            "i",
            $sale_id
        );

        $saleStmt->execute();

        $saleResult =
            $saleStmt->get_result();

        $saleData =
            $saleResult->fetch_assoc();

        $saleStmt->close();


        if (!$saleData) {
            throw new Exception(
                "Sale not found."
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Get Sale Details
        |--------------------------------------------------------------------------
        */

        $detailStmt = $conn->prepare("
            SELECT
                sale_detail_id,
                product_id,
                quantity
            FROM sale_details
            WHERE sale_id = ?
            FOR UPDATE
        ");

        $detailStmt->bind_param(
            "i",
            $sale_id
        );

        $detailStmt->execute();

        $detailResult =
            $detailStmt->get_result();


        $itemsReturned = 0;


        $stockStmt = $conn->prepare("
            UPDATE products
            SET stock_quantity =
                stock_quantity + ?
            WHERE product_id = ?
        ");


        $deleteDetailStmt = $conn->prepare("
            DELETE FROM sale_details
            WHERE sale_detail_id = ?
        ");


        $updateDetailStmt = $conn->prepare("
            UPDATE sale_details
            SET
                quantity = ?,
                subtotal = ?
            WHERE sale_detail_id = ?
        ");


        while (
            $detail =
            $detailResult->fetch_assoc()
        ) {


            $detail_id =
                intval(
                    $detail["sale_detail_id"]
                );

            $product_id =
                intval(
                    $detail["product_id"]
                );

            $original_quantity =
                intval(
                    $detail["quantity"]
                );


            $return_quantity =
                intval(
                    $return_quantities[$detail_id] ?? 0
                );


            if ($return_quantity < 0) {
                $return_quantity = 0;
            }


            if (
                $return_quantity >
                $original_quantity
            ) {

                throw new Exception(
                    "Return quantity cannot exceed sold quantity."
                );

            }


            if ($return_quantity === 0) {
                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | Restore Stock
            |--------------------------------------------------------------------------
            */

            $stockStmt->bind_param(
                "ii",
                $return_quantity,
                $product_id
            );

            $stockStmt->execute();


            $itemsReturned +=
                $return_quantity;


            /*
            |--------------------------------------------------------------------------
            | Remaining Quantity
            |--------------------------------------------------------------------------
            */

            $remaining_quantity =
                $original_quantity -
                $return_quantity;


            if ($remaining_quantity === 0) {

                $deleteDetailStmt->bind_param(
                    "i",
                    $detail_id
                );

                $deleteDetailStmt->execute();

            } else {


                /*
                | Calculate remaining subtotal
                */

                $price =
                    floatval(
                        $detail["selling_price"]
                    );


                $remaining_subtotal =
                    $price *
                    $remaining_quantity;


                $updateDetailStmt->bind_param(
                    "idi",
                    $remaining_quantity,
                    $remaining_subtotal,
                    $detail_id
                );

                $updateDetailStmt->execute();

            }

        }


        $detailStmt->close();

        $stockStmt->close();

        $deleteDetailStmt->close();

        $updateDetailStmt->close();


        if ($itemsReturned === 0) {

            throw new Exception(
                "Please select at least one quantity to return."
            );

        }


        /*
        |--------------------------------------------------------------------------
        | Check Remaining Sale
        |--------------------------------------------------------------------------
        */

        $remainingStmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM sale_details
            WHERE sale_id = ?
        ");

        $remainingStmt->bind_param(
            "i",
            $sale_id
        );

        $remainingStmt->execute();

        $remaining =
            $remainingStmt
            ->get_result()
            ->fetch_assoc();

        $remainingStmt->close();


        /*
        |--------------------------------------------------------------------------
        | If everything returned, delete sale
        |--------------------------------------------------------------------------
        */

        if (
            intval($remaining["total"]) === 0
        ) {

            $deleteSale =
                $conn->prepare("
                    DELETE FROM sales
                    WHERE sale_id = ?
                ");

            $deleteSale->bind_param(
                "i",
                $sale_id
            );

            $deleteSale->execute();

            $deleteSale->close();

        } else {


            /*
            |--------------------------------------------------------------------------
            | Recalculate Sale Total
            |--------------------------------------------------------------------------
            */

            $newSubtotalStmt =
                $conn->prepare("
                    SELECT
                        COALESCE(
                            SUM(subtotal),
                            0
                        ) AS subtotal
                    FROM sale_details
                    WHERE sale_id = ?
                ");

            $newSubtotalStmt->bind_param(
                "i",
                $sale_id
            );

            $newSubtotalStmt->execute();

            $newSubtotal =
                $newSubtotalStmt
                ->get_result()
                ->fetch_assoc();

            $newSubtotalStmt->close();


            $newSubtotal =
                floatval(
                    $newSubtotal["subtotal"]
                );


            $discount =
                floatval(
                    $saleData["discount"]
                );

            $vat =
                floatval(
                    $saleData["vat"]
                );


            $newGrandTotal =
                $newSubtotal -
                $discount +
                $vat;


            if ($newGrandTotal < 0) {
                $newGrandTotal = 0;
            }


            $updateSale =
                $conn->prepare("
                    UPDATE sales
                    SET grand_total = ?
                    WHERE sale_id = ?
                ");

            $updateSale->bind_param(
                "di",
                $newGrandTotal,
                $sale_id
            );

            $updateSale->execute();

            $updateSale->close();

        }


        /*
        |--------------------------------------------------------------------------
        | Commit
        |--------------------------------------------------------------------------
        */

        $conn->commit();


        header(
            "Location: sales_return.php?success=Sale return completed successfully"
        );

        exit();


    } catch (Exception $e) {

        $conn->rollback();

        header(
            "Location: sales_return.php?error=" .
            urlencode($e->getMessage())
        );

        exit();
    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        SmartIMS | Sales Return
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


        <div class="sales-create-header">

            <div>

                <h2 class="sales-title">

                    <i class="fa-solid fa-rotate-left"></i>

                    Sales Return

                </h2>

                <p class="sales-subtitle">

                    Search an invoice and return sold products.

                </p>

            </div>


            <a
                href="sales.php"
                class="back-sales-btn">

                <i class="fa-solid fa-arrow-left"></i>

                Back to Sales

            </a>

        </div>


        <?php if (isset($_GET["error"])): ?>

            <div class="alert alert-danger">

                <i class="fa-solid fa-circle-exclamation me-2"></i>

                <?php
                echo htmlspecialchars(
                    $_GET["error"]
                );
                ?>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET["success"])): ?>

            <div class="alert alert-success">

                <i class="fa-solid fa-circle-check me-2"></i>

                <?php
                echo htmlspecialchars(
                    $_GET["success"]
                );
                ?>

            </div>

        <?php endif; ?>


        <!-- SEARCH -->

        <div class="sales-create-card mb-4">


            <form
                method="GET"
                action="sales_return.php"
                class="row g-3 align-items-end">


                <div class="col-md-9">

                    <label class="form-label">

                        Invoice Number

                    </label>

                    <input
                        type="text"
                        name="invoice"
                        class="form-control"
                        placeholder="Enter invoice number e.g. INV-20260731-123456"
                        value="<?php echo htmlspecialchars($invoice_search); ?>"
                        required>

                </div>


                <div class="col-md-3">

                    <button
                        type="submit"
                        class="btn btn-primary w-100">

                        <i class="fa-solid fa-magnifying-glass"></i>

                        Find Sale

                    </button>

                </div>


            </form>

        </div>


        <?php if ($invoice_search !== "" && !$sale): ?>

            <div class="sales-create-card text-center">

                <i
                    class="fa-solid fa-file-circle-xmark"
                    style="font-size:40px;color:#94a3b8;">
                </i>

                <h5 class="mt-3">
                    Sale Not Found
                </h5>

                <p class="text-muted">

                    No sale exists with this invoice number.

                </p>

            </div>


        <?php endif; ?>


        <?php if ($sale): ?>


            <form
                method="POST"
                action="sales_return.php"
                onsubmit="return confirmReturn();">


                <input
                    type="hidden"
                    name="sale_id"
                    value="<?php echo $sale["sale_id"]; ?>">


                <div class="sales-create-card">


                    <div class="card-section-header">

                        <div>

                            <div class="card-section-title">

                                <i class="fa-solid fa-file-invoice"></i>

                                Invoice Details

                            </div>

                            <small class="text-muted">

                                <?php
                                echo htmlspecialchars(
                                    $sale["invoice_number"]
                                );
                                ?>

                            </small>

                        </div>


                        <span>

                            <?php
                            echo date(
                                "d M Y",
                                strtotime(
                                    $sale["sale_date"]
                                )
                            );
                            ?>

                        </span>

                    </div>


                    <div class="table-responsive">


                        <table class="table cart-table">


                            <thead>

                                <tr>

                                    <th>
                                        Product
                                    </th>

                                    <th>
                                        Sold Qty
                                    </th>

                                    <th>
                                        Price
                                    </th>

                                    <th>
                                        Subtotal
                                    </th>

                                    <th>
                                        Return Qty
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                            <?php foreach ($details as $detail): ?>


                                <tr>


                                    <td>

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $detail["product_name"]
                                            );
                                            ?>

                                        </strong>

                                        <?php if (!empty($detail["brand"])): ?>

                                            <small class="d-block text-muted">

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
                                        echo intval(
                                            $detail["quantity"]
                                        );
                                        ?>

                                        <?php
                                        echo htmlspecialchars(
                                            $detail["unit"]
                                        );
                                        ?>

                                    </td>


                                    <td>

                                        Rs.

                                        <?php
                                        echo number_format(
                                            $detail["selling_price"],
                                            2
                                        );
                                        ?>

                                    </td>


                                    <td>

                                        Rs.

                                        <?php
                                        echo number_format(
                                            $detail["subtotal"],
                                            2
                                        );
                                        ?>

                                    </td>


                                    <td>

                                        <input
                                            type="number"
                                            name="return_quantity[<?php echo $detail["sale_detail_id"]; ?>]"
                                            class="form-control"
                                            min="0"
                                            max="<?php echo $detail["quantity"]; ?>"
                                            value="0"
                                            style="max-width:110px;">

                                    </td>


                                </tr>


                            <?php endforeach; ?>


                            </tbody>

                        </table>

                    </div>


                    <div class="d-flex justify-content-end mt-3">

                        <button
                            type="submit"
                            class="btn btn-danger">

                            <i class="fa-solid fa-rotate-left"></i>

                            Process Return

                        </button>

                    </div>


                </div>


            </form>


        <?php endif; ?>


    </main>

</div>


<script>

function confirmReturn() {

    return confirm(
        "Are you sure you want to process this return? The returned quantity will be added back to inventory."
    );

}

</script>


</body>

</html>