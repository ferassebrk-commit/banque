<?php  
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

$sql = ("SELECT * FROM admin WHERE  id = :id");
$stmt = $conn->prepare($sql);
$stmt->execute(['id' => $_SESSION['id']]);
$admin = $stmt->fetch();

if($admin){
    if($_SERVER['REQUEST_METHOD'] == 'POST'){

        $mess = "";
        $ancien_mdp = $_POST['ancien_mdp'] ?? null;
        $nouveau_mdp = $_POST['nouveau_mdp'] ?? null;
        $passwordhash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);

        if(password_verify($ancien_mdp, $admin['password'])){
            $sql = ("UPDATE admin SET password = :pass WHERE id = :id");
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':pass' => $passwordhash,
                ':id' => $_SESSION['id']
                ]);

            $mess = "mot de passe changer avec succes";
            $success = true;

        }else{
            $mess = "Ancien mot de passe est incorrect";
            $success = false;
        }
    }
}
?>



<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Paramètres</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="../icon's/icon_Banque.png">
        
    <style>
        :root {
            --primary-color: #2563eb;
            --bg-color: #f8fafc;
            --sidebar-color: #1e293b;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --white: #ffffff;
            --border-color: #e2e8f0;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); display: flex; }

         
        .sidebar {
            width: 260px; height: 100vh; background-color: var(--sidebar-color);
            color: white; position: fixed; padding: 20px;
        }
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        .menu-link {
            display: flex; align-items: center; gap: 15px; color: #94a3b8;
            text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px;
        }
        .menu-link:hover, .menu-link.active { background-color: var(--primary-color); color: white; }

        
        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 40px; }
        
        .settings-container { max-width: 800px; }
        .section-card {
            background: var(--white); padding: 30px; border-radius: 12px;
            border: 1px solid var(--border-color); margin-bottom: 30px;
        }
        .section-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--text-main); border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 8px; color: var(--text-main); }
        .form-control {
            width: 100%; padding: 12px; border: 1px solid var(--border-color);
            border-radius: 8px; font-size: 14px; outline: none; transition: 0.2s;
        }
        .form-control:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }

        .btn-save {
            background: var(--primary-color); color: white; padding: 12px 25px;
            border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s;
        }
        .btn-save:hover { opacity: 0.9; }

        .toggle-group { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; }
        .toggle-info h4 { font-size: 15px; margin-bottom: 4px; }
        .toggle-info p { font-size: 13px; color: var(--text-muted); }

    </style>
</head>
<body>


    <div class="sidebar">
        <div class="logo"><i class="fas fa-university"></i> MyBank</div>
        <nav>
            <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
            <a href="comptes.php" class="menu-link"><i class="fas fa-wallet"></i> Comptes</a>
            <a href="transactions.php" class="menu-link"><i class="fas fa-exchange-alt"></i> Transactions</a>
            <a href="parametre.php" class="menu-link active"><i class="fas fa-cog"></i> Paramètres</a>
        </nav>
    </div>

     
    <div class="main-content">
        <div class="settings-container">
            <h1 style="margin-bottom: 30px;">Paramètres du système</h1>

            <?php if(!empty($mess)): ?>
                <p style="color: <?= $success ? 'green' : 'red' ?>;">
                    <?= $mess ?>
                </p>
            <?php endif; ?>

            <div class="section-card">
                <div class="section-title"><i class="fas fa-user-lock"></i> Mon Compte Admin</div>
                <div class="form-group">
                    <form action="" method="POST">
                    <label>Changer le mot de passe</label>
                    <input type="password" name="ancien_mdp" class="form-control" placeholder="Ancien mot de passe">
                </div>
                <div class="form-group">
                    <input type="password" name="nouveau_mdp" class="form-control" placeholder="Nouveau mot de passe">
                </div>
                <button class="btn-save">Mettre à jour le profil</button>
                    </form>
            </div>
        </div>
    </div>

</body>
</html>