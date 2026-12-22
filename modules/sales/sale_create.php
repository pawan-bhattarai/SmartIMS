<?php

session_start();

require_once "../../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../auth/login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// ----------------------------------------------------
// Generate invoice number
// ----------------------------------------------------

$invoice_number = "INV-" . date("Ymd-His");

// ----------------------------------------------------
// Get active products with available stock
// ----------------------------------------------------

$productQuery = "
    SELECT
        product_id,
        product_name,
        brand,
        sku,
        barcode,
        selling_price,
        stock_quantity,
        unit
    FROM products
    WHERE status = 'Active'
    AND stock_quantity > 0
    ORDER BY product_name ASC
";

$productResult = $conn->query($productQuery);


// ----------------------------------------------------
// Process sale
// ----------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $customer_name = trim($_POST["customer_name"] ?? "");
    $payment_method = $_POST["payment_method"] ?? "Cash";

    $discount = floatval($_POST["discount"] ?? 0);
    $vat = floatval($_POST["vat"] ?? 0);

    $cart = json_decode($_POST["cart_data"] ?? "[]", true);


    // ------------------------------------------------
    // Basic validation
    // ------------------------------------------------

    if (empty($cart) || !is_array($cart)) {

        header("Location: sale_create.php?error=Please add at least one product.");
        exit();

    }


    if ($discount < 0) {
        $discount = 0;
    }

    if ($vat < 0) {
        $vat = 0;
    }


    // ------------------------------------------------
    // Validate payment method
    // ------------------------------------------------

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


    // ------------------------------------------------
    // Start database transaction
    // ------------------------------------------------

    $conn->begin_transaction();

    try {

        $subtotal = 0;

        $validatedProducts = [];


        // --------------------------------------------
        // Validate each cart item
        // --------------------------------------------

        foreach ($cart as $item) {

            $product_id = intval($item["product_id"] ?? 0);
            $quantity = intval($item["quantity"] ?? 0);


            if ($product_id <= 0 || $quantity <= 0) {
                throw new Exception("Invalid product or quantity.");
            }


            // Lock product row while processing sale
            $stmt = $conn->prepare("
                SELECT
                    product_id,
                    product_name,
                    selling_price,
                    stock_quantity
                FROM products
                WHERE product_id = ?
                AND status = 'Active'
                FOR UPDATE
            ");

            $stmt->bind_param("i", $product_id);

            $stmt->execute();

            $result = $stmt->get_result();

            $product = $result->fetch_assoc();

            $stmt->close();


            if (!$product) {
                throw new Exception("Product not found.");
            }


            // ----------------------------------------
            // Stock validation
            // ----------------------------------------

            if ($quantity > $product["stock_quantity"]) {

                throw new Exception(
                    "Insufficient stock for " .
                    $product["product_name"] .
                    ". Available stock: " .
                    $product["stock_quantity"]
                );

            }


            $price = floatval($product["selling_price"]);

            $itemSubtotal = $price * $quantity;

            $subtotal += $itemSubtotal;


            $validatedProducts[] = [
                "product_id" => $product_id,
                "quantity" => $quantity,
                "selling_price" => $price,
                "subtotal" => $itemSubtotal
            ];
        }


        // ------------------------------------------------
        // Calculate total
        // ------------------------------------------------

        $grand_total = $subtotal - $discount + $vat;


        if ($grand_total < 0) {
            $grand_total = 0;
        }


        // ------------------------------------------------
        // Insert sale
        // ------------------------------------------------

        $saleStmt = $conn->prepare("
            INSERT INTO sales
            (
                invoice_number,
                customer_name,
                sale_date,
                payment_method,
                discount,
                vat,
                grand_total,
                created_by
            )
            VALUES (?, ?, CURDATE(), ?, ?, ?, ?, ?)
        ");

        $saleStmt->bind_param(
            "sssdddi",
            $invoice_number,
            $customer_name,
            $payment_method,
            $discount,
            $vat,
            $grand_total,
            $user_id
        );

        $saleStmt->execute();

        $sale_id = $conn->insert_id;

        $saleStmt->close();


        // ------------------------------------------------
        // Insert sale details
        // ------------------------------------------------

        $detailStmt = $conn->prepare("
            INSERT INTO sale_details
            (
                sale_id,
                product_id,
                quantity,
                selling_price,
                subtotal
            )
            VALUES (?, ?, ?, ?, ?)
        ");


        // Stock update statement
        $stockStmt = $conn->prepare("
            UPDATE products
            SET stock_quantity = stock_quantity - ?
            WHERE product_id = ?
        ");


        foreach ($validatedProducts as $item) {

            $detailStmt->bind_param(
                "iiidd",
                $sale_id,
                $item["product_id"],
                $item["quantity"],
                $item["selling_price"],
                $item["subtotal"]
            );

            $detailStmt->execute();


            // --------------------------------------------
            // Decrease stock
            // --------------------------------------------

            $stockStmt->bind_param(
                "ii",
                $item["quantity"],
                $item["product_id"]
            );

            $stockStmt->execute();
        }


        $detailStmt->close();
        $stockStmt->close();


        // ------------------------------------------------
        // Commit transaction
        // ------------------------------------------------

        $conn->commit();


        // ------------------------------------------------
        // Redirect to invoice
        // ------------------------------------------------

        header(
            "Location: sale_view.php?id=" .
            $sale_id .
            "&success=Sale completed successfully"
        );

        exit();


    } catch (Exception $e) {

        // ----------------------------------------------
        // Rollback if anything fails
        // ----------------------------------------------

        $conn->rollback();

        header(
            "Location: sale_create.php?error=" .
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

    <title>SmartIMS | New Sale</title>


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


    <!-- =========================================
         MAIN CONTENT
    ========================================== -->

    <main class="main-content">


        <!-- PAGE HEADER -->

        <div class="sales-create-header">

            <div>

                <a
                    href="sales.php"
                    class="back-sales-btn">

                    <i class="fa-solid fa-arrow-left"></i>

                    Back to Sales

                </a>


                <h2 class="sales-title mt-3">

                    <i class="fa-solid fa-cart-plus"></i>

                    Create New Sale

                </h2>

                <p class="sales-subtitle">

                    Create a new customer sale and update inventory automatically.

                </p>

            </div>


            <div class="invoice-preview">

                <span>Invoice</span>

                <strong>
                    <?php echo htmlspecialchars($invoice_number); ?>
                </strong>

            </div>

        </div>


        <!-- ERROR MESSAGE -->

        <?php if (isset($_GET["error"])): ?>

            <div class="alert alert-danger">

                <i class="fa-solid fa-circle-exclamation me-2"></i>

                <?php echo htmlspecialchars($_GET["error"]); ?>

            </div>

        <?php endif; ?>


        <!-- =========================================
             SALE FORM
        ========================================== -->

        <form
            method="POST"
            action="sale_create.php"
            id="saleForm">


            <div class="row g-4">


                <!-- =====================================
                     LEFT SIDE
                ====================================== -->

                <div class="col-xl-8">


                    <!-- CUSTOMER CARD -->

                    <div class="sales-create-card mb-4">

                        <div class="card-section-title">

                            <i class="fa-solid fa-user"></i>

                            Customer Information

                        </div>


                        <div class="mb-0">

                            <label class="form-label">

                                Customer Name

                            </label>


                            <input
                                type="text"
                                name="customer_name"
                                class="form-control"
                                placeholder="Enter customer name or leave blank for Walk-in Customer">

                        </div>

                    </div>


                    <!-- PRODUCT CARD -->

                    <div class="sales-create-card">


                        <div class="card-section-header">

                            <div>

                                <div class="card-section-title">

                                    <i class="fa-solid fa-box"></i>

                                    Add Products

                                </div>

                                <small class="text-muted">

                                    Search by product name, brand, SKU or barcode.

                                </small>

                            </div>


                            <span class="product-count">

                                <?php echo $productResult->num_rows; ?>

                                Products Available

                            </span>

                        </div>


                        <!-- PRODUCT SEARCH -->

                        <div class="product-search-box mb-3">

                            <i class="fa-solid fa-magnifying-glass"></i>

                            <input
                                type="text"
                                id="productSearch"
                                placeholder="Search product, SKU or barcode...">

                        </div>


                        <!-- PRODUCT LIST -->

                        <div
                            class="available-products"
                            id="availableProducts">


                            <?php if ($productResult->num_rows > 0): ?>


                                <?php while ($product = $productResult->fetch_assoc()): ?>


                                    <div
                                        class="available-product"
                                        data-name="<?php echo strtolower(htmlspecialchars($product["product_name"])); ?>"
                                        data-brand="<?php echo strtolower(htmlspecialchars($product["brand"] ?? "")); ?>"
                                        data-sku="<?php echo strtolower(htmlspecialchars($product["sku"] ?? "")); ?>"
                                        data-barcode="<?php echo strtolower(htmlspecialchars($product["barcode"] ?? "")); ?>">


                                        <div class="product-info">

                                            <div class="product-icon">

                                                <i class="fa-solid fa-box"></i>

                                            </div>


                                            <div>

                                                <h6>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $product["product_name"]
                                                    );
                                                    ?>

                                                </h6>


                                                <small>

                                                    <?php

                                                    echo htmlspecialchars(
                                                        $product["brand"]
                                                        ?: "No brand"
                                                    );

                                                    ?>

                                                    <?php if (!empty($product["sku"])): ?>

                                                        • SKU:
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $product["sku"]
                                                        );
                                                        ?>

                                                    <?php endif; ?>

                                                </small>

                                            </div>

                                        </div>


                                        <div class="product-stock">

                                            <span>

                                                Stock:

                                                <strong>

                                                    <?php
                                                    echo $product["stock_quantity"];
                                                    ?>

                                                </strong>

                                                <?php
                                                echo htmlspecialchars(
                                                    $product["unit"]
                                                );
                                                ?>

                                            </span>


                                            <strong class="product-price">

                                                Rs.

                                                <?php
                                                echo number_format(
                                                    $product["selling_price"],
                                                    2
                                                );
                                                ?>

                                            </strong>


                                            <button
                                                type="button"
                                                class="add-product-btn"
                                                onclick="addToCart(
                                                    <?php echo $product['product_id']; ?>,
                                                    '<?php echo htmlspecialchars(addslashes($product['product_name'])); ?>',
                                                    <?php echo $product['selling_price']; ?>,
                                                    <?php echo $product['stock_quantity']; ?>,
                                                    '<?php echo htmlspecialchars($product['unit']); ?>'
                                                )">

                                                <i class="fa-solid fa-plus"></i>

                                            </button>

                                        </div>

                                    </div>


                                <?php endwhile; ?>


                            <?php else: ?>


                                <div class="empty-products">

                                    <i class="fa-solid fa-box-open"></i>

                                    <h5>
                                        No Products Available
                                    </h5>

                                    <p>
                                        Add products with available stock before creating a sale.
                                    </p>

                                </div>


                            <?php endif; ?>


                        </div>

                    </div>


                    <!-- =====================================
                         CART
                    ====================================== -->

                    <div
                        class="sales-create-card mt-4"
                        id="cartCard">


                        <div class="card-section-header">

                            <div>

                                <div class="card-section-title">

                                    <i class="fa-solid fa-cart-shopping"></i>

                                    Shopping Cart

                                </div>

                                <small class="text-muted">

                                    Products added to this sale.

                                </small>

                            </div>


                            <span
                                class="cart-items-count"
                                id="cartItemsCount">

                                0 Items

                            </span>

                        </div>


                        <div
                            class="cart-container"
                            id="cartContainer">


                            <div
                                class="empty-cart"
                                id="emptyCart">

                                <i class="fa-solid fa-cart-shopping"></i>

                                <h5>
                                    Your cart is empty
                                </h5>

                                <p>
                                    Add products from the list above.
                                </p>

                            </div>


                            <div
                                class="cart-table-wrapper"
                                id="cartTableWrapper"
                                style="display:none;">

                                <div class="table-responsive">

                                    <table class="table cart-table">

                                        <thead>

                                            <tr>

                                                <th>Product</th>

                                                <th>Price</th>

                                                <th>Quantity</th>

                                                <th>Subtotal</th>

                                                <th></th>

                                            </tr>

                                        </thead>


                                        <tbody id="cartBody">

                                        </tbody>

                                    </table>

                                </div>

                            </div>

                        </div>

                    </div>


                </div>


                <!-- =====================================
                     RIGHT SIDE
                ====================================== -->

                <div class="col-xl-4">


                    <div class="sale-summary-card">


                        <div class="summary-header">

                            <div>

                                <h5>

                                    <i class="fa-solid fa-file-invoice-dollar"></i>

                                    Order Summary

                                </h5>

                                <small>

                                    Review sale before completing.

                                </small>

                            </div>

                        </div>


                        <!-- SUBTOTAL -->

                        <div class="summary-row">

                            <span>
                                Subtotal
                            </span>

                            <strong id="subtotalDisplay">
                                Rs. 0.00
                            </strong>

                        </div>


                        <!-- DISCOUNT -->

                        <div class="summary-input-row">

                            <label>
                                Discount
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    Rs.
                                </span>

                                <input
                                    type="number"
                                    name="discount"
                                    id="discount"
                                    class="form-control"
                                    value="0"
                                    min="0"
                                    step="0.01">

                            </div>

                        </div>


                        <!-- VAT -->

                        <div class="summary-input-row">

                            <label>
                                VAT Amount
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    Rs.
                                </span>

                                <input
                                    type="number"
                                    name="vat"
                                    id="vat"
                                    class="form-control"
                                    value="0"
                                    min="0"
                                    step="0.01">

                            </div>

                        </div>


                        <div class="summary-divider"></div>


                        <!-- GRAND TOTAL -->

                        <div class="grand-total-row">

                            <span>
                                Grand Total
                            </span>

                            <strong id="grandTotalDisplay">
                                Rs. 0.00
                            </strong>

                        </div>


                        <!-- PAYMENT -->

                        <div class="payment-section">

                            <label class="form-label">

                                Payment Method

                            </label>


                            <select
                                name="payment_method"
                                class="form-select">

                                <option value="Cash">
                                    Cash
                                </option>

                                <option value="Card">
                                    Card
                                </option>

                                <option value="eSewa">
                                    eSewa
                                </option>

                                <option value="Khalti">
                                    Khalti
                                </option>

                                <option value="Bank Transfer">
                                    Bank Transfer
                                </option>

                            </select>

                        </div>


                        <!-- HIDDEN CART -->

                        <input
                            type="hidden"
                            name="cart_data"
                            id="cartData">


                        <!-- COMPLETE SALE -->

                        <button
                            type="submit"
                            class="btn btn-primary complete-sale-btn"
                            id="completeSaleBtn"
                            disabled>

                            <i class="fa-solid fa-check"></i>

                            Complete Sale

                        </button>


                        <a
                            href="sales.php"
                            class="cancel-sale-btn">

                            Cancel

                        </a>


                    </div>


                </div>


            </div>


        </form>


    </main>

</div>


<script>

/* =====================================================
   CART
===================================================== */

let cart = [];


/* =====================================================
   ADD PRODUCT
===================================================== */

function addToCart(
    productId,
    productName,
    price,
    stock,
    unit
) {

    let existingProduct = cart.find(
        item => item.product_id === productId
    );


    if (existingProduct) {

        if (existingProduct.quantity >= stock) {

            alert(
                "You cannot add more than the available stock."
            );

            return;
        }

        existingProduct.quantity++;

    } else {

        cart.push({

            product_id: productId,

            product_name: productName,

            price: parseFloat(price),

            stock: parseInt(stock),

            unit: unit,

            quantity: 1

        });

    }


    renderCart();

}


/* =====================================================
   CHANGE QUANTITY
===================================================== */

function changeQuantity(
    productId,
    change
) {

    let product = cart.find(
        item => item.product_id === productId
    );


    if (!product) {
        return;
    }


    let newQuantity =
        product.quantity + change;


    if (newQuantity <= 0) {

        removeFromCart(productId);

        return;

    }


    if (newQuantity > product.stock) {

        alert(
            "Only " +
            product.stock +
            " " +
            product.unit +
            " available."
        );

        return;

    }


    product.quantity = newQuantity;

    renderCart();

}


/* =====================================================
   REMOVE PRODUCT
===================================================== */

function removeFromCart(productId) {

    cart = cart.filter(
        item => item.product_id !== productId
    );

    renderCart();

}


/* =====================================================
   RENDER CART
===================================================== */

function renderCart() {

    const cartBody =
        document.getElementById("cartBody");

    const emptyCart =
        document.getElementById("emptyCart");

    const cartTableWrapper =
        document.getElementById("cartTableWrapper");

    const completeSaleBtn =
        document.getElementById("completeSaleBtn");


    cartBody.innerHTML = "";


    if (cart.length === 0) {

        emptyCart.style.display = "block";

        cartTableWrapper.style.display = "none";

        completeSaleBtn.disabled = true;

    } else {

        emptyCart.style.display = "none";

        cartTableWrapper.style.display = "block";

        completeSaleBtn.disabled = false;


        cart.forEach(function (item) {

            let subtotal =
                item.price * item.quantity;


            let row =
                document.createElement("tr");


            row.innerHTML = `

                <td>

                    <div class="cart-product-name">

                        <div class="cart-product-icon">

                            <i class="fa-solid fa-box"></i>

                        </div>

                        <div>

                            <strong>
                                ${escapeHtml(item.product_name)}
                            </strong>

                        </div>

                    </div>

                </td>


                <td>

                    Rs. ${item.price.toFixed(2)}

                </td>


                <td>

                    <div class="quantity-control">

                        <button
                            type="button"
                            onclick="changeQuantity(
                                ${item.product_id},
                                -1
                            )">

                            <i class="fa-solid fa-minus"></i>

                        </button>


                        <span>
                            ${item.quantity}
                        </span>


                        <button
                            type="button"
                            onclick="changeQuantity(
                                ${item.product_id},
                                1
                            )">

                            <i class="fa-solid fa-plus"></i>

                        </button>

                    </div>

                </td>


                <td>

                    <strong>

                        Rs. ${subtotal.toFixed(2)}

                    </strong>

                </td>


                <td>

                    <button
                        type="button"
                        class="remove-cart-btn"
                        onclick="removeFromCart(
                            ${item.product_id}
                        )">

                        <i class="fa-solid fa-trash"></i>

                    </button>

                </td>

            `;


            cartBody.appendChild(row);

        });

    }


    updateSummary();

    updateCartData();

}


/* =====================================================
   UPDATE SUMMARY
===================================================== */

function updateSummary() {

    let subtotal = 0;


    cart.forEach(function (item) {

        subtotal +=
            item.price * item.quantity;

    });


    let discount =
        parseFloat(
            document.getElementById("discount").value
        ) || 0;


    let vat =
        parseFloat(
            document.getElementById("vat").value
        ) || 0;


    let grandTotal =
        subtotal - discount + vat;


    if (grandTotal < 0) {
        grandTotal = 0;
    }


    document.getElementById(
        "subtotalDisplay"
    ).textContent =
        "Rs. " + subtotal.toFixed(2);


    document.getElementById(
        "grandTotalDisplay"
    ).textContent =
        "Rs. " + grandTotal.toFixed(2);

}


/* =====================================================
   UPDATE HIDDEN CART DATA
===================================================== */

function updateCartData() {

    document.getElementById(
        "cartData"
    ).value = JSON.stringify(

        cart.map(function (item) {

            return {

                product_id:
                    item.product_id,

                quantity:
                    item.quantity

            };

        })

    );

}


/* =====================================================
   SEARCH PRODUCTS
===================================================== */

document
    .getElementById("productSearch")
    .addEventListener(
        "keyup",
        function () {

            let search =
                this.value.toLowerCase().trim();


            let products =
                document.querySelectorAll(
                    ".available-product"
                );


            products.forEach(function (product) {

                let name =
                    product.dataset.name;

                let brand =
                    product.dataset.brand;

                let sku =
                    product.dataset.sku;

                let barcode =
                    product.dataset.barcode;


                let match =
                    name.includes(search) ||
                    brand.includes(search) ||
                    sku.includes(search) ||
                    barcode.includes(search);


                product.style.display =
                    match ? "flex" : "none";

            });

        }
    );


/* =====================================================
   DISCOUNT / VAT EVENTS
===================================================== */

document
    .getElementById("discount")
    .addEventListener(
        "input",
        updateSummary
    );


document
    .getElementById("vat")
    .addEventListener(
        "input",
        updateSummary
    );


/* =====================================================
   FORM SUBMISSION
===================================================== */

document
    .getElementById("saleForm")
    .addEventListener(
        "submit",
        function (event) {

            if (cart.length === 0) {

                event.preventDefault();

                alert(
                    "Please add at least one product."
                );

                return;

            }


            updateCartData();

        }
    );


/* =====================================================
   HTML ESCAPE
===================================================== */

function escapeHtml(text) {

    let div =
        document.createElement("div");

    div.textContent = text;

    return div.innerHTML;

}


/* Initial render */

renderCart();

</script>


</body>

</html>