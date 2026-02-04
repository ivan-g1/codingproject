<?php
session_start();
require_once 'db_connect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass = trim($_POST['pass']); // plain text password
    $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

    // Check if email already exists
    $query = $conn->prepare("SELECT * FROM tbl_users WHERE email = ?");
    $query->bind_param("s", $email);
    $query->execute();
    $res = $query->get_result();

    if ($res->num_rows > 0) {
        $error = "Email already registered.";
    } else {
        // Insert user (approved = 0)
        $insert = $conn->prepare("
            INSERT INTO tbl_users (name, email, pass, approved, role)
            VALUES (?, ?, ?, 0, 'user')
        ");
        $insert->bind_param("sss", $name, $email, $hashed_password);

        if ($insert->execute()) {
            // Redirect to login page
            header("Location: login.php");
            exit();
        } else {
            $error = "Error creating account.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Sign Up</title>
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
    <h2>Create Account</h2>

    <?php if ($error) echo "<p class='error'>$error</p>"; ?>

    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="pass" placeholder="Password" required>
        <button type="submit">Sign Up</button>
    </form>

    <p style="text-align:center;">Already have an account? <a href="login.php">Log in</a></p>
</div>

</body>
</html>
