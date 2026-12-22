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
| Get Sale
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT *
    FROM sales
    WHERE sale_id = ?
");

$stmt->bind_param("i", $sale_id);
$stmt->execute();

$saleResult = $stmt->get_result();

$sale = $saleResult->fetch_assoc();

$stmt->close();


if (!$sale) {
    header("Location: sales.php?error=Sale not found");
    exit();
}


/*
|--------------------------------------------------------------------------
| Update Sale
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $customer_name =
        trim($_POST["customer_name"] ?? "");

    $payment_method =
        $_POST["payment_method"] ?? "Cash";

    $discount =
        floatval($_POST["discount"] ?? 0);

    $vat =
        floatval($_POST["vat"] ?? 0);


    $allowedPayments = [
        "Cash",
        "Card",
        "eSewa",
        "Khalti",
        "Bank Transfer"
    ];


    if (!in_array($payment_method, $allowedPayments)) {
        $payment_method = "Cash";
    }


    if ($discount < 0) {
        $discount = 0;
    }

    if ($vat < 0) {
        $vat = 0;
    }


    /*
    |--------------------------------------------------------------------------
    | Calculate Existing Subtotal
    |--------------------------------------------------------------------------
    */

    $subtotalStmt = $conn->prepare("
        SELECT SUM(subtotal) AS subtotal
        FROM sale_details
        WHERE sale_id = ?
    ");

    $subtotalStmt->bind_param(
        "i",
        $sale_id
    );

    $subtotalStmt->execute();

    $subtotalData =
        $subtotalStmt
        ->get_result()
        ->fetch_assoc();

    $subtotalStmt->close();


    $subtotal =
        floatval(
            $subtotalData["subtotal"] ?? 0
        );


    $grand_total =
        $subtotal - $discount + $vat;


    if ($grand_total < 0) {
        $grand_total = 0;
    }


    /*
    |--------------------------------------------------------------------------
    | Update Sale
    |--------------------------------------------------------------------------
    */

    $updateStmt = $conn->prepare("
        UPDATE sales
        SET
            customer_name = ?,
            payment_method = ?,
            discount = ?,
            vat = ?,
            grand_total = ?
        WHERE sale_id = ?
    ");


    $updateStmt->bind_param(
        "ssdddi",
        $customer_name,
        $payment_method,
        $discount,
        $vat,
        $grand_total,
        $sale_id
    );


    if ($updateStmt->execute()) {

        $updateStmt->close();

        header(
            "Location: sale_view.php?id=" .
            $sale_id .
            "&success=Sale updated successfully"
        );

        exit();

    }


    $error =
        "Unable to update sale.";

    $updateStmt->close();
}


/*
|--------------------------------------------------------------------------
| Current subtotal
|--------------------------------------------------------------------------
*/

$subtotalStmt = $conn->prepare("
    SELECT SUM(subtotal) AS subtotal
    FROM sale_details
    WHERE sale_id = ?
");

$subtotalStmt->bind_param(
    "i",
    $sale_id
);

$subtotalStmt->execute();

$subtotalData =
    $subtotalStmt
    ->get_result()
    ->fetch_assoc();

$subtotalStmt->close();

$subtotal =
    floatval(
        $subtotalData["subtotal"] ?? 0
    );

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        SmartIMS | Edit Sale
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

                <a
                    href="sale_view.php?id=<?php echo $sale_id; ?>"
                    class="back-sales-btn">

                    <i class="fa-solid fa-arrow-left"></i>

                    Back to Invoice

                </a>


                <h2 class="sales-title mt-3">

                    <i class="fa-solid fa-pen-to-square"></i>

                    Edit Sale

                </h2>


                <p class="sales-subtitle">

                    Update customer and payment information.

                </p>

            </div>


            <div class="invoice-preview">

                <span>
                    Invoice
                </span>

                <strong>

                    <?php
                    echo htmlspecialchars(
                        $sale["invoice_number"]
                    );
                    ?>

                </strong>

            </div>

        </div>


        <?php if (isset($error)): ?>

            <div class="alert alert-danger">

                <?php echo htmlspecialchars($error); ?>

            </div>

        <?php endif; ?>


        <div class="row justify-content-center">

            <div class="col-xl-8">


                <div class="sales-create-card">


                    <form
                        method="POST"
                        action="">


                        <!-- Customer -->

                        <div class="mb-4">

                            <label class="form-label">

                                Customer Name

                            </label>

                            <input
                                type="text"
                                name="customer_name"
                                class="form-control"
                                value="<?php echo htmlspecialchars($sale["customer_name"] ?? ""); ?>"
                                placeholder="Walk-in Customer">

                        </div>


                        <!-- Payment -->

                        <div class="mb-4">

                            <label class="form-label">

                                Payment Method

                            </label>

                            <select
                                name="payment_method"
                                class="form-select">


                                <?php

                                $payments = [
                                    "Cash",
                                    "Card",
                                    "eSewa",
                                    "Khalti",
                                    "Bank Transfer"
                                ];

                                foreach ($payments as $payment):

                                ?>

                                    <option
                                        value="<?php echo $payment; ?>"
                                        <?php
                                        echo
                                        ($sale["payment_method"] === $payment)
                                            ? "selected"
                                            : "";
                                        ?>>

                                        <?php echo $payment; ?>

                                    </option>

                                <?php endforeach; ?>


                            </select>

                        </div>


                        <!-- Subtotal -->

                        <div class="alert alert-light">

                            <strong>
                                Current Subtotal:
                            </strong>

                            Rs.

                            <?php
                            echo number_format(
                                $subtotal,
                                2
                            );
                            ?>

                        </div>


                        <!-- Discount -->

                        <div class="mb-4">

                            <label class="form-label">

                                Discount

                            </label>

                            <input
                                type="number"
                                name="discount"
                                class="form-control"
                                min="0"
                                step="0.01"
                                value="<?php echo htmlspecialchars($sale["discount"] ?? 0); ?>">

                        </div>


                        <!-- VAT -->

                        <div class="mb-4">

                            <label class="form-label">

                                VAT

                            </label>

                            <input
                                type="number"
                                name="vat"
                                class="form-control"
                                min="0"
                                step="0.01"
                                value="<?php echo htmlspecialchars($sale["vat"] ?? 0); ?>">

                        </div>


                        <!-- Buttons -->

                        <div class="d-flex gap-2">


                            <button
                                type="submit"
                                class="btn btn-primary">

                                <i class="fa-solid fa-save"></i>

                                Save Changes

                            </button>


                            <a
                                href="sale_view.php?id=<?php echo $sale_id; ?>"
                                class="btn btn-light">

                                Cancel

                            </a>


                        </div>


                    </form>


                </div>


            </div>

        </div>


    </main>

</div>


</body>

</html>