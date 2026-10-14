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
    <title>MyBank | Paramètres</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            --success: #22c55e;
            --danger: #ef4444;
            --warning: #f59e0b;
            --table-header-bg: #f1f5f9;
            --input-bg: #ffffff;
            --card-title-border: #f1f5f9;
        }

        body.dark {
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --sidebar-color: #0f172a;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
            --table-header-bg: #1e293b;
            --input-bg: #0f172a;
            --card-title-border: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { 
            background-color: var(--bg-color); 
            color: var(--text-main);
            display: flex; 
            min-height: 100vh; 
            transition: background-color 0.3s, color 0.3s;
        }

        h1, h2, h3, p, span, input, label, .section-card, .menu-link { transition: color 0.3s, background-color 0.3s, border-color 0.3s; }

        /* SIDEBAR UNIFORMISÉE */
        .sidebar {
            width: 260px; height: 100vh; background-color: var(--sidebar-color);
            color: white; position: fixed; padding: 20px;
            left: 0; top: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-right: 1px solid var(--border-color);
            transition: background-color 0.3s;
        }
        
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        
        .menu-link {
            display: flex; align-items: center; gap: 15px; color: #94a3b8;
            text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px;
            background: transparent;
            border: none;
            width: 100%;
            cursor: pointer;
            text-align: left;
            font-size: 14px;
        }
        .menu-link:hover, .menu-link.active { background-color: var(--primary-color); color: white; }

        .dark-mode-btn { background: none; border: none; color: #94a3b8; padding: 12px 15px; text-align: left; font-size: 16px; cursor: pointer; display: flex; align-items: center; gap: 15px; border-radius: 8px; transition: 0.3s; width: 100%; margin-top: auto; }
        .dark-mode-btn:hover { background-color: #334155; color: white; }

        .logout-box {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 15px;
            margin-top: 15px;
        }
        .logout-link { color: #ef4444 !important; }
        .logout-link:hover { background-color: rgba(239, 68, 68, 0.1) !important; color: #f87171 !important; }

        /* CONTENU MAIN */
        .main-wrapper { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        
        header { display: flex; justify-content: space-between; align-items: center; margin: 30px; }
        header h1 { color: var(--text-main); }
        
        .admin-badge {
            background: var(--white); color: var(--text-main);
            padding: 8px 16px; border-radius: 50px; border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .settings-container { max-width: 800px; }
        
        .section-card {
            background: var(--white); padding: 30px; border-radius: 16px;
            border: 1px solid var(--border-color); margin-bottom: 30px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        .section-title { font-size: 18px; font-weight: 700; margin-bottom: 25px; color: var(--text-main); border-bottom: 2px solid var(--card-title-border); padding-bottom: 12px; display: flex; align-items: center; gap: 10px; }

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

        /* ALERTES */
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 25px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 12px; }
        .alert-success { background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-danger { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        body.dark .alert-success { background-color: #064e3b; color: #6ee7b7; border: 1px solid #047857; }
        body.dark .alert-danger { background-color: #7f1d1d; color: #fca5a5; border: 1px solid #b91c1c; }
    .sidebar {
    width: 260px;
    height: 100vh;
    background-color: var(--sidebar-color);
    color: white;
    position: fixed;
    padding: 20px;
    left: 0;
    top: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    border-right: 1px solid var(--border-color);
    transition: transform 0.3s ease, background-color 0.3s;
    z-index: 1000;
}

.sidebar.closed {
    transform: translateX(-100%);
}

.main-wrapper {
    margin-left: 260px;
    padding: 40px;
    width: calc(100% - 260px);
    min-width: 0;
    transition: margin-left 0.3s ease, width 0.3s ease;
}

.main-wrapper.expanded {
    margin-left: 0;
    width: 100%;
}

.menu-toggle {
    position: fixed;
    top: 20px;
    left: 210px;
    z-index: 1001;
    width: 40px;
    height: 40px;
    border: none;
    border-radius: 8px;
    background: var(--primary-color);
    color: white;
    font-size: 18px;
    cursor: pointer;
    transition: left 0.3s ease;
}

.menu-toggle.closed {
    left: 20px;
}
    </style>
</head>
<body id="body">
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>
    <button id="menuToggle" class="menu-toggle">
       <i class="fas fa-bars"></i>
    </button>
    <aside class="sidebar">
        <div>
            <div class="logo"><i class="fas fa-university"></i> MyBank</div>
            <nav style="display: flex; flex-direction: column;">
                <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
                <a href="comptes.php" class="menu-link"><i class="fas fa-wallet"></i> Comptes</a>
                <a href="transactions.php" class="menu-link"><i class="fas fa-exchange-alt"></i> Transactions</a>
                <a href="parametre.php" class="menu-link active"><i class="fas fa-cog"></i> Paramètres</a>
            </nav>
        </div>
        
        <div>
            <button class="dark-mode-btn" id="darkBtn">
                <i class="fas fa-moon" id="darkIcon"></i> <span id="darkText">Dark Mode</span>
            </button>
            <div class="logout-box">
                <a href="../login.php" class="menu-link logout-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </aside>

    <main class="main-wrapper">
        <header>
            <h1>Paramètres</h1>
        </header>

        <div class="settings-container">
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
    </main>

    <script>
        const darkBtn = document.getElementById('darkBtn');
        const body = document.getElementById('body');
        const darkIcon = document.getElementById('darkIcon');
        const darkText = document.getElementById('darkText');

        function updateButtonUI(isDark) {
            if (isDark) {
                body.classList.add('dark');
                darkIcon.className = "fas fa-sun";
                darkText.textContent = "Light Mode";
            } else {
                body.classList.remove('dark');
                darkIcon.className = "fas fa-moon";
                darkText.textContent = "Dark Mode";
            }
        }

        darkBtn.addEventListener('click', () => {
            const isDark = body.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateButtonUI(isDark);
        });

        if (localStorage.getItem('theme') === 'dark') {
            updateButtonUI(true);
        }
     
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');
    const mainWrapper = document.querySelector('.main-wrapper');
    const menuIcon = menuToggle.querySelector('i');

    menuToggle.addEventListener('click', () => {
        const isClosed = sidebar.classList.toggle('closed');

        mainWrapper.classList.toggle('expanded', isClosed);
        menuToggle.classList.toggle('closed', isClosed);

        menuIcon.className = isClosed
            ? 'fas fa-bars'
            : 'fas fa-times';
    });

    </script>
</body>
</html>