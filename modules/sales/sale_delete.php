<?php

session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../auth/login.php");
    exit();
}

$sale_id = intval($_GET["id"] ?? 0);

if ($sale_id <= 0) {
    header("Location: sales.php?error=Invalid sale");
    exit();
}


$conn->begin_transaction();

try {

    /*
    |--------------------------------------------------------------------------
    | Check Sale
    |--------------------------------------------------------------------------
    */

    $saleStmt = $conn->prepare("
        SELECT sale_id
        FROM sales
        WHERE sale_id = ?
        FOR UPDATE
    ");

    $saleStmt->bind_param("i", $sale_id);
    $saleStmt->execute();

    $saleResult = $saleStmt->get_result();

    if ($saleResult->num_rows === 0) {
        throw new Exception("Sale not found.");
    }

    $saleStmt->close();


    /*
    |--------------------------------------------------------------------------
    | Get Sold Products
    |--------------------------------------------------------------------------
    */

    $detailStmt = $conn->prepare("
        SELECT
            product_id,
            quantity
        FROM sale_details
        WHERE sale_id = ?
    ");

    $detailStmt->bind_param("i", $sale_id);
    $detailStmt->execute();

    $details = $detailStmt->get_result();


    /*
    |--------------------------------------------------------------------------
    | Restore Stock
    |--------------------------------------------------------------------------
    */

    $stockStmt = $conn->prepare("
        UPDATE products
        SET stock_quantity = stock_quantity + ?
        WHERE product_id = ?
    ");


    while ($detail = $details->fetch_assoc()) {

        $quantity = intval($detail["quantity"]);
        $product_id = intval($detail["product_id"]);

        $stockStmt->bind_param(
            "ii",
            $quantity,
            $product_id
        );

        $stockStmt->execute();
    }


    $detailStmt->close();
    $stockStmt->close();


    /*
    |--------------------------------------------------------------------------
    | Delete Sale Details
    |--------------------------------------------------------------------------
    */

    $deleteDetails = $conn->prepare("
        DELETE FROM sale_details
        WHERE sale_id = ?
    ");

    $deleteDetails->bind_param(
        "i",
        $sale_id
    );

    $deleteDetails->execute();

    $deleteDetails->close();


    /*
    |--------------------------------------------------------------------------
    | Delete Sale
    |--------------------------------------------------------------------------
    */

    $deleteSale = $conn->prepare("
        DELETE FROM sales
        WHERE sale_id = ?
    ");

    $deleteSale->bind_param(
        "i",
        $sale_id
    );

    $deleteSale->execute();

    $deleteSale->close();


    /*
    |--------------------------------------------------------------------------
    | Commit
    |--------------------------------------------------------------------------
    */

    $conn->commit();


    header(
        "Location: sales.php?success=Sale deleted and stock restored successfully"
    );

    exit();


} catch (Exception $e) {

    $conn->rollback();

    header(
        "Location: sales.php?error=" .
        urlencode($e->getMessage())
    );

    exit();
}