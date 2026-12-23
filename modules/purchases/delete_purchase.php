
<?php

session_start();


// Check user login

if (!isset($_SESSION["user_id"])) {

    header("Location: ../../auth/login.php");

    exit();
}


require_once "../../config/database.php";


// Get purchase ID

$purchase_id =
    (int)($_GET["id"] ?? 0);


if ($purchase_id <= 0) {

    header(
        "Location: purchases.php?error=Invalid purchase ID"
    );

    exit();
}


// Start transaction

$conn->begin_transaction();


try {


    // Get purchase details

    $detail_stmt = $conn->prepare("
        SELECT
            product_id,
            quantity
        FROM purchase_details
        WHERE purchase_id = ?
    ");


    $detail_stmt->bind_param(
        "i",
        $purchase_id
    );


    $detail_stmt->execute();


    $details =
        $detail_stmt->get_result();


    $items = [];


    while (
        $item = $details->fetch_assoc()
    ) {

        $items[] = $item;

    }


    $detail_stmt->close();


    // Check if purchase exists

    if (empty($items)) {

        // Check parent purchase record

        $check_stmt = $conn->prepare("
            SELECT purchase_id
            FROM purchases
            WHERE purchase_id = ?
        ");


        $check_stmt->bind_param(
            "i",
            $purchase_id
        );


        $check_stmt->execute();


        $check_result =
            $check_stmt->get_result();


        if (
            $check_result->num_rows === 0
        ) {

            throw new Exception(
                "Purchase not found."
            );

        }


        $check_stmt->close();

    }


    // Decrease product stock

    $stock_stmt = $conn->prepare("
        UPDATE products
        SET stock_quantity =
            stock_quantity - ?
        WHERE product_id = ?
        AND stock_quantity >= ?
    ");


    foreach ($items as $item) {

        $quantity =
            (int)$item["quantity"];

        $product_id =
            (int)$item["product_id"];


        $stock_stmt->bind_param(
            "iii",
            $quantity,
            $product_id,
            $quantity
        );


        if (!$stock_stmt->execute()) {

            throw new Exception(
                "Failed to update product stock."
            );

        }


        if (
            $stock_stmt->affected_rows === 0
        ) {

            throw new Exception(
                "Purchase cannot be deleted because the current stock is lower than the purchased quantity."
            );

        }

    }


    $stock_stmt->close();


    // Delete purchase and its details
    // Purchase details are deleted automatically
    // because of ON DELETE CASCADE

    $delete_stmt = $conn->prepare("
        DELETE FROM purchases
        WHERE purchase_id = ?
    ");


    $delete_stmt->bind_param(
        "i",
        $purchase_id
    );


    if (!$delete_stmt->execute()) {

        throw new Exception(
            "Failed to delete purchase."
        );

    }


    if (
        $delete_stmt->affected_rows === 0
    ) {

        throw new Exception(
            "Purchase not found."
        );

    }


    $delete_stmt->close();


    // Commit transaction

    $conn->commit();


    header(
        "Location: purchases.php?success=Purchase deleted successfully and stock adjusted"
    );

    exit();


} catch (Exception $e) {


    // Rollback transaction

    $conn->rollback();


    header(
        "Location: purchases.php?error="
        . urlencode($e->getMessage())
    );

    exit();

}

?>
