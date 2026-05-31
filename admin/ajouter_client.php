<?php
session_start();

require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $fullname = trim($_POST['fullname'] ?? null);
    $email = trim($_POST['email'] ?? null);
    $password = $_POST['password'] ?? null;

    $sql = "SELECT * FROM users WHERE email = :email";
    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':email' => $email
    ]);

    $user = $stmt->fetch();

    if($user){
        echo "<script>
                alert('Utilisateur existe déjà');
              </script>";
    }else{
        if(!empty($password) && strlen($password) >= 8){

            $hashpassword = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users(name, email, password)
                    VALUES(:fullname, :email, :password)";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':fullname' => $fullname,
                ':email' => $email,
                ':password' => $hashpassword
            ]);

            $new_user_id = $conn->lastInsertId();

            $account_number = "FBK" . strtoupper(md5(uniqid() . rand()));

            $sql = "INSERT INTO accounts(user_id, account_number)
                    VALUES(:user, :number)";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':user' => $new_user_id,
                ':number' => $account_number
            ]);

            echo "<script>
                    alert('Client ajouté avec succès');
                    window.location.href='dashboard.php';
                  </script>";
            exit;

        }else{
            echo "<script>
                    alert('Le mot de passe doit contenir au moins 8 caractères');
                  </script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Ajouter Client</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="../icon's/icon_Banque.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --primary-color: #2563eb;
            --bg-color: #f8fafc;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --white: #ffffff;
            --border-color: #e2e8f0;
            --input-bg: #f8fafc;
        }

        body.dark {
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
            --input-bg: #0f172a;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            min-height: 100vh;
            background-color: var(--bg-color);
            color: var(--text-main);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            transition: background-color 0.3s, color 0.3s;
        }

        .container {
            width: 100%;
            max-width: 550px;
            background: var(--white);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            position: relative;
            transition: background-color 0.3s, border-color 0.3s;
        }

        .btn-back {
            position: absolute;
            top: 25px;
            left: 25px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s;
        }
        .btn-back:hover {
            color: var(--primary-color);
        }

        .title {
            text-align: center;
            margin-bottom: 35px;
            margin-top: 10px;
        }

        .title h1 {
            font-size: 26px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 6px;
        }

        .title p {
            color: var(--text-muted);
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            color: var(--text-main);
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
        }

        .input-box {
            position: relative;
        }

        .input-box i {
            position: absolute;
            top: 50%;
            left: 16px;
            transform: translateY(-50%);
            color: var(--text-muted);
            transition: color 0.3s;
        }

        .input-box input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 1px solid var(--border-color);
            outline: none;
            border-radius: 10px;
            background-color: var(--input-bg);
            color: var(--text-main);
            font-size: 15px;
            transition: border-color 0.3s, background-color 0.3s, box-shadow 0.3s;
        }

        .input-box input::placeholder {
            color: var(--text-muted);
            opacity: 0.7;
        }

        .input-box input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .input-box input:focus + i {
            color: var(--primary-color);
        }

        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: var(--primary-color);
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            transition: background-color 0.2s, transform 0.2s, box-shadow 0.2s;
            margin-top: 10px;
        }

        .btn:hover {
            background-color: #1d4ed8;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        body.dark .btn:hover {
            background-color: #2563eb;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        @media(max-width:576px){
            .container {
                padding: 30px 20px;
            }
            .title h1 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body id="body">

    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <div class="container">
        
        <a href="clients.php" class="btn-back">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>

        <div class="title">
            <h1>Ajouter un Client</h1>
            <p>Créer un nouveau compte client MyBank</p>
        </div>

        <form method="POST">

            <div class="form-group">
                <label>Nom Complet</label>
                <div class="input-box">
                    <i class="fa-solid fa-user"></i>
                    <input 
                        type="text" 
                        name="fullname" 
                        placeholder="Ex: Alexandre Bernard"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label>Adresse Email</label>
                <div class="input-box">
                    <i class="fa-solid fa-envelope"></i>
                    <input 
                        type="email" 
                        name="email" 
                        placeholder="Ex: alexandre@mail.com"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label>Mot de passe</label>
                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>
                    <input 
                        type="password" 
                        name="password" 
                        placeholder="Minimum 8 caractères"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="btn">
                <i class="fa-solid fa-plus"></i>
                Ajouter le Client
            </button>

        </form>
    </div>

</body>
</html>