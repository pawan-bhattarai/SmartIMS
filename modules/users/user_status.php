<?php
session_start();
include("../../config/database.php");

// Check admin login
if (!isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'Admin') {
    header("Location: ../../auth/login.php");
    exit();
}

// Accept status changes through POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: users.php");
    exit();
}

// Check user ID
if (!isset($_POST['id']) ||
    !ctype_digit($_POST['id'])) {
    header("Location: users.php");
    exit();
}

$id = (int) $_POST['id'];

// Prevent admin from deactivating themselves
if ($id == $_SESSION['user_id']) {
    header("Location: users.php?msg=self");
    exit();
}

// Change user status
$stmt = $conn->prepare(
    "UPDATE users SET status =
    CASE
        WHEN status = 'Active' THEN 'Inactive'
        ELSE 'Active'
    END
    WHERE user_id = ?"
);

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: users.php?msg=status");
} else {
    header("Location: users.php?msg=error");
}

exit();
?>