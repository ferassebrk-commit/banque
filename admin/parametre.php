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

$mess = "";
$success = false;

if($admin){
    if($_SERVER['REQUEST_METHOD'] == 'POST'){

        $ancien_mdp = $_POST['ancien_mdp'] ?? null;
        $nouveau_mdp = $_POST['nouveau_mdp'] ?? null;

        if(!empty($ancien_mdp) && !empty($nouveau_mdp)){
            if(password_verify($ancien_mdp, $admin['password'])){
                $passwordhash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
                
                $sql = ("UPDATE admin SET password = :pass WHERE id = :id");
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':pass' => $passwordhash,
                    ':id' => $_SESSION['id']
                ]);

                $mess = "Mot de passe changé avec succès !";
                $success = true;
            }else{
                $mess = "L'ancien mot de passe est incorrect.";
                $success = false;
            }
        } else {
            $mess = "Veuillez remplir tous les champs.";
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
        /* Variables par défaut (Mode Clair) */
        :root {
            --primary-color: #2563eb;
            --bg-color: #f8fafc;
            --sidebar-color: #1e293b;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --white: #ffffff;
            --border-color: #e2e8f0;
            --input-bg: #ffffff;
            --card-title-border: #f1f5f9;
        }

        /* Variables pour le Mode Sombre */
        body.dark {
            --bg-color: #0f172a;
            --sidebar-color: #020617;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
            --input-bg: #0f172a;
            --card-title-border: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); color: var(--text-main); display: flex; transition: background-color 0.3s, color 0.3s; }

        /* Transitions fluides pour le mode sombre */
        h1, p, span, input, label, .section-card, .menu-link { transition: color 0.3s, background-color 0.3s, border-color 0.3s; }

        .sidebar {
            width: 260px; height: 100vh; background-color: var(--sidebar-color);
            color: white; position: fixed; padding: 20px; transition: background-color 0.3s;
        }
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        .menu-link {
            display: flex; align-items: center; gap: 15px; color: #94a3b8;
            text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px;
        }
        .menu-link:hover, .menu-link.active { background-color: var(--primary-color); color: white; }

        /* Bouton Thème personnalisé dans la Sidebar */
        .theme-toggle-btn {
            border: none; width: 100%; cursor: pointer; background: transparent; text-align: left; 
            display: flex; align-items: center; gap: 15px; padding: 12px 15px; font-size: 14px;
            color: #94a3b8; border-radius: 8px; transition: 0.3s; margin-bottom: 10px; font-weight: 600;
        }
        .theme-toggle-btn:hover { background-color: var(--primary-color); color: white; }

        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 40px; }
        
        .settings-container { max-width: 800px; }
        .section-card {
            background: var(--white); padding: 30px; border-radius: 12px;
            border: 1px solid var(--border-color); margin-bottom: 30px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        .section-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--text-main); border-bottom: 2px solid var(--card-title-border); padding-bottom: 10px; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 8px; color: var(--text-main); }
        .form-control {
            width: 100%; padding: 12px; border: 1px solid var(--border-color);
            background-color: var(--input-bg); color: var(--text-main);
            border-radius: 8px; font-size: 14px; outline: none; transition: 0.2s;
        }
        .form-control:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }

        .btn-save {
            background: var(--primary-color); color: white; padding: 12px 25px;
            border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s;
        }
        .btn-save:hover { opacity: 0.9; }

        /* Styles des alertes système */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success { background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-danger { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        body.dark .alert-success { background-color: #064e3b; color: #6ee7b7; border: 1px solid #047857; }
        body.dark .alert-danger { background-color: #7f1d1d; color: #fca5a5; border: 1px solid #b91c1c; }
    </style>
</head>
<body id="body">
    <!-- Éviter le flash blanc au chargement si le mode sombre est mémorisé -->
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <div class="sidebar">
        <div class="logo"><i class="fas fa-university"></i> MyBank</div>
        <nav>
            <button id="themeToggle" class="theme-toggle-btn">
                <i class="fas fa-moon" id="themeIcon"></i> <span id="themeText">Dark Mode</span>
            </button>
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

            <!-- Section Alertes Professionnelles -->
            <?php if(!empty($mess)): ?>
                <div class="alert <?= $success ? 'alert-success' : 'alert-danger' ?>">
                    <i class="fas <?= $success ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                    <?= htmlspecialchars($mess) ?>
                </div>
            <?php endif; ?>

            <div class="section-card">
                <div class="section-title"><i class="fas fa-user-lock"></i> Mon Compte Admin</div>
                
                <form action="" method="POST">
                    <div class="form-group">
                        <label>Ancien mot de passe</label>
                        <input type="password" name="ancien_mdp" class="form-control" placeholder="Entrez votre mot de passe actuel" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nouveau mot de passe</label>
                        <input type="password" name="nouveau_mdp" class="form-control" placeholder="Entrez votre nouveau mot de passe" required>
                    </div>
                    
                    <button type="submit" class="btn-save">Mettre à jour le profil</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Script de logique JS globale pour le Dark Mode -->
    <script>
        const themeToggle = document.getElementById('themeToggle');
        const body = document.getElementById('body');
        const themeIcon = document.getElementById('themeIcon');
        const themeText = document.getElementById('themeText');

        function updateInterfaceTheme(isDark) {
            if (isDark) {
                themeIcon.className = "fas fa-sun";
                themeText.textContent = "Light Mode";
            } else {
                themeIcon.className = "fas fa-moon";
                themeText.textContent = "Dark Mode";
            }
        }

        themeToggle.addEventListener('click', () => {
            body.classList.toggle('dark');
            const isDarkActive = body.classList.contains('dark');
            
            if (isDarkActive) {
                localStorage.setItem('theme', 'dark');
            } else {
                localStorage.setItem('theme', 'light');
            }
            updateInterfaceTheme(isDarkActive);
        });

        // Applique l'état des icônes au chargement initial de la page
        if (localStorage.getItem('theme') === 'dark') {
            updateInterfaceTheme(true);
        }
    </script>
</body>
</html>