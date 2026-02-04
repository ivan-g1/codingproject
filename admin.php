<?php
session_start();
require_once 'db_connect.php';

$error = "";

/* ===============================
   ADMIN PIN LOGIN
================================ */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['admin_pin'])) {

    $entered_pin = trim($_POST['admin_pin']);

    $stmt = $conn->prepare(
        "SELECT pin_code
         FROM admin_pin
         ORDER BY created_at DESC
         LIMIT 1"
    );
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {

        // ✅ CORRECT PIN
        if ($entered_pin === $row['pin_code']) {
            $_SESSION['admin_verified'] = true;
            header("Location: admin.php");
            exit();
        } else {
            // ❌ WRONG PIN → FORCE LOGOUT + CLOSE PAGE
            session_unset();
            session_destroy();

            echo "
                <script>
                    alert('Invalid admin PIN. Access denied.');

                    // Attempt to close tab
                    window.open('', '_self');
                    window.close();

                    // Fallback redirect
                    setTimeout(function () {
                        window.location.href = 'login.php';
                    }, 500);
                </script>
            ";
            exit();
        }

    } else {
        // ❌ NO PIN IN DATABASE
        session_unset();
        session_destroy();

        echo "
            <script>
                alert('Admin PIN not configured.');
                window.location.href = 'login.php';
            </script>
        ";
        exit();
    }
}


/* ===============================
   LOGOUT → LOGIN PAGE
================================ */
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

/* ===============================
   APPROVE USER
================================ */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['approve_user']) &&
    isset($_SESSION['admin_verified'])
) {
    $user_id = (int)$_POST['user_id'];

    $stmt = $conn->prepare(
        "UPDATE tbl_users
         SET approved = 1
         WHERE user_id = ? AND role = 'user'"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    header("Location: admin.php");
    exit();
}

/* ===============================
   FETCH USERS
================================ */
$users = [];

if (isset($_SESSION['admin_verified'])) {
    $result = $conn->query(
        "SELECT user_id, name, email, approved
         FROM tbl_users
         WHERE role = 'user'
         ORDER BY user_id ASC"
    );

    if ($result) {
        $users = $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Panel</title>
<style>
body {
    font-family: Arial;
    background:#f0f2f5;
    padding:30px;
}

.box {
    background:white;
    max-width:900px;
    margin:auto;
    padding:30px;
    border-radius:10px;
    box-shadow:0 4px 10px rgba(0,0,0,0.1);
}

input, button {
    padding:10px;
    border-radius:6px;
    border:1px solid #ccc;
}

button {
    cursor:pointer;
}

.login-box {
    max-width:350px;
}

.error {
    color:red;
    text-align:center;
}

table {
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th, td {
    padding:12px;
    border-bottom:1px solid #ddd;
    text-align:left;
}

th {
    background:#f8f9fa;
}

.status-amber {
    color:#856404;
    background:#fff3cd;
    padding:6px 10px;
    border-radius:5px;
    font-weight:bold;
}

.status-green {
    color:#155724;
    background:#d4edda;
    padding:6px 10px;
    border-radius:5px;
    font-weight:bold;
}

.approve-btn {
    background:#28a745;
    color:white;
    border:none;
    padding:8px 14px;
    border-radius:5px;
}

.logout {
    margin-top:20px;
    text-align:right;
}

.logout a {
    color:red;
    text-decoration:none;
}
</style>
</head>
<body>

<?php if (!isset($_SESSION['admin_verified'])): ?>

<div class="box login-box">
    <h2>Admin Login</h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input
            type="password"
            name="admin_pin"
            placeholder="6-digit Admin PIN"
            maxlength="6"
            pattern="\d{6}"
            inputmode="numeric"
            required
            style="width:100%; margin-bottom:10px;"
        >
        <button type="submit" style="width:100%; background:#4CAF50; color:white; border:none;">
            Enter
        </button>
    </form>
</div>

<?php else: ?>

<div class="box">
    <h2>User Approvals</h2>

    <table>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php foreach ($users as $user): ?>
        <tr>
            <td><?= htmlspecialchars($user['name']) ?></td>
            <td><?= htmlspecialchars($user['email']) ?></td>
            <td>
                <?php if ((int)$user['approved'] === 1): ?>
                    <span class="status-green">Approved</span>
                <?php else: ?>
                    <span class="status-amber">Unapproved</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ((int)$user['approved'] === 0): ?>
                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                        <button type="submit" name="approve_user" class="approve-btn">
                            Approve
                        </button>
                    </form>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <div class="logout">
        <a href="?logout=1">Logout Admin</a>
    </div>
</div>

<?php endif; ?>

</body>
</html>
