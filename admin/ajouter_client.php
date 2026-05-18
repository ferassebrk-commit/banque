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
    <title>Ajouter Client</title>

  
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="../icon's/icon_Banque.png">
    
    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Poppins',sans-serif;
        }

        body{
            min-height:100vh;
            background: linear-gradient(135deg, #ffffff, #cbd5e1);
            display:flex;
            justify-content:center;
            align-items:center;
            padding:20px;
        }

        .container{
            width:100%;
            max-width:650px;
            background:rgba(255,255,255,0.08);
            backdrop-filter:blur(18px);
            border:1px solid rgba(255,255,255,0.15);
            border-radius:25px;
            padding:40px;
            box-shadow:0 15px 40px rgba(0,0,0,0.3);
        }

        .title{
            text-align:center;
            margin-bottom:35px;
            color:rgb(37, 100, 235);
        }

        .title h1{
            font-size:32px;
            margin-bottom:8px;
        }

        .title p{
            color:rgb(0, 0, 0);;
            font-size:15px;
        }

        .form-group{
            margin-bottom:22px;
        }

        .form-group label{
            display:block;
            color:rgb(37, 100, 235);
            margin-bottom:8px;
            font-size:14px;
            font-weight:500;
        }

        .input-box{
            position:relative;
        }

        .input-box i{
            position:absolute;
            top:50%;
            left:15px;
            transform:translateY(-50%);
            color:#94a3b8;
        }

        .input-box input{
            width:100%;
            padding:15px 15px 15px 48px;
            border:none;
            outline:none;
            border-radius:14px;
            background:rgba(255,255,255,0.12);
            color:white;
            font-size:15px;
            transition:0.3s;
        }

        .input-box input::placeholder{
            color:rgba(0, 0, 0, 0.9);
        }

        .input-box input:focus{
            background:rgba(255,255,255,0.18);
            box-shadow:0 0 10px rgba(59,130,246,0.4);
        }

        .btn{
            width:100%;
            padding:15px;
            border:none;
            border-radius:14px;
            background:linear-gradient(to right,#3b82f6,#2563eb);
            color:white;
            font-size:16px;
            font-weight:600;
            cursor:pointer;
            transition:0.3s;
            margin-top:10px;
        }

        .btn:hover{
            transform:translateY(-3px);
            box-shadow:0 10px 20px rgba(37,99,235,0.35);
        }

        @media(max-width:768px){

            .container{
                padding:25px;
            }

            .title h1{
                font-size:26px;
            }

        }

        @media(max-width:480px){

            .container{
                padding:20px;
                border-radius:18px;
            }

            .title h1{
                font-size:22px;
            }

            .input-box input{
                font-size:14px;
            }

        }

    </style>

</head>
<body>

    <div class="container">

        <div class="title">
            <h1>Ajouter un Client</h1>
            <p>Créer un nouveau compte bancaire</p>
        </div>

        <form method="POST">

            <div class="form-group">

                <label>Nom Complet</label>

                <div class="input-box">
                    <i class="fa-solid fa-user"></i>

                    <input 
                        type="text" 
                        name="fullname" 
                        placeholder="Entrer le nom complet"
                        required
                    >
                </div>

            </div>

            <div class="form-group">

                <label>Email</label>

                <div class="input-box">
                    <i class="fa-solid fa-envelope"></i>

                    <input 
                        type="email" 
                        name="email" 
                        placeholder="Entrer l'email"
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
                        placeholder="Créer un mot de passe"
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