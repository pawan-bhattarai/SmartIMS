<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}

if (($_SESSION['role'] ?? '') !== 'Admin') {
    http_response_code(403);
    exit("Access denied. Admin only.");
}

require_once __DIR__ . '/../../config/database.php';

function escapeForm($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$name = '';
$username = '';
$email = '';
$role = 'Staff';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Staff';

    if ($name === '' || $username === '' || $password === '') {
        $error = 'Full name, username and password are required.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!in_array($role, ['Admin', 'Staff'], true)) {
        $error = 'Select a valid role.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } else {
        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE username = ? OR email = ?"
        );

        $email = $email === '' ? null : $email;
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($exists) {
            $error = 'That username or email is already in use.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $status = 'Active';

            $stmt = $conn->prepare(
                "INSERT INTO users
                 (full_name, username, email, password, role, status)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssss",
                $name,
                $username,
                $email,
                $hashedPassword,
                $role,
                $status
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: users.php?created=1");
                exit();
            }

            $error = 'Could not create the user. Please try again.';
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User | SmartIMS</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            overflow-y: auto;
            background: #172b4d;
            color: white;
            padding: 20px 15px;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 20px;
            border-bottom: 1px solid #40516b;
        }

        .sidebar-logo img {
            width: 50px;
            height: 50px;
            object-fit: contain;
            background: white;
            border-radius: 50%;
        }

        .sidebar-logo h2 {
            margin: 0;
            font-size: 23px;
            color: white;
        }

        .sidebar-menu {
            list-style: none;
            margin: 0;
            padding: 15px 0;
        }

        .sidebar-menu a, .sidebar-logout a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: #e2e8f0;
            text-decoration: none;
            border-radius: 8px;
        }

        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: #2563eb;
            color: white;
        }

        .sidebar-logout {
            border-top: 1px solid #40516b;
            padding-top: 10px;
        }

        .users-page {
            margin-left: 250px;
            padding: 30px;
        }

        h1 { color: #172b4d; }

        .form-card {
            max-width: 650px;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
        }

        label {
            display: block;
            font-weight: bold;
            margin: 0 0 8px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font: inherit;
        }

        .btn {
            display: inline-block;
            padding: 11px 18px;
            border: 0;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font: inherit;
        }

        .back-btn { background: #64748b; }
        .error { color: #b91c1c; }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .users-page {
                margin-left: 0;
                padding: 16px;
            }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/slidebar.php'; ?>

<main class="users-page">
    <h1>Add User</h1>

    <div class="form-card">
        <?php if ($error !== ''): ?>
            <p class="error"><?= escapeForm($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <label for="full_name">Full Name</label>
            <input id="full_name" name="full_name" required
                   value="<?= escapeForm($name) ?>">

            <label for="username">Username</label>
            <input id="username" name="username" required
                   autocomplete="off"
                   value="<?= escapeForm($username) ?>">

            <label for="email">Email (optional)</label>
            <input type="email" id="email" name="email"
                   value="<?= escapeForm($email) ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   minlength="8" autocomplete="new-password" required>

            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="Staff" <?= $role === 'Staff' ? 'selected' : '' ?>>
                    Staff
                </option>
                <option value="Admin" <?= $role === 'Admin' ? 'selected' : '' ?>>
                    Admin
                </option>
            </select>

            <button type="submit" class="btn">Save User</button>
            <a href="users.php" class="btn back-btn">Cancel</a>
        </form>
    </div>
</main>

</body>
</html>