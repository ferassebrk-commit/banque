<?php

session_start();

require 'configue.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

 
    $sql = "SELECT * FROM users WHERE email = :email";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
 
        if (password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_id'] = $user['id'];

            
            $sql = "SELECT * FROM accounts WHERE user_id = :id"; 
            $stmt = $conn->prepare($sql);
            $stmt->execute([':id' => $user['id']]);
            $account = $stmt->fetch(PDO::FETCH_ASSOC);

 
            $status = ($account) ? strtolower(trim($account['status'])) : '';

            if ($status === 'active') {
                header("Location: dashboard.php");
                exit;
            } else {
                 
                header("Location: client_block.php");
                exit;
            }

        } else {
            echo "<script>alert('Mot de passe incorrect')</script>";
        }

    } else {
         
        $sql = "SELECT * FROM admin WHERE email = :email";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin) {
            if (password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['id'] = $admin['id'];
                $_SESSION['username'] = $admin['username'];
                header("Location: admin/dashboard.php");
                exit;
            } else {
                echo "<script>alert('Mot de passe admin incorrect')</script>";
            }
        } else {
            echo "<script>alert('Email introuvable')</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | MyBank</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="icon's/icon_Banque.png">
</head>
<body class="auth-container">
    <div class="auth-card">
        <div class="brand-logo">My<span>Bank</span></div>
        <form action="" method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="name@company.com" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary">Sign In</button>
        </form>
        <p style="text-align: center; margin-top: 20px; font-size: 14px; color: var(--text-muted);">
            New to MyBank? <a href="register.php" style="color: var(--primary); text-decoration: none; font-weight: 600;">Create account</a>
        </p>
    </div>


</body>
</html>