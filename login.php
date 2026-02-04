<?php
session_start();
require_once 'db_connect.php';

$error = "";

// Already logged in → redirect
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email']);
    $pass  = trim($_POST['pass']);

    $stmt = $conn->prepare(
        "SELECT user_id, name, pass, approved, role 
         FROM tbl_users 
         WHERE email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($pass, $user['pass'])) {

            if ((int)$user['approved'] === 0) {
                $error = "Your account is waiting for admin approval.";
            } else {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['role']    = $user['role'];

                if ($user['role'] === 'admin') {
                    header("Location: admin.php");
                } else {
                    header("Location: index.php");
                }
                exit();
            }

        } else {
            $error = "Wrong password.";
        }
    } else {
        $error = "No account found with that email.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Login</title>
<style>
body { font-family: Arial; background:#f0f2f5; display:flex; justify-content:center; align-items:center; height:100vh; margin:0; }
.box { background:white; padding:30px; width:320px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1); }
input, button { width:100%; padding:10px; margin:10px 0; border-radius:6px; border:1px solid #ccc; }
button { background:#4CAF50; color:white; border:none; cursor:pointer; }
button:hover { background:#45a049; }
.error { color:red; text-align:center; }
</style>
</head>
<body>

<div class="box">
    <h2>Login</h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="pass" placeholder="Password" required>
        <button type="submit">Log In</button>
    </form>

    <p style="text-align:center;">
        Don’t have an account?
        <a href="signup.php">Create an account</a>
    </p>
</div>

</body>
</html>