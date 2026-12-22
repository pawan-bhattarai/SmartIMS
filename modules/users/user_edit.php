<?php
session_start();

if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: ../../auth/login.php");
    exit();
}

require_once __DIR__ . '/../../config/database.php';

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: users.php");
    exit();
}

$id = (int) $_GET['id'];
$error = "";

function escapeEdit($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$stmt = $conn->prepare(
    "SELECT user_id, full_name, username, email, role
     FROM users WHERE user_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: users.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';

    // Prevent changing your own role
    if ($id == $_SESSION['user_id']) {
        $role = $user['role'];
    }

    if ($full_name === '' || $username === '') {
        $error = "Name and username are required.";
    } elseif (!in_array($role, ['Admin', 'Staff'], true)) {
        $error = "Invalid role.";
    } elseif ($email !== '' &&
              !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } else {

        $email = $email === '' ? null : $email;

        try {
            $stmt = $conn->prepare(
                "UPDATE users
                 SET full_name = ?, username = ?,
                     email = ?, role = ?
                 WHERE user_id = ?"
            );

            $stmt->bind_param(
                "ssssi",
                $full_name,
                $username,
                $email,
                $role,
                $id
            );

            $stmt->execute();

            header("Location: users.php?updated=1");
            exit();

        } catch (mysqli_sql_exception $e) {
            $error = $e->getCode() == 1062
                ? "Username or email already exists."
                : "Unable to update user.";
        }
    }

    $user['full_name'] = $full_name;
    $user['username'] = $username;
    $user['email'] = $email;
    $user['role'] = $role;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit User | SmartIMS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .edit-card {
            max-width: 550px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
        }

        h2 {
            color: #172b4d;
            margin-top: 0;
        }

        label {
            display: block;
            margin: 15px 0 8px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
        }

        button, .back-btn {
            display: inline-block;
            padding: 11px 18px;
            margin-top: 20px;
            border: none;
            border-radius: 6px;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
        }

        button {
            background: #2563eb;
        }

        .back-btn {
            background: #64748b;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
        }

        @media (max-width: 600px) {
            .edit-card {
                margin: 15px;
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="edit-card">

    <h2>Edit User</h2>

    <?php if ($error !== ''): ?>
        <p class="error"><?= escapeEdit($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Full Name</label>
        <input type="text" name="full_name"
               value="<?= escapeEdit($user['full_name']) ?>"
               required>

        <label>Username</label>
        <input type="text" name="username"
               value="<?= escapeEdit($user['username']) ?>"
               required>

        <label>Email</label>
        <input type="email" name="email"
               value="<?= escapeEdit($user['email'] ?? '') ?>">

        <label>Role</label>
        <select name="role" required>

            <option value="Admin"
                <?= $user['role'] === 'Admin' ? 'selected' : '' ?>>
                Admin
            </option>

            <option value="Staff"
                <?= $user['role'] === 'Staff' ? 'selected' : '' ?>>
                Staff
            </option>

        </select>

        <button type="submit">Update User</button>

        <a href="users.php" class="back-btn">Back</a>

    </form>

</div>

</body>
</html>