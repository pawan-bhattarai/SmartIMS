
<?php

// SmartIMS Login Authentication

// Start session
session_start();

// Connect to database
include("../config/database.php");

// Check form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get login details
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    // Find active user
    $sql = "SELECT * FROM users
            WHERE username = ?
            AND status = 'Active'";

    // Prepare SQL query
    $stmt = $conn->prepare($sql);

    // Bind username
    $stmt->bind_param("s", $username);

    // Execute query
    $stmt->execute();

    // Get query result
    $result = $stmt->get_result();

    // Check if user exists
    if ($result->num_rows == 1) {

        // Get user information
        $user = $result->fetch_assoc();

        // Check password
       $storedPassword = $user["password"];
$isHashed = password_get_info($storedPassword)["algo"] !== null;

$passwordMatches = $isHashed
    ? password_verify($password, $storedPassword)
    : hash_equals($storedPassword, $password);

if ($passwordMatches) {

            // Store user details in session
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            // Go to dashboard
           header("Location: ../modules/dashboard/dashboard.php");
            exit();

        } else {

            // Invalid password
            header("Location: login.php?error=Invalid Password");
            exit();

        }

    } else {

        // User not found
        header("Location: login.php?error=User Not Found");
        exit();

    }

} else {

    // Prevent direct access
    header("Location: login.php");
    exit();

}

?>
