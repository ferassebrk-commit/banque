<?php
session_start();
require "configue.php";

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $fullname = $_POST['fullname'] ?? null;
    $email = $_POST['email'] ?? null;
    $password = $_POST['password'] ?? null;

    $sql = ("SELECT * FROM users WHERE email = :email");
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':email' => $email
    ]);
    $user = $stmt->fetch();
    if($user){
        echo "<script>
            alert('utilisateur existe déjà');
            document.getElementsByName('email')[0].value = '';
        </script>";
    }
    else{
        if(!empty($password) &&  strlen($password) >= 8){
            $hashpasword = password_hash($password, PASSWORD_DEFAULT);

            $sql = ("INSERT INTO users(name, email, password) VALUES (:fullname, :email, :password)");
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':fullname' => $fullname,
                ':email' => $email,
                ':password' => $hashpasword
            ]);
            $_SESSION['user_name'] = $fullname;
            $_SESSION['user_id'] = $conn->lastInsertId();
            $account_number = "FBK" . strtoupper(md5(uniqid() . rand()));
            $sql = ("INSERT INTO accounts(user_id, account_number) VALUES(:user, :number)");
            $stmt= $conn->prepare($sql);
            $stmt->execute([
                ':user' => $_SESSION['user_id'],
                ':number' =>$account_number
            ]);

            echo "<script>
                    alert('Connexion réussie');
                    window.location.href = 'dashboard.php';
                  </script>";
            exit;
        }else{
            echo "<script> alert('le mot de passe n\'est pas fort') ;
                document.getElementsByName('password')[0].value = '';
                 </script>";
            
        }
    }

}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join MyBank</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="icon's/icon_Banque.png">
</head>
<body class="auth-container">
    <div class="auth-card">
        <div class="brand-logo">My<span>Bank</span></div>
        <h2 style="margin-bottom: 20px; text-align: center;">Get Started</h2>
        <form action="" method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="fullname" placeholder="John Doe" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="john@example.com" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min. 8 characters" required>
                <script>
                    let password = document.getElementsByName('password')[0];
                    password.addEventListener('input', function(){
                        if(this.value.length < 8){
                        this.style.border = "2px solid red";
                        }else{
                            this.style.border = "2px solid green";
                        }
                    })
                </script>
            </div>
            <button type="submit" class="btn btn-primary">Create Account</button>
        </form>
        <p style="text-align: center; margin-top: 20px; font-size: 14px; color: var(--text-muted);">
            Already have an account? <a href="login.html" style="color: var(--primary); text-decoration: none; font-weight: 600;">Login</a>
        </p>
    </div>
</body>
</html>