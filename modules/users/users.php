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

$result = $conn->query("
    SELECT user_id, full_name, username, email, role, status
    FROM users
    ORDER BY user_id DESC
");

function escapeUser($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users | SmartIMS</title>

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

        .sidebar-menu a,
        .sidebar-logout a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: #e2e8f0;
            text-decoration: none;
            border-radius: 8px;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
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

        .users-page h1 {
            margin: 0 0 8px;
            color: #172b4d;
        }

        .subtitle {
            color: #64748b;
            margin-bottom: 25px;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #e2e8f0;
            color: #172b4d;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 13px;
        }

        .active-status {
            background: #dcfce7;
            color: #166534;
        }

        .inactive-status {
            background: #fee2e2;
            color: #991b1b;
        }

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
        .edit-btn, .activate-btn, .deactivate-btn {
    display: inline-block;
    padding: 8px 12px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    font-size: 13px;
    margin: 2px;
}

.edit-btn {
    background: #f59e0b;
    color: white;
}

.activate-btn {
    background: #16a34a;
    color: white;
}

.deactivate-btn {
    background: #dc2626;
    color: white;
}
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/slidebar.php'; ?>

<main class="users-page">
    <h1>User Management</h1>
    <p class="subtitle">View registered SmartIMS users.</p>

    <p>
    <a href="user_create.php"
       style="display:inline-block; background:#2563eb; color:white;
              padding:10px 18px; border-radius:6px; text-decoration:none;">
        + Add User
    </a>
</p>

<?php if (isset($_GET['created']) && $_GET['created'] === '1'): ?>
    <p style="color:green;">User created successfully.</p>
<?php endif; ?>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows === 0): ?>
                    <tr>
                        <td colspan="7">No users found.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($user = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= escapeUser($user['user_id']) ?></td>
                            <td><?= escapeUser($user['full_name']) ?></td>
                            <td><?= escapeUser($user['username']) ?></td>
                            <td><?= escapeUser($user['email'] ?? '') ?></td>
                            <td><?= escapeUser($user['role']) ?></td>
                            <td>
                                <td>
    <a href="user_edit.php?id=<?= (int)$user['user_id'] ?>"
       class="edit-btn">
        Edit
    </a>

    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>

        <form action="user_status.php" method="POST"
              style="display:inline-block;">

            <input type="hidden" name="id"
                   value="<?= (int)$user['user_id'] ?>">

            <?php if ($user['status'] === 'Active'): ?>

                <button type="submit" class="deactivate-btn"
                        onclick="return confirm('Deactivate this user?')">
                    Deactivate
                </button>

            <?php else: ?>

                <button type="submit" class="activate-btn"
                        onclick="return confirm('Activate this user?')">
                    Activate
                </button>

            <?php endif; ?>

        </form>

    <?php endif; ?>
</td>
                                <span class="status <?= $user['status'] === 'Active' ? 'active-status' : 'inactive-status' ?>">
                                    <?= escapeUser($user['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>