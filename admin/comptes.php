<?php
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

$acc = '';

if($_SERVER['REQUEST_METHOD'] == 'GET'){
    $acc = trim($_GET['filter'] ?? '');
    if(empty($acc)){
        $sql = ("SELECT * FROM accounts acc
                JOIN   users u ON u.id = acc.user_id");
        $stmt = $conn->prepare($sql);
        $stmt->execute();
    }else{
        $sql = ("SELECT * FROM accounts acc 
            JOIN   users u ON u.id = acc.user_id
            WHERE account_number = :acc 
            OR u.name = :acc");
        $stmt = $conn->prepare($sql);
        $stmt->execute([':acc' => $acc]);
    }
    $accounts = $stmt->fetchAll(); 
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Gestion des Comptes</title>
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
            --btn-action-bg: #cbd5e1;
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
            --btn-action-bg: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { 
            background-color: var(--bg-color); 
            color: var(--text-main);
            display: flex; 
            min-height: 100vh; 
            transition: background-color 0.3s, color 0.3s;
        }

        h1, p, span, th, td, table, input, select { transition: color 0.3s, background-color 0.3s, border-color 0.3s; }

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
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin: 30px; }

        .table-container {
            background: var(--white); padding: 25px; border-radius: 12px; width: fit-content;;
            border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        /* BARRE DE RECHERCHE */
        .filter-bar form { display: flex; gap: 15px; margin-bottom: 25px; width: 100%; align-items: center; }
        .filter-bar input {
            padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;
            background-color: var(--input-bg); color: var(--text-main); outline: none;
        }
        .filter-bar input:focus { border-color: var(--primary-color); }

        /* DESIGN DU TABLEAU */
        table { width: 100%; border-collapse: collapse; text-align: left; margin-top: 10px; }
        table th { padding: 16px 20px; background: var(--table-header-bg); color: var(--text-muted); font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        table td { padding: 16px 20px; border-bottom: 1px solid var(--border-color); font-size: 14px; color: var(--text-main); vertical-align: middle; }
        
        table tr:hover td { background-color: rgba(0, 0, 0, 0.015); }
        body.dark table tr:hover td { background-color: rgba(255, 255, 255, 0.015); }

        .rib { font-family: 'Courier New', Courier, monospace; font-weight: 600; color: var(--text-main); }
        .balance { font-weight: 700; color: var(--primary-color); white-space: nowrap; }

        /* BADGES STATUS */
        .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 50px; font-size: 12px; font-weight: 600; text-transform: capitalize; }
        .status-active { background-color: #dcfce7; color: #15803d; }
        .status-blocked { background-color: #fee2e2; color: #b91c1c; }
        
        body.dark .status-active { background-color: #064e3b; color: #6ee7b7; }
        body.dark .status-blocked { background-color: #7f1d1d; color: #fca5a5; }
        .font-xs { font-size: 8px; }

        /* BOUTONS ACTIONS */
        .btn-view { display: inline-flex; align-items: center; gap: 8px; border: none; background: var(--primary-color); color: white; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; transition: 0.2s; }
        .btn-view:hover { opacity: 0.9; transform: translateY(-1px); }
        
        .actions-btns { display: flex; gap: 10px; }
        .btn-action { display: inline-flex; align-items: center; justify-content: center; border: none; background: var(--btn-action-bg); width: 34px; height: 34px; border-radius: 6px; cursor: pointer; color: var(--text-main); transition: 0.2s; text-decoration: none; font-size: 14px; }
        .btn-action:hover { background: #cbd5e1; color: #0f172a; }
        body.dark .btn-action:hover { background: #475569; color: #ffffff; }

        .btn-chart { color: #22c55e; }
        .btn-chart:hover { background: rgba(34, 197, 94, 0.1) !important; color: #22c55e !important; }
        .btn-delete { color: var(--danger); }
        .btn-delete:hover { background: rgba(239, 68, 68, 0.1) !important; color: var(--danger) !important; }
    /* Bouton ouvrir/fermer */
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
    transition: left 0.3s;
}

/* Animation sidebar */
.sidebar {
    transition: transform 0.3s ease;
}

.sidebar.closed {
    transform: translateX(-100%);
}

/* Contenu principal */
.main-wrapper {
    transition: margin-left 0.3s, width 0.3s;
}

.main-wrapper.expanded {
    margin-left: 0;
    width: 100%;
}

/* Position bouton quand sidebar msdoda */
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
                <a href="comptes.php" class="menu-link active"><i class="fas fa-wallet"></i> Comptes</a>
                <a href="transactions.php" class="menu-link"><i class="fas fa-exchange-alt"></i> Transactions</a>
                <a href="parametre.php" class="menu-link"><i class="fas fa-cog"></i> Paramètres</a>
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
        <div class="header-flex">
            <h1>Gestion des Comptes</h1>
        </div>

        <div class="table-container">
            <div class="filter-bar">
                <form action="" method="GET">
                    <input type="text" name="filter" placeholder="Rechercher par RIB ou Nom du client..." style="flex: 2;" value="<?= htmlspecialchars($acc) ?>">
                    
                    <button type="submit" class="btn-view">
                        <i class="fas fa-search"></i> Filtrer
                    </button>
                    
                    <?php if($acc !== ''): ?>
                        <a href="comptes.php" class="btn-action" title="Effacer la recherche" style="width: auto; padding: 0 15px; font-size: 13px; font-weight: 500; height: 40px; align-items: center;"><i class="fas fa-times" style="margin-right: 5px;"></i> Effacer</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th style="width: 25%;">RIB / Numéro</th>
                        <th style="width: 25%;">Client</th>
                        <th style="width: 15%;">Solde</th>
                        <th style="width: 15%;">Status</th>
                        <th style="width: 10%;">Date Ouverture</th>
                        <th style="width: 10%; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($accounts) > 0): ?>
                        <?php foreach($accounts as $account): ?>
                        <tr>
                            <td class="rib"><code><?=$account["account_number"]?></code></td>
                            <td><strong><?=$account["name"]?></strong></td>
                            <td><span class="balance"><?= number_format($account['balance'], 2, ',', ' ') ?> DH</span></td>
                            <td>
                                <?php if (strtolower(trim($account['status'] ?? 'Active')) == 'blocked'): ?>
                                    <span class="status-badge status-blocked">
                                        <i class="fas fa-circle font-xs"></i> Bloqué
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-active">
                                        <i class="fas fa-circle font-xs"></i> Actif
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="color: var(--text-muted); font-size: 13px;"><?=$account["created_at"]?></td>
                            <td>
                                <div class="actions-btns" style="justify-content: center;">
                                    <a href="historique.php?account_id=<?= $account['id']?>&name=<?=urlencode($account["name"])?>" class="btn-action" title="Voir historique">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <a href="statistiques.php?id=<?= $account['id'] ?>" class="btn-action btn-chart" title="Statistiques">
                                        <i class="fas fa-chart-bar"></i>
                                    </a>
                                     
                                    <a href="block.php?account_id=<?=$account['id']?>&search=<?= urlencode($acc) ?>" class="btn-action btn-delete" title="Bloquer">
                                        <i class="fas fa-ban"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fas fa-wallet" style="font-size: 24px; margin-bottom: 10px; display: block; color: var(--text-muted);"></i>
                                Aucun compte trouvé.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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
    sidebar.classList.toggle('closed');
    mainWrapper.classList.toggle('expanded');
    menuToggle.classList.toggle('closed');

    const isClosed = sidebar.classList.contains('closed');

    menuIcon.className = isClosed
        ? 'fas fa-bars'
        : 'fas fa-times';
});
    </script>
</body>
</html>